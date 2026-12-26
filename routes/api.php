<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InboxController;
use App\Http\Controllers\Api\InternalMailController;
use App\Http\Controllers\Api\MailboxController;
use App\Http\Controllers\Api\ShareController;
use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Controllers\Api\WebhookMailController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/me', [AuthController::class, 'me'])
    ->middleware('throttle:60,1');

Route::get('/user/mailboxes', [MailboxController::class, 'userMailboxes'])
    ->middleware('throttle:60,1');

Route::post('/mailbox/claim', [MailboxController::class, 'claim'])
    ->middleware('throttle:20,1');

Route::delete('/user/mailboxes/{mailbox}', [MailboxController::class, 'destroyUserMailbox'])
    ->middleware('throttle:30,1');

Route::post('/mailbox/generate', [MailboxController::class, 'generate'])
    ->middleware('throttle:10,1');

Route::post('/mailbox/lookup', [MailboxController::class, 'lookup'])
    ->middleware('throttle:20,1');

Route::post('/mailbox/lookup/verify-pin', [MailboxController::class, 'verifyPin'])
    ->middleware('throttle:10,1');

Route::middleware(['throttle:60,1', 'mailbox.token'])->group(function () {
    Route::get('/mailbox/info', [MailboxController::class, 'info']);
    Route::post('/mailbox/settings', [MailboxController::class, 'updateSettings']);
    Route::post('/mailbox/extend', [MailboxController::class, 'extend']);
    Route::post('/mailbox/rotate', [MailboxController::class, 'rotate']);
    Route::post('/mailbox/rename', [MailboxController::class, 'rename'])->middleware('throttle:10,1');
    Route::post('/mailbox/share', [MailboxController::class, 'share']);
    Route::post('/mailbox/send', [MailboxController::class, 'send'])->middleware('throttle:10,1');
    Route::post('/mailbox/send-internal', [MailboxController::class, 'sendInternal']);

    Route::get('/mailbox/inbox', [InboxController::class, 'list']);
    Route::post('/mailbox/bulk', [InboxController::class, 'bulk']);
    Route::get('/mailbox/email/{id}', [InboxController::class, 'show']);
    Route::post('/mailbox/email/{id}/star', [InboxController::class, 'toggleStar']);
    Route::post('/mailbox/email/{id}/read', [InboxController::class, 'markRead']);
    Route::delete('/mailbox/email/{id}', [InboxController::class, 'softDelete']);
    Route::post('/mailbox/email/{id}/restore', [InboxController::class, 'restore']);
    Route::delete('/mailbox/email/{id}/force', [InboxController::class, 'forceDelete']);
    Route::post('/mailbox/email/{id}/burn', [InboxController::class, 'burn']);
    Route::get('/mailbox/email/{id}/attachment/{index}', [InboxController::class, 'downloadAttachment']);
    Route::post('/mailbox/email/{id}/save-to-cloud', [InboxController::class, 'saveToCloud']);
    Route::delete('/mailbox/trash/empty', [InboxController::class, 'emptyTrash']);
});

Route::middleware(['internal.secret', 'throttle:120,1'])->prefix('internal')->group(function () {
    Route::post('/ensure-permanent-mailbox', [InternalMailController::class, 'ensurePermanentMailbox']);
    Route::post('/notify', [InternalMailController::class, 'notify']);
});

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/share/{share_token}/inbox', [ShareController::class, 'inbox']);
    Route::get('/share/{share_token}/email/{id}', [ShareController::class, 'email']);
});

Route::post('/webhook/mail', [WebhookMailController::class, 'store'])
    ->middleware('throttle:120,1');

Route::post('/telegram/tempmail-webhook', [TelegramWebhookController::class, 'handle'])
    ->middleware('throttle:60,1');
