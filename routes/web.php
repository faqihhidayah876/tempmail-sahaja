<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LookupLogController;
use App\Http\Controllers\Admin\MailboxController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Api\ShareController;
use App\Http\Controllers\Auth\SahajaIdAuthController;
use App\Http\Controllers\Web\MailAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MailAppController::class, 'landing'])->name('landing');
Route::get('/app', [MailAppController::class, 'index'])->name('home');
Route::redirect('/mail', '/app');
Route::get('/s/{share_token}', [ShareController::class, 'show'])->name('share.show');

Route::get('/auth/sahaja-id/redirect', [SahajaIdAuthController::class, 'redirect'])->name('auth.sahaja-id.redirect');
Route::get('/auth/sahaja-id/callback', [SahajaIdAuthController::class, 'callback'])->name('auth.sahaja-id.callback');
Route::post('/logout', [SahajaIdAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('admin.login.submit');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/mailboxes', [MailboxController::class, 'index'])->name('mailboxes.index');
    Route::get('/mailboxes/{mailbox}', [MailboxController::class, 'show'])->name('mailboxes.show');
    Route::delete('/mailboxes/{mailbox}', [MailboxController::class, 'destroy'])->name('mailboxes.destroy');
    Route::post('/mailboxes/{mailbox}/toggle-visibility', [MailboxController::class, 'toggleVisibility'])->name('mailboxes.toggle-visibility');
    Route::post('/mailboxes/{mailbox}/reset-pin', [MailboxController::class, 'resetPin'])->name('mailboxes.reset-pin');
    Route::get('/lookup-logs', [LookupLogController::class, 'index'])->name('lookup-logs.index');
    Route::get('/compose', [MessageController::class, 'composeForm'])->name('compose');
    Route::post('/compose/send', [MessageController::class, 'send'])->name('compose.send');
    Route::delete('/emails/{email}', [MessageController::class, 'destroyEmail'])->name('emails.destroy');
    Route::post('/purge', [DashboardController::class, 'manualPurge'])->name('purge');
    Route::post('/purge-forever', [DashboardController::class, 'purgeForeverOldest'])->name('purge-forever');
});
