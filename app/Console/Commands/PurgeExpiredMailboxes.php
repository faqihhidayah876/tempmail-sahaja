<?php

namespace App\Console\Commands;

use App\Models\TempEmail;
use App\Services\MailboxService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeExpiredMailboxes extends Command
{
    protected $signature = 'tempmail:purge';

    protected $description = 'Purge expired mailboxes, old trash emails, and orphaned attachment files';

    public function handle(): int
    {
        $mailboxes = MailboxService::purgeExpired();

        $oldTrashEmails = TempEmail::where('is_deleted', true)
            ->whereNotNull('deleted_at')
            ->where('deleted_at', '<', now()->subDays(7))
            ->get();

        foreach ($oldTrashEmails as $email) {
            MailboxService::cleanupAttachmentsForEmail($email);
        }

        $oldTrash = $oldTrashEmails->isNotEmpty()
            ? TempEmail::whereIn('id', $oldTrashEmails->pluck('id'))->delete()
            : 0;

        $message = "Purged {$mailboxes} expired mailboxes, {$oldTrash} old trash emails";

        Log::info($message);
        $this->info($message);

        return self::SUCCESS;
    }
}
