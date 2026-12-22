<?php

namespace App\Console\Commands;

use App\Models\TempEmail;
use App\Services\MailboxService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeExpiredMailboxes extends Command
{
    protected $signature = 'tempmail:purge';

    protected $description = 'Purge expired mailboxes and trash emails older than 7 days';

    public function handle(): int
    {
        $mailboxes = MailboxService::purgeExpired();
        $oldTrash = TempEmail::where('is_deleted', true)
            ->whereNotNull('deleted_at')
            ->where('deleted_at', '<', now()->subDays(7))
            ->delete();

        $message = "Purged {$mailboxes} expired mailboxes, {$oldTrash} old trash emails";

        Log::info($message);
        $this->info($message);

        return self::SUCCESS;
    }
}

