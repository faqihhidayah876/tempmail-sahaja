<?php

use App\Http\Controllers\Api\InboxController;
use App\Http\Controllers\Api\MailboxController;
use App\Http\Controllers\Api\WebhookMailController;
use Illuminate\Support\Facades\Route;

Route::post('/mailbox/generate', [MailboxController::class, 'generate'])
    ->middleware('throttle:10,1');

Route::middleware(['throttle:60,1', 'mailbox.token'])->group(function () {
    Route::get('/mailbox/info', [MailboxController::class, 'info']);
    Route::get('/mailbox/inbox', [InboxController::class, 'list']);
    Route::get('/mailbox/email/{id}', [InboxController::class, 'show']);
    Route::post('/mailbox/email/{id}/star', [InboxController::class, 'toggleStar']);
    Route::post('/mailbox/email/{id}/read', [InboxController::class, 'markRead']);
    Route::delete('/mailbox/email/{id}', [InboxController::class, 'softDelete']);
    Route::post('/mailbox/email/{id}/restore', [InboxController::class, 'restore']);
    Route::delete('/mailbox/email/{id}/force', [InboxController::class, 'forceDelete']);
    Route::delete('/mailbox/trash/empty', [InboxController::class, 'emptyTrash']);
});

Route::post('/webhook/mail', [WebhookMailController::class, 'store'])
    ->middleware('throttle:120,1');

