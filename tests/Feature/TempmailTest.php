<?php

namespace Tests\Feature;

use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Models\User;
use App\Services\MailboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TempmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.webhook_mail.secret' => 'test-secret-1234567890123456789012']);
        config(['tempmail.suite.telegram.webhook_secret' => 'tg-secret-123456']);
        config(['tempmail.suite.telegram.bot_token' => '123456:fake-token']);
    }

    public function test_public_home_page_loads(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('SAHAJA Mail');
        $response->assertSee('sandbox=""', false);
        $response->assertSee('/manifest.webmanifest', false);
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
        $this->actingAs($admin)->get('/admin/lookup-logs')->assertOk();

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

    public function test_purge_command_removes_expired_mailboxes_old_trash_and_attachments(): void
    {
        Storage::fake('local');

        $active = MailboxService::generate('forever');
        $expired = MailboxService::generate('1h');
        $expired->update(['expires_at' => now()->subMinute()]);

        $expiredPath = "private/temp_attachments/{$expired->id}/sample.txt";
        Storage::disk('local')->put($expiredPath, 'hello');

        $expiredEmail = TempEmail::create([
            'mailbox_id' => $expired->id,
            'recipient_email' => $expired->address,
            'subject' => 'Will cascade',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $trashPath = "private/temp_attachments/{$active->id}/old.txt";
        Storage::disk('local')->put($trashPath, 'old');

        $oldTrash = TempEmail::create([
            'mailbox_id' => $active->id,
            'recipient_email' => $active->address,
            'subject' => 'Old trash',
            'attachments_meta' => [['name' => 'old.txt', 'size_kb' => 1, 'mime' => 'text/plain', 'stored_path' => $trashPath]],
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
        Storage::disk('local')->assertMissing($expiredPath);
        Storage::disk('local')->assertMissing($trashPath);
    }

    public function test_generate_rate_limit_blocks_11th_request(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/mailbox/generate', ['lifespan' => '1h'])->assertCreated();
        }

        $this->postJson('/api/mailbox/generate', ['lifespan' => '1h'])->assertStatus(429);
    }

    // ==================== v2.0 Feature Tests ====================

    public function test_lookup_public_private_not_found_and_pin_verification(): void
    {
        $publicBox = MailboxService::generate('1d', '127.0.0.1', ['visibility' => 'public']);
        $privateBox = MailboxService::generate('1d', '127.0.0.1', ['visibility' => 'private', 'pin' => '4321']);

        // Public lookup -> 200
        $this->postJson('/api/mailbox/lookup', ['address' => $publicBox->address])
            ->assertOk()
            ->assertJsonPath('address', $publicBox->address)
            ->assertJsonPath('token', $publicBox->token);

        $this->assertEquals(1, $publicBox->fresh()->lookup_count);

        // Missing -> 404
        $this->postJson('/api/mailbox/lookup', ['address' => 'missing@sahaja-ai.my.id'])
            ->assertStatus(404)
            ->assertJsonPath('error', 'mailbox_not_found_or_expired');

        // Private without PIN/token -> 403
        $this->postJson('/api/mailbox/lookup', ['address' => $privateBox->address])
            ->assertStatus(403)
            ->assertJsonPath('error', 'private_mailbox_requires_token_or_pin')
            ->assertJsonPath('has_pin', true);

        // Private with wrong PIN -> 403
        $this->postJson('/api/mailbox/lookup/verify-pin', ['address' => $privateBox->address, 'pin' => '0000'])
            ->assertStatus(403);

        // Private with valid PIN -> 200
        $this->postJson('/api/mailbox/lookup/verify-pin', ['address' => $privateBox->address, 'pin' => '4321'])
            ->assertOk()
            ->assertJsonPath('token', $privateBox->token);

        $this->assertDatabaseCount('lookup_logs', 3);
    }

    public function test_lookup_rate_limit_blocks_21st_request(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/mailbox/lookup', ['address' => 'none@sahaja-ai.my.id'])->assertStatus(404);
        }

        $this->postJson('/api/mailbox/lookup', ['address' => 'none@sahaja-ai.my.id'])->assertStatus(429);
    }

    public function test_webhook_extracts_otp_label_thread_and_stores_small_attachment(): void
    {
        Storage::fake('local');
        $mailbox = MailboxService::generate('1d');

        $payload = [
            'to' => $mailbox->address,
            'from_name' => 'Auth Service',
            'from_email' => 'noreply@example.com',
            'subject' => 'Kode Verifikasi Login Anda',
            'body_text' => 'Gunakan kode OTP 847291 untuk masuk ke akun Anda.',
            'size_kb' => 3,
            'attachments_meta' => [
                ['name' => 'receipt.txt', 'size_kb' => 1, 'mime' => 'text/plain'],
            ],
            'attachments_data' => [
                ['name' => 'receipt.txt', 'size_kb' => 1, 'mime' => 'text/plain', 'content_base64' => base64_encode('Receipt OK')],
            ],
        ];

        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', $payload)
            ->assertNoContent();

        $email = TempEmail::where('mailbox_id', $mailbox->id)->firstOrFail();
        $this->assertSame('847291', $email->otp_code);
        $this->assertSame('otp', $email->label);
        $this->assertNotEmpty($email->thread_id);
        $this->assertNotEmpty($email->attachments_meta[0]['stored_path'] ?? null);

        // Download attachment with mailbox token
        $this->withHeader('X-Mailbox-Token', $mailbox->token)
            ->get('/api/mailbox/email/'.$email->id.'/attachment/0')
            ->assertOk();
    }

    public function test_bulk_actions_respect_mailbox_ownership(): void
    {
        $boxA = MailboxService::generate('1d');
        $boxB = MailboxService::generate('1d');

        $emailA1 = TempEmail::create(['mailbox_id' => $boxA->id, 'recipient_email' => $boxA->address, 'subject' => 'A1', 'size_kb' => 1, 'received_at' => now()]);
        $emailA2 = TempEmail::create(['mailbox_id' => $boxA->id, 'recipient_email' => $boxA->address, 'subject' => 'A2', 'size_kb' => 1, 'received_at' => now()]);
        $emailB1 = TempEmail::create(['mailbox_id' => $boxB->id, 'recipient_email' => $boxB->address, 'subject' => 'B1', 'size_kb' => 1, 'received_at' => now()]);

        $headers = ['X-Mailbox-Token' => $boxA->token];

        // Try to mark_read A1, A2, and B1 -> only A1 & A2 affected
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/bulk', ['action' => 'mark_read', 'ids' => [$emailA1->id, $emailA2->id, $emailB1->id]])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertTrue($emailA1->fresh()->is_read);
        $this->assertFalse($emailB1->fresh()->is_read);

        // Delete & restore & force_delete
        $this->withHeaders($headers)->postJson('/api/mailbox/bulk', ['action' => 'delete', 'ids' => [$emailA1->id]])->assertOk();
        $this->assertTrue($emailA1->fresh()->is_deleted);

        $this->withHeaders($headers)->postJson('/api/mailbox/bulk', ['action' => 'restore', 'ids' => [$emailA1->id]])->assertOk();
        $this->assertFalse($emailA1->fresh()->is_deleted);

        $this->withHeaders($headers)->postJson('/api/mailbox/bulk', ['action' => 'force_delete', 'ids' => [$emailA1->id]])->assertOk();
        $this->assertDatabaseMissing('temp_emails', ['id' => $emailA1->id]);
    }

    public function test_extend_expiry_respects_max_5_and_rotate_alias(): void
    {
        $mailbox = MailboxService::generate('1h');
        $headers = ['X-Mailbox-Token' => $mailbox->token];

        for ($i = 1; $i <= 5; $i++) {
            $this->withHeaders($headers)
                ->postJson('/api/mailbox/extend', ['lifespan' => '1h'])
                ->assertOk()
                ->assertJsonPath('extended_count', $i);
        }

        // 6th extend rejected
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/extend', ['lifespan' => '1h'])
            ->assertStatus(422);

        $oldAddress = $mailbox->address;
        $rot = $this->withHeaders($headers)->postJson('/api/mailbox/rotate')->assertOk();
        $this->assertNotSame($oldAddress, $rot->json('address'));
    }

    public function test_advanced_search_filters_and_thread_grouping(): void
    {
        $mailbox = MailboxService::generate('1d');
        $headers = ['X-Mailbox-Token' => $mailbox->token];

        TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_email' => 'billing@github.com',
            'recipient_email' => $mailbox->address,
            'subject' => 'Invoice May',
            'thread_id' => 'thread-1',
            'attachments_meta' => [['name' => 'inv.pdf', 'size_kb' => 10, 'mime' => 'application/pdf']],
            'size_kb' => 10,
            'received_at' => now()->subDays(2),
        ]);

        TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_email' => 'billing@github.com',
            'recipient_email' => $mailbox->address,
            'subject' => 'Re: Invoice May',
            'thread_id' => 'thread-1',
            'size_kb' => 2,
            'received_at' => now(),
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/mailbox/inbox?search='.urlencode('from:github subject:Invoice has:attachment'))
            ->assertOk()
            ->assertJsonCount(1, 'emails');

        $this->withHeaders($headers)
            ->getJson('/api/mailbox/inbox?group_threads=1')
            ->assertOk()
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.thread_count', 2);
    }

    public function test_share_token_is_read_only(): void
    {
        $mailbox = MailboxService::generate('1d');
        TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_email' => 'hi@example.com',
            'recipient_email' => $mailbox->address,
            'subject' => 'Shared Hello',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $share = $this->withHeader('X-Mailbox-Token', $mailbox->token)
            ->postJson('/api/mailbox/share')
            ->assertOk()
            ->assertJsonStructure(['share_token', 'share_url', 'share_expires_at']);

        $token = $share->json('share_token');

        $this->getJson('/api/share/'.$token.'/inbox')
            ->assertOk()
            ->assertJsonPath('read_only', true)
            ->assertJsonCount(1, 'emails');

        $this->get('/s/'.$token)->assertOk()->assertSee('Shared Hello');
    }

    public function test_ai_endpoints_handle_429_gracefully(): void
    {
        config([
            'tempmail.suite.ai.url' => 'https://ai.example.test/chat',
            'tempmail.suite.ai.api_key' => 'fake-key',
        ]);

        Http::fake([
            'https://ai.example.test/*' => Http::response(['error' => 'rate_limited'], 429),
        ]);

        $mailbox = MailboxService::generate('1d');
        $email = TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_email' => 'alert@suspicious.xyz',
            'recipient_email' => $mailbox->address,
            'subject' => 'Urgent: Verify your account password',
            'body_text' => 'Click http://1.2.3.4/login immediately',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $headers = ['X-Mailbox-Token' => $mailbox->token];

        $this->withHeaders($headers)
            ->postJson('/api/mailbox/email/'.$email->id.'/ai/summarize')
            ->assertOk()
            ->assertJsonPath('ok', false);

        $phishing = $this->withHeaders($headers)
            ->postJson('/api/mailbox/email/'.$email->id.'/ai/phishing')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertGreaterThanOrEqual(60, $phishing->json('score'));
    }

    public function test_send_internal_between_sahaja_mailboxes(): void
    {
        $sender = MailboxService::generate('1d');
        $receiver = MailboxService::generate('1d');

        $headers = ['X-Mailbox-Token' => $sender->token];

        // External domain rejected
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/send-internal', [
                'to_address' => 'someone@gmail.com',
                'subject' => 'No SMTP',
                'body' => 'Blocked',
            ])
            ->assertStatus(422);

        // Internal domain succeeds
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/send-internal', [
                'to_address' => $receiver->address,
                'subject' => 'Internal Hi',
                'body' => 'Hello peer!',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('temp_emails', [
            'mailbox_id' => $receiver->id,
            'sender_email' => $sender->address,
            'subject' => 'Internal Hi',
            'is_internal' => true,
        ]);
    }

    public function test_telegram_webhook_validates_secret_and_handles_commands(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $update = [
            'message' => [
                'chat' => ['id' => 99887766],
                'text' => '/tempmail 1h',
            ],
        ];

        $this->postJson('/api/telegram/tempmail-webhook', $update)->assertStatus(403);

        $resp = $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'tg-secret-123456')
            ->postJson('/api/telegram/tempmail-webhook', $update)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $createdAddress = $resp->json('result.address');
        $this->assertNotEmpty($createdAddress);

        $this->assertDatabaseHas('mailboxes', [
            'address' => $createdAddress,
            'telegram_chat_id' => '99887766',
        ]);

        // /inbox command
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'tg-secret-123456')
            ->postJson('/api/telegram/tempmail-webhook', [
                'message' => [
                    'chat' => ['id' => 99887766],
                    'text' => '/inbox '.$createdAddress,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.handled', true);
    }
}
