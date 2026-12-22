<?php

namespace Tests\Feature;

use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Models\User;
use App\Services\MailboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TempmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.webhook_mail.secret' => 'test-secret-1234567890123456789012']);
    }

    public function test_public_home_page_loads(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('SAHAJA Mail');
        $response->assertSee('sandbox=""', false);
    }

    public function test_can_generate_mailbox_and_read_info(): void
    {
        $gen = $this->postJson('/api/mailbox/generate', ['lifespan' => '1h']);
        $gen->assertCreated()
            ->assertJsonStructure(['token', 'address', 'local_part', 'lifespan', 'expires_at', 'created_at']);

        $token = $gen->json('token');

        $info = $this->withHeader('X-Mailbox-Token', $token)->getJson('/api/mailbox/info');
        $info->assertOk()
            ->assertJsonPath('address', $gen->json('address'))
            ->assertJsonPath('counts.unread', 0);
    }

    public function test_mailbox_token_middleware_rejects_missing_invalid_and_expired(): void
    {
        $this->getJson('/api/mailbox/inbox')->assertStatus(401)->assertJson(['error' => 'missing_token']);

        $this->withHeader('X-Mailbox-Token', 'invalid-token')
            ->getJson('/api/mailbox/inbox')
            ->assertStatus(401)
            ->assertJson(['error' => 'invalid_token']);

        $expired = MailboxService::generate('1h');
        $expired->update(['expires_at' => now()->subMinute()]);

        $this->withHeader('X-Mailbox-Token', $expired->token)
            ->getJson('/api/mailbox/inbox')
            ->assertStatus(410)
            ->assertJson(['error' => 'expired']);
    }

    public function test_webhook_validates_secret_and_ingests_email(): void
    {
        $mailbox = MailboxService::generate('1d');

        $payload = [
            'to' => $mailbox->address,
            'from_name' => 'Alice',
            'from_email' => 'alice@example.com',
            'subject' => 'Hello SAHAJA',
            'body_html' => '<p>Hi <script>alert(1)</script></p>',
            'body_text' => 'Hi plain',
            'size_kb' => 4,
            'received_at' => now()->toIso8601String(),
        ];

        $this->postJson('/api/webhook/mail', $payload)->assertStatus(403);
        $this->withHeader('X-Webhook-Secret', 'wrong')->postJson('/api/webhook/mail', $payload)->assertStatus(403);

        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', $payload)
            ->assertNoContent();

        $this->assertDatabaseHas('temp_emails', [
            'mailbox_id' => $mailbox->id,
            'subject' => 'Hello SAHAJA',
            'sender_email' => 'alice@example.com',
            'size_kb' => 4,
        ]);

        // Unknown recipient silently returns 204 without inserting
        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', array_merge($payload, ['to' => 'nobody@sahaja-ai.my.id']))
            ->assertNoContent();

        $this->assertDatabaseCount('temp_emails', 1);
    }

    public function test_inbox_full_lifecycle_read_star_delete_restore_force_delete(): void
    {
        $mailbox = MailboxService::generate('7d');
        $email = TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_name' => 'Bob',
            'sender_email' => 'bob@example.com',
            'recipient_email' => $mailbox->address,
            'subject' => 'Verification Code',
            'body_text' => 'Your code is 123456',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $headers = ['X-Mailbox-Token' => $mailbox->token];

        // List + search
        $this->withHeaders($headers)
            ->getJson('/api/mailbox/inbox?folder=inbox&search=Verification')
            ->assertOk()
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.is_read', false);

        // Show marks as read
        $this->withHeaders($headers)
            ->getJson('/api/mailbox/email/'.$email->id)
            ->assertOk()
            ->assertJsonPath('is_read', true);

        $this->assertTrue($email->fresh()->is_read);

        // Star
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/email/'.$email->id.'/star')
            ->assertOk()
            ->assertJsonPath('is_starred', true);

        $this->withHeaders($headers)
            ->getJson('/api/mailbox/inbox?folder=starred')
            ->assertOk()
            ->assertJsonCount(1, 'emails');

        // Soft delete -> moves to trash
        $this->withHeaders($headers)
            ->deleteJson('/api/mailbox/email/'.$email->id)
            ->assertNoContent();

        $this->withHeaders($headers)
            ->getJson('/api/mailbox/inbox?folder=trash')
            ->assertOk()
            ->assertJsonCount(1, 'emails');

        // Restore
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/email/'.$email->id.'/restore')
            ->assertNoContent();

        $this->assertFalse($email->fresh()->is_deleted);

        // Force delete
        $this->withHeaders($headers)
            ->deleteJson('/api/mailbox/email/'.$email->id.'/force')
            ->assertNoContent();

        $this->assertDatabaseMissing('temp_emails', ['id' => $email->id]);
    }

    public function test_admin_panel_login_dashboard_compose_and_purge(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@sahaja-ai.my.id',
            'password' => bcrypt('secret123'),
            'is_admin' => true,
        ]);

        $activeMailbox = MailboxService::generate('forever');
        $expiredMailbox = MailboxService::generate('1h');
        $expiredMailbox->update(['expires_at' => now()->subHour()]);

        // Unauthenticated redirected to login
        $this->get('/admin')->assertRedirect('/admin/login');

        // Login
        $this->post('/admin/login', [
            'email' => 'admin@sahaja-ai.my.id',
            'password' => 'secret123',
        ])->assertRedirect('/admin');

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Total Mailboxes');
        $this->actingAs($admin)->get('/admin/mailboxes')->assertOk()->assertSee($activeMailbox->address);
        $this->actingAs($admin)->get('/admin/mailboxes/'.$activeMailbox->id)->assertOk();

        // Compose single
        $this->actingAs($admin)->post('/admin/compose/send', [
            'target_type' => 'single',
            'target_mailbox_id' => $activeMailbox->id,
            'subject' => 'Welcome Notice',
            'body' => 'Hello from admin!',
        ])->assertRedirect();

        $this->assertDatabaseHas('temp_emails', [
            'mailbox_id' => $activeMailbox->id,
            'subject' => 'Welcome Notice',
            'is_admin_message' => true,
        ]);

        // Manual purge deletes expired mailbox
        $this->actingAs($admin)->post('/admin/purge')->assertRedirect();
        $this->assertDatabaseMissing('mailboxes', ['id' => $expiredMailbox->id]);
        $this->assertDatabaseHas('mailboxes', ['id' => $activeMailbox->id]);
    }

    public function test_purge_command_removes_expired_mailboxes_and_old_trash(): void
    {
        $active = MailboxService::generate('forever');
        $expired = MailboxService::generate('1h');
        $expired->update(['expires_at' => now()->subMinute()]);

        $expiredEmail = TempEmail::create([
            'mailbox_id' => $expired->id,
            'recipient_email' => $expired->address,
            'subject' => 'Will cascade',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $oldTrash = TempEmail::create([
            'mailbox_id' => $active->id,
            'recipient_email' => $active->address,
            'subject' => 'Old trash',
            'size_kb' => 1,
            'is_deleted' => true,
            'deleted_at' => now()->subDays(8),
            'received_at' => now()->subDays(9),
        ]);

        $recentTrash = TempEmail::create([
            'mailbox_id' => $active->id,
            'recipient_email' => $active->address,
            'subject' => 'Recent trash',
            'size_kb' => 1,
            'is_deleted' => true,
            'deleted_at' => now()->subDays(2),
            'received_at' => now()->subDays(3),
        ]);

        Artisan::call('tempmail:purge');

        $this->assertDatabaseMissing('mailboxes', ['id' => $expired->id]);
        $this->assertDatabaseMissing('temp_emails', ['id' => $expiredEmail->id]);
        $this->assertDatabaseMissing('temp_emails', ['id' => $oldTrash->id]);
        $this->assertDatabaseHas('temp_emails', ['id' => $recentTrash->id]);
    }

    public function test_generate_rate_limit_blocks_11th_request(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/mailbox/generate', ['lifespan' => '1h'])->assertCreated();
        }

        $this->postJson('/api/mailbox/generate', ['lifespan' => '1h'])->assertStatus(429);
    }
}

