<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use InvalidArgumentException;

class AdminMessageService
{
    public static function sendToMailbox(Mailbox $mailbox, string $subject, string $bodyText): TempEmail
    {
        $sizeKb = (int) ceil(strlen($bodyText) / 1024);

        return TempEmail::create([
            'mailbox_id' => $mailbox->id,
            'sender_name' => (string) config('tempmail.admin_sender_name', 'SAHAJA Admin'),
            'sender_email' => (string) config('tempmail.admin_sender_email', 'admin@sahaja-ai.my.id'),
            'recipient_email' => $mailbox->address,
            'subject' => mb_substr($subject, 0, 500),
            'body_html' => null,
            'body_text' => mb_substr($bodyText, 0, 200_000),
            'size_kb' => max(0, min($sizeKb, 5000)),
            'is_admin_message' => true,
            'is_read' => false,
            'is_starred' => false,
            'is_deleted' => false,
            'deleted_at' => null,
            'received_at' => now(),
        ]);
    }

    public static function sendBroadcast(string $target, string $subject, string $bodyText): int
    {
        $query = match ($target) {
            'active' => Mailbox::active(),
            'all' => Mailbox::query(),
            default => throw new InvalidArgumentException("Invalid broadcast target: {$target}"),
        };

        $count = 0;
        $query->chunkById(200, function ($mailboxes) use ($subject, $bodyText, &$count) {
            foreach ($mailboxes as $mailbox) {
                self::sendToMailbox($mailbox, $subject, $bodyText);
                $count++;
            }
        });

        return $count;
    }
}

