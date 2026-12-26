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

    public function test_landing_page_loads_at_root(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('SAHAJA Mail');
        $response->assertSee('/app', false);
        $response->assertSee('4Ovs1cD1.png', false);
    }

    public function test_public_home_page_loads(): void
    {
        $response = $this->get('/app');
        $response->assertOk();
        $response->assertSee('SAHAJA Mail');
        $response->assertSee('mailApp()', false);
        $response->assertSee('toggleSidebar()', false);
        $response->assertSee('sandbox=""', false);
        $response->assertSee('/manifest.webmanifest', false);

        $this->get('/mail')->assertRedirect('/app');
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

    // ==================== v3.0 Feature Tests ====================

    public function test_rename_mailbox_keeps_old_alias_and_rejects_reserved_or_duplicate(): void
    {
        $boxA = MailboxService::generate('1d');
        $boxB = MailboxService::generate('1d');
        $oldLocal = $boxA->local_part;
        $oldAddress = $boxA->address;

        $headers = ['X-Mailbox-Token' => $boxA->token];

        // Reserved rejected -> 422
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/rename', ['local_part' => 'admin'])
            ->assertStatus(422);

        // Duplicate rejected -> 422
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/rename', ['local_part' => $boxB->local_part])
            ->assertStatus(422);

        // Valid rename
        $this->withHeaders($headers)
            ->postJson('/api/mailbox/rename', ['local_part' => 'my.custom-name'])
            ->assertOk()
            ->assertJsonPath('local_part', 'my.custom-name')
            ->assertJsonPath('address', 'my.custom-name@sahaja-ai.my.id')
            ->assertJsonPath('aliases.0', $oldLocal);

        // Inbound webhook to OLD address still lands in boxA
        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', [
                'to' => $oldAddress,
                'from_email' => 'old@example.com',
                'subject' => 'Via old alias',
                'body_text' => 'Still works',
                'size_kb' => 1,
            ])
            ->assertNoContent();

        // Inbound webhook to NEW address also lands in boxA
        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', [
                'to' => 'my.custom-name@sahaja-ai.my.id',
                'from_email' => 'new@example.com',
                'subject' => 'Via new address',
                'body_text' => 'Works too',
                'size_kb' => 1,
            ])
            ->assertNoContent();

        $this->assertEquals(2, $boxA->emails()->count());
    }

    public function test_compose_send_internal_creates_inbox_and_sent_copy(): void
    {
        $boxA = MailboxService::generate('1d');
        $boxB = MailboxService::generate('1d');

        $this->withHeader('X-Mailbox-Token', $boxA->token)
            ->postJson('/api/mailbox/send', [
                'to' => $boxB->address,
                'subject' => 'Halo dari A',
                'body' => 'Pesan internal v3',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'sent_internal');

        // Receiver inbox has email with is_sent=false
        $this->assertDatabaseHas('temp_emails', [
            'mailbox_id' => $boxB->id,
            'subject' => 'Halo dari A',
            'is_sent' => false,
            'delivery_status' => 'sent_internal',
        ]);

        // Sender sent folder has copy with is_sent=true
        $this->withHeader('X-Mailbox-Token', $boxA->token)
            ->getJson('/api/mailbox/inbox?folder=sent')
            ->assertOk()
            ->assertJsonCount(1, 'emails')
            ->assertJsonPath('emails.0.is_sent', true);
    }

    public function test_compose_send_external_handles_unconfigured_and_mocked_worker(): void
    {
        $box = MailboxService::generate('1d');
        $headers = ['X-Mailbox-Token' => $box->token];

        // Without worker config -> graceful failed status, no crash
        config(['tempmail.outbound.worker_send_url' => null, 'tempmail.outbound.worker_secret' => null]);

        $this->withHeaders($headers)
            ->postJson('/api/mailbox/send', [
                'to' => 'outside@gmail.com',
                'subject' => 'External Test',
                'body' => 'Hello outside',
            ])
            ->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('status', 'failed');

        // With mocked worker returning ok -> sent_external
        config([
            'tempmail.outbound.worker_send_url' => 'https://worker.example.test/send',
            'tempmail.outbound.worker_secret' => 'out-secret-123',
        ]);
        Http::fake([
            'https://worker.example.test/send' => Http::response(['ok' => true], 200),
        ]);

        $this->withHeaders($headers)
            ->postJson('/api/mailbox/send', [
                'to' => 'outside@gmail.com',
                'subject' => 'External OK',
                'body' => 'Delivered via worker',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'sent_external');
    }

    public function test_share_link_uses_configured_production_public_base_url(): void
    {
        config(['tempmail.public_base_url' => 'https://tempmail.sahaja-ai.my.id']);
        $box = MailboxService::generate('1d');

        $resp = $this->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/share')
            ->assertOk();

        $this->assertStringStartsWith('https://tempmail.sahaja-ai.my.id/s/', $resp->json('share_url'));
        $this->assertStringNotContainsString('localhost', $resp->json('share_url'));
    }

    public function test_admin_overhauled_pages_render_with_new_ui_structure(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin2@sahaja-ai.my.id',
            'password' => bcrypt('secret123'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('aria-label="Ganti tema"', false)
            ->assertSee('adminSidebar', false);

        $this->actingAs($admin)->get('/admin/mailboxes')->assertOk();
        $this->actingAs($admin)->get('/admin/lookup-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/compose')->assertOk();
    }

    // ==================== v3.2 SSO SAHAJA ID Feature Tests ====================

    public function test_sahaja_id_oauth_redirect_sets_state_and_redirects(): void
    {
        config([
            'sahaja_id.client_id' => 'client-test-123',
            'sahaja_id.redirect_uri' => 'https://tempmail.sahaja-ai.my.id/auth/sahaja-id/callback',
            'sahaja_id.authorize_url' => 'https://auth.sahaja-ai.my.id/oauth/authorize',
        ]);

        $response = $this->get('/auth/sahaja-id/redirect');
        $response->assertStatus(302);

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://auth.sahaja-ai.my.id/oauth/authorize?', $location);
        $this->assertStringContainsString('client_id=client-test-123', $location);
        $this->assertStringContainsString('response_type=code', $location);
        $this->assertStringContainsString('state=', $location);
        $this->assertNotEmpty(session('sahaja_id_oauth_state'));
    }

    public function test_sahaja_id_oauth_callback_creates_user_and_logs_in_or_rejects_bad_state(): void
    {
        config([
            'sahaja_id.client_id' => 'client-test-123',
            'sahaja_id.client_secret' => 'secret-xyz',
            'sahaja_id.redirect_uri' => 'https://tempmail.sahaja-ai.my.id/auth/sahaja-id/callback',
            'sahaja_id.token_url' => 'https://auth.sahaja-ai.my.id/oauth/token',
            'sahaja_id.userinfo_url' => 'https://auth.sahaja-ai.my.id/api/user',
        ]);

        // Invalid state -> /app?login=failed
        $this->withSession(['sahaja_id_oauth_state' => 'valid-state-123'])
            ->get('/auth/sahaja-id/callback?state=wrong&code=abc')
            ->assertRedirect('/app?login=failed');

        Http::fake([
            'https://auth.sahaja-ai.my.id/oauth/token' => Http::response([
                'access_token' => 'tok_access_123',
                'refresh_token' => 'tok_refresh_456',
                'expires_in' => 3600,
            ], 200),
            'https://auth.sahaja-ai.my.id/api/user' => Http::response([
                'id' => 77,
                'name' => 'Faqih SSO',
                'username' => 'faqihsso',
                'sahaja_email' => 'faqihsso@sahaja-ai.my.id',
                'email' => 'faqihsso@gmail.com',
                'avatar' => 'https://example.test/avatar.png',
                'is_admin' => true, // must NOT auto-grant admin
            ], 200),
        ]);

        $this->withSession(['sahaja_id_oauth_state' => 'valid-state-123'])
            ->get('/auth/sahaja-id/callback?state=valid-state-123&code=auth-code-999')
            ->assertRedirect('/app?login=success');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'provider' => 'sahaja_id',
            'provider_user_id' => '77',
            'username' => 'faqihsso',
            'sahaja_email' => 'faqihsso@sahaja-ai.my.id',
            'is_admin' => false,
        ]);

        // Non-admin SSO user must be blocked from /admin
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_guest_vs_logged_in_lifespan_limits_and_user_ownership(): void
    {
        // Guest blocked from 7d / 30d / forever
        $this->postJson('/api/mailbox/generate', ['lifespan' => '7d'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'login_required_for_this_lifespan');

        $this->postJson('/api/mailbox/generate', ['lifespan' => 'forever'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'login_required_for_this_lifespan');

        // Guest allowed 1h & 1d
        $this->postJson('/api/mailbox/generate', ['lifespan' => '1d'])->assertCreated();

        // Logged-in user allowed 7d / 30d / forever and user_id populated
        $user = User::factory()->create([
            'provider' => 'sahaja_id',
            'provider_user_id' => '88',
            'username' => 'member88',
            'sahaja_email' => 'member88@sahaja-ai.my.id',
            'is_admin' => false,
        ]);

        $gen = $this->actingAs($user)
            ->postJson('/api/mailbox/generate', ['lifespan' => 'forever'])
            ->assertCreated();

        $this->assertDatabaseHas('mailboxes', [
            'id' => $gen->json('id'),
            'user_id' => $user->id,
            'lifespan' => 'forever',
        ]);
    }

    public function test_user_mailboxes_claim_delete_and_logout(): void
    {
        $userA = User::factory()->create(['is_admin' => false]);
        $userB = User::factory()->create(['is_admin' => false]);

        $guestBox = MailboxService::generate('1d');
        $boxB = MailboxService::generate('1d', null, [], $userB->id);

        // Claim guestBox succeeds, boxB skipped
        $this->actingAs($userA)
            ->postJson('/api/mailbox/claim', ['tokens' => [$guestBox->token, $boxB->token]])
            ->assertOk()
            ->assertJsonCount(1, 'claimed')
            ->assertJsonPath('claimed.0.token', $guestBox->token);

        $this->assertSame($userA->id, $guestBox->fresh()->user_id);
        $this->assertSame($userB->id, $boxB->fresh()->user_id);

        // User A only sees own mailboxes
        $this->actingAs($userA)
            ->getJson('/api/user/mailboxes')
            ->assertOk()
            ->assertJsonCount(1, 'mailboxes')
            ->assertJsonPath('mailboxes.0.id', $guestBox->id);

        // User A cannot delete User B's mailbox
        $this->actingAs($userA)
            ->deleteJson('/api/user/mailboxes/'.$boxB->id)
            ->assertStatus(403);

        // User A can delete own mailbox
        $this->actingAs($userA)
            ->deleteJson('/api/user/mailboxes/'.$guestBox->id)
            ->assertNoContent();
        $this->assertDatabaseMissing('mailboxes', ['id' => $guestBox->id]);

        // Logout clears session -> /api/user/mailboxes returns 401
        $this->actingAs($userA)
            ->postJson('/logout')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->getJson('/api/user/mailboxes')->assertStatus(401);
    }

    // ==================== v3.2.1 Cloud Sahaja Phase 1 Tests ====================

    public function test_save_to_cloud_requires_login_for_guest(): void
    {
        $box = MailboxService::generate('1d');
        $email = TempEmail::create([
            'mailbox_id' => $box->id,
            'sender_email' => 'hello@example.com',
            'recipient_email' => $box->address,
            'subject' => 'Guest Cloud Test',
            'body_text' => 'Body',
            'size_kb' => 2,
            'received_at' => now(),
        ]);

        $this->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/email/'.$email->id.'/save-to-cloud')
            ->assertStatus(401)
            ->assertJsonPath('error', 'login_required');
    }

    public function test_save_to_cloud_sends_sso_headers_and_handles_success_404_and_timeout(): void
    {
        config([
            'tempmail.suite.cloud_sahaja.base_url' => 'https://cloud.example.test',
            'tempmail.suite.cloud_sahaja.save_endpoint' => '/api/integrations/tempmail/save',
            'tempmail.suite.cloud_sahaja.internal_secret' => 'shared-secret-999',
        ]);

        $ssoUser = User::factory()->create([
            'provider' => 'sahaja_id',
            'provider_user_id' => '505',
            'username' => 'faqih505',
            'sahaja_email' => 'faqih505@sahaja-ai.my.id',
            'access_token' => 'sso-bearer-token-abc',
            'is_admin' => false,
        ]);

        $box = MailboxService::generate('7d', null, [], $ssoUser->id);
        $email = TempEmail::create([
            'mailbox_id' => $box->id,
            'sender_email' => 'billing@example.com',
            'recipient_email' => $box->address,
            'subject' => 'Invoice Cloud',
            'body_text' => 'Detail tagihan.',
            'size_kb' => 5,
            'received_at' => now(),
        ]);

        $attempt = 0;
        Http::fake(function ($request) use (&$attempt) {
            $attempt++;

            if ($attempt === 1) {
                $this->assertSame('Bearer sso-bearer-token-abc', $request->header('Authorization')[0] ?? '');
                $this->assertSame('505', $request->header('X-Sahaja-Id-User')[0] ?? '');
                $this->assertSame('faqih505@sahaja-ai.my.id', $request->header('X-Sahaja-Id-Email')[0] ?? '');
                $this->assertSame('shared-secret-999', $request->header('X-Internal-Secret')[0] ?? '');
                $this->assertIsInt($request['size_kb']);

                return Http::response([
                    'ok' => true,
                    'cloud_file_id' => 123,
                    'url' => 'https://cloud.example.test/files/123',
                ], 201);
            }

            if ($attempt === 2) {
                return Http::response([
                    'error' => 'user_not_linked',
                    'message' => 'Buka Cloud Sahaja dan masuk dengan SAHAJA ID terlebih dahulu.',
                ], 404);
            }

            throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
        });

        // 1. Success (201) + verify headers & integer size_kb
        $this->actingAs($ssoUser)
            ->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/email/'.$email->id.'/save-to-cloud')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('cloud_file_id', 123);

        // 2. 404 user_not_linked -> polite error
        $this->actingAs($ssoUser)
            ->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/email/'.$email->id.'/save-to-cloud')
            ->assertStatus(404)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error', 'cloud_user_not_linked');

        // 3. Connection exception -> polite cloud_unreachable (never 500)
        $this->actingAs($ssoUser)
            ->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/email/'.$email->id.'/save-to-cloud')
            ->assertStatus(502)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error', 'cloud_unreachable');
    }

    // ==================== v3.4 Feature Tests ====================

    public function test_ai_routes_are_removed_and_return_404(): void
    {
        $box = MailboxService::generate('1d');
        $email = TempEmail::create([
            'mailbox_id' => $box->id,
            'recipient_email' => $box->address,
            'subject' => 'No AI',
            'size_kb' => 1,
            'received_at' => now(),
        ]);

        $headers = ['X-Mailbox-Token' => $box->token];
        $this->withHeaders($headers)->postJson('/api/mailbox/email/'.$email->id.'/ai/summarize')->assertStatus(404);
        $this->withHeaders($headers)->postJson('/api/mailbox/email/'.$email->id.'/ai/phishing')->assertStatus(404);
    }

    public function test_attachment_4096_kb_limit_and_cloud_save_handles_large_metadata(): void
    {
        Storage::fake('local');
        config([
            'tempmail.suite.cloud_sahaja.base_url' => 'https://cloud.example.test',
            'tempmail.suite.cloud_sahaja.save_endpoint' => '/api/integrations/tempmail/save',
            'tempmail.suite.cloud_sahaja.internal_secret' => 'sec-4096',
        ]);

        $ssoUser = User::factory()->create([
            'provider' => 'sahaja_id',
            'provider_user_id' => '606',
            'username' => 'user606',
            'sahaja_email' => 'user606@sahaja-ai.my.id',
            'access_token' => 'tok-606',
            'is_admin' => false,
        ]);

        $box = MailboxService::generate('7d', null, [], $ssoUser->id);

        // 2444 KB attachment (<= 4096 KB) should be stored locally
        $bytes2444 = str_repeat('A', 2444 * 1024);
        $this->withHeader('X-Webhook-Secret', 'test-secret-1234567890123456789012')
            ->postJson('/api/webhook/mail', [
                'to' => $box->address,
                'from_email' => 'sender@example.com',
                'subject' => 'File 2444 KB',
                'body_text' => 'Terlampir 2444 KB',
                'size_kb' => 2450,
                'attachments_meta' => [['name' => 'doc.pdf', 'size_kb' => 2444, 'mime' => 'application/pdf']],
                'attachments_data' => [['name' => 'doc.pdf', 'size_kb' => 2444, 'mime' => 'application/pdf', 'content_base64' => base64_encode($bytes2444)]],
            ])
            ->assertNoContent();

        $emailSmall = TempEmail::where('mailbox_id', $box->id)->where('subject', 'File 2444 KB')->firstOrFail();
        $this->assertNotEmpty($emailSmall->attachments_meta[0]['stored_path'] ?? null);

        // > 4096 KB attachment -> metadata kept, stored_path null, Cloud save still succeeds with body_text
        $emailLarge = TempEmail::create([
            'mailbox_id' => $box->id,
            'sender_email' => 'sender@example.com',
            'recipient_email' => $box->address,
            'subject' => 'File 5000 KB',
            'body_text' => 'Body tetap terkirim ke Cloud.',
            'attachments_meta' => [['name' => 'huge.zip', 'size_kb' => 5000, 'mime' => 'application/zip', 'stored_path' => null]],
            'size_kb' => 5000,
            'received_at' => now(),
        ]);

        Http::fake(function ($request) {
            $this->assertSame([], $request['attachments_data']);
            $this->assertCount(1, $request['attachments_meta']);
            $this->assertTrue($request['truncated']);

            return Http::response(['ok' => true, 'cloud_file_id' => 99], 201);
        });

        $this->actingAs($ssoUser)
            ->withHeader('X-Mailbox-Token', $box->token)
            ->postJson('/api/mailbox/email/'.$emailLarge->id.'/save-to-cloud')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_sso_callback_provisions_permanent_mailbox_spared_by_purge(): void
    {
        config([
            'sahaja_id.client_id' => 'client-test-123',
            'sahaja_id.client_secret' => 'secret-xyz',
            'sahaja_id.redirect_uri' => 'https://tempmail.sahaja-ai.my.id/auth/sahaja-id/callback',
            'sahaja_id.token_url' => 'https://auth.sahaja-ai.my.id/oauth/token',
            'sahaja_id.userinfo_url' => 'https://auth.sahaja-ai.my.id/api/user',
        ]);

        Http::fake([
            'https://auth.sahaja-ai.my.id/oauth/token' => Http::response(['access_token' => 'tok_perm', 'expires_in' => 3600], 200),
            'https://auth.sahaja-ai.my.id/api/user' => Http::response([
                'id' => 901,
                'name' => 'Monyet Dev',
                'username' => 'monyet',
                'sahaja_email' => 'monyet@sahaja-ai.my.id',
                'email' => 'monyet@sahaja-ai.my.id',
            ], 200),
        ]);

        $this->withSession(['sahaja_id_oauth_state' => 'state-perm'])
            ->get('/auth/sahaja-id/callback?state=state-perm&code=code-perm')
            ->assertRedirect('/app?login=success');

        $permBox = Mailbox::where('local_part', 'monyet')->firstOrFail();
        $this->assertTrue($permBox->is_permanent);
        $this->assertSame('forever', $permBox->lifespan);
        $this->assertNull($permBox->expires_at);

        // Even if expires_at somehow set in past, tempmail:purge MUST NOT delete is_permanent=true
        $permBox->update(['expires_at' => now()->subDay()]);
        Artisan::call('tempmail:purge');
        $this->assertDatabaseHas('mailboxes', ['id' => $permBox->id]);
    }

    public function test_internal_ensure_permanent_mailbox_and_notify_api(): void
    {
        config(['tempmail.internal.secret' => 'internal-secret-store-xyz']);

        // Without / wrong secret -> 403
        $this->postJson('/api/internal/ensure-permanent-mailbox', [
            'username' => 'storedev',
            'sahaja_user_id' => '333',
        ])->assertStatus(403);

        $this->withHeader('X-Internal-Secret', 'wrong')
            ->postJson('/api/internal/notify', ['to' => 'storedev@sahaja-ai.my.id', 'subject' => 'Hi', 'body_text' => 'Test'])
            ->assertStatus(403);

        $headers = ['X-Internal-Secret' => 'internal-secret-store-xyz'];

        // Ensure permanent mailbox -> 200 created=true
        $this->withHeaders($headers)
            ->postJson('/api/internal/ensure-permanent-mailbox', [
                'username' => 'storedev',
                'sahaja_user_id' => '333',
                'sahaja_email' => 'storedev@sahaja-ai.my.id',
                'name' => 'Store Dev',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('address', 'storedev@sahaja-ai.my.id')
            ->assertJsonPath('created', true);

        // Notify existing permanent mailbox -> 201
        $this->withHeaders($headers)
            ->postJson('/api/internal/notify', [
                'to' => 'storedev@sahaja-ai.my.id',
                'sender_name' => 'SAHAJA Store Admin',
                'sender_email' => 'store@sahaja-ai.my.id',
                'subject' => 'Aplikasi Anda Disetujui',
                'body_text' => 'Selamat, aplikasi Anda telah live di SAHAJA Store.',
                'is_admin_message' => true,
                'label' => 'important',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mailbox_address', 'storedev@sahaja-ai.my.id');

        $this->assertDatabaseHas('temp_emails', [
            'recipient_email' => 'storedev@sahaja-ai.my.id',
            'subject' => 'Aplikasi Anda Disetujui',
            'is_admin_message' => true,
            'label' => 'important',
        ]);

        // Notify non-existent mailbox -> 404
        $this->withHeaders($headers)
            ->postJson('/api/internal/notify', [
                'to' => 'ghostuser@sahaja-ai.my.id',
                'subject' => 'Test',
                'body_text' => 'Body',
            ])
            ->assertStatus(404)
            ->assertJsonPath('error', 'mailbox_not_found');
    }

    // ==================== v3.4.1 Hotfix Tests ====================

    public function test_auth_me_auto_provisions_permanent_mailbox_for_existing_sso_user(): void
    {
        $ssoUser = User::factory()->create([
            'provider' => 'sahaja_id',
            'provider_user_id' => '707',
            'username' => 'qihh',
            'sahaja_email' => 'qihh@sahaja-ai.my.id',
            'is_admin' => false,
        ]);

        $this->assertDatabaseMissing('mailboxes', ['local_part' => 'qihh']);

        $this->actingAs($ssoUser)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.username', 'qihh');

        $this->assertDatabaseHas('mailboxes', [
            'local_part' => 'qihh',
            'address' => 'qihh@sahaja-ai.my.id',
            'user_id' => $ssoUser->id,
            'is_permanent' => true,
            'lifespan' => 'forever',
        ]);
    }

    public function test_user_mailboxes_returns_token_counts_and_orders_permanent_first(): void
    {
        $ssoUser = User::factory()->create([
            'provider' => 'sahaja_id',
            'provider_user_id' => '808',
            'username' => 'qihh2',
            'sahaja_email' => 'qihh2@sahaja-ai.my.id',
            'is_admin' => false,
        ]);

        // Create a temporary mailbox first (newer or existing)
        $tempBox = MailboxService::generate('7d', null, [], $ssoUser->id);

        // Calling /api/user/mailboxes auto-provisions permanent mailbox & orders it first
        $resp = $this->actingAs($ssoUser)
            ->getJson('/api/user/mailboxes')
            ->assertOk();

        $list = $resp->json('mailboxes');
        $this->assertCount(2, $list);
        $this->assertTrue($list[0]['is_permanent']);
        $this->assertSame('qihh2@sahaja-ai.my.id', $list[0]['address']);
        $this->assertNotEmpty($list[0]['token']);
        $this->assertSame(0, $list[0]['unread']);
        $this->assertSame(0, $list[0]['total']);
        $this->assertSame($tempBox->address, $list[1]['address']);
        $this->assertFalse($list[1]['is_permanent']);

        // Add 2 inbox emails (1 unread, 1 read) + 1 sent email to permanent mailbox
        $permBox = Mailbox::where('local_part', 'qihh2')->firstOrFail();
        TempEmail::create([
            'mailbox_id' => $permBox->id,
            'recipient_email' => $permBox->address,
            'subject' => 'Unread 1',
            'size_kb' => 1,
            'is_read' => false,
            'is_sent' => false,
            'received_at' => now(),
        ]);
        TempEmail::create([
            'mailbox_id' => $permBox->id,
            'recipient_email' => $permBox->address,
            'subject' => 'Read 1',
            'size_kb' => 1,
            'is_read' => true,
            'is_sent' => false,
            'received_at' => now(),
        ]);
        TempEmail::create([
            'mailbox_id' => $permBox->id,
            'recipient_email' => 'other@sahaja-ai.my.id',
            'subject' => 'Sent 1',
            'size_kb' => 1,
            'is_read' => true,
            'is_sent' => true,
            'received_at' => now(),
        ]);

        $this->actingAs($ssoUser)
            ->getJson('/api/user/mailboxes')
            ->assertOk()
            ->assertJsonPath('mailboxes.0.unread', 1)
            ->assertJsonPath('mailboxes.0.total', 2);

        // Logout and re-login preserves permanent mailbox, and purge does not delete it
        $this->actingAs($ssoUser)->postJson('/logout')->assertOk();
        Artisan::call('tempmail:purge');

        $this->assertDatabaseHas('mailboxes', ['id' => $permBox->id, 'is_permanent' => true]);
        $this->actingAs($ssoUser)
            ->getJson('/api/user/mailboxes')
            ->assertOk()
            ->assertJsonPath('mailboxes.0.address', 'qihh2@sahaja-ai.my.id')
            ->assertJsonPath('mailboxes.0.token', $permBox->token);
    }
}
