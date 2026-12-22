<?php

namespace App\Services;

use App\Models\Mailbox;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class MailboxService
{
    public const VALID_LIFESPANS = ['1h', '1d', '7d', '30d', 'forever'];

    public static function generate(string $lifespan, ?string $ip = null): Mailbox
    {
        if (! in_array($lifespan, self::VALID_LIFESPANS, true)) {
            throw new InvalidArgumentException("Invalid lifespan: {$lifespan}");
        }

        $localPart = null;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = Str::lower(Str::random(10));
            if (! Mailbox::where('local_part', $candidate)->exists()) {
                $localPart = $candidate;
                break;
            }
        }

        if ($localPart === null) {
            throw new RuntimeException('Unable to generate unique mailbox address.');
        }

        $expiresAt = match ($lifespan) {
            '1h' => now()->addHour(),
            '1d' => now()->addDay(),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            'forever' => null,
        };

        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');

        return Mailbox::create([
            'local_part' => $localPart,
            'address' => $localPart.'@'.$domain,
            'token' => Str::random(48),
            'lifespan' => $lifespan,
            'expires_at' => $expiresAt,
            'ip_created' => $ip,
            'last_accessed_at' => now(),
        ]);
    }

    public static function findByToken(string $token): ?Mailbox
    {
        return Mailbox::where('token', $token)->first();
    }

    public static function purgeExpired(): int
    {
        return Mailbox::whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();
    }
}

