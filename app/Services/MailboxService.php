<?php

namespace App\Services;

use App\Models\Mailbox;
use App\Models\TempEmail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class MailboxService
{
    public const VALID_LIFESPANS = ['1h', '1d', '7d', '30d', 'forever'];

    public const GUEST_LIFESPANS = ['1h', '1d'];

    public const MAX_EXTEND_COUNT = 5;

    public static function generate(string $lifespan, ?string $ip = null, array $options = [], ?int $userId = null): Mailbox
    {
        if (! in_array($lifespan, self::VALID_LIFESPANS, true)) {
            throw new InvalidArgumentException("Invalid lifespan: {$lifespan}");
        }

        $prefix = isset($options['prefix_alias']) ? preg_replace('/[^a-z0-9]/', '', Str::lower((string) $options['prefix_alias'])) : '';
        $prefix = substr((string) $prefix, 0, 12);

        $localPart = self::generateUniqueLocalPart($prefix);
        $expiresAt = self::computeExpiresAt($lifespan);
        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');

        $rawVisibility = $options['visibility'] ?? 'public';
        $visibility = in_array($rawVisibility, ['public', 'private'], true)
            ? $rawVisibility
            : 'public';

        $pinHash = null;
        if (! empty($options['pin'])) {
            $pinHash = Hash::make((string) $options['pin']);
        }

        return Mailbox::create([
            'user_id' => $userId ?? ($options['user_id'] ?? null),
            'local_part' => $localPart,
            'address' => $localPart.'@'.$domain,
            'token' => Str::random(48),
            'lifespan' => $lifespan,
            'visibility' => $visibility,
            'pin_hash' => $pinHash,
            'prefix_alias' => $prefix !== '' ? $prefix : null,
            'aliases' => [],
            'telegram_chat_id' => ! empty($options['telegram_chat_id']) ? (string) $options['telegram_chat_id'] : null,
            'burn_after_read' => (bool) ($options['burn_after_read'] ?? false),
            'extended_count' => 0,
            'lookup_count' => 0,
            'expires_at' => $expiresAt,
            'ip_created' => $ip,
            'last_accessed_at' => now(),
        ]);
    }

    public static function generateUniqueLocalPart(string $prefix = ''): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $random = Str::lower(Str::random($prefix !== '' ? 8 : 10));
            $candidate = $prefix !== '' ? "{$prefix}.{$random}" : $random;
            if (! Mailbox::where('local_part', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to generate unique mailbox address.');
    }

    public static function computeExpiresAt(string $lifespan, $baseTime = null)
    {
        $base = $baseTime ? $baseTime->copy() : now();

        return match ($lifespan) {
            '1h' => $base->addHour(),
            '1d' => $base->addDay(),
            '7d' => $base->addDays(7),
            '30d' => $base->addDays(30),
            'forever' => null,
            default => throw new InvalidArgumentException("Invalid lifespan: {$lifespan}"),
        };
    }

    public static function extend(Mailbox $mailbox, string $lifespan): Mailbox
    {
        if ($mailbox->lifespan === 'forever' || $mailbox->expires_at === null) {
            throw new InvalidArgumentException('Mailbox dengan masa aktif selamanya tidak perlu diperpanjang.');
        }

        if ($lifespan === 'forever' || ! in_array($lifespan, self::VALID_LIFESPANS, true)) {
            throw new InvalidArgumentException('Pilihan perpanjangan tidak valid.');
        }

        if ($mailbox->extended_count >= self::MAX_EXTEND_COUNT) {
            throw new InvalidArgumentException('Batas perpanjangan maksimal (5x) telah tercapai.');
        }

        $base = $mailbox->expires_at->isFuture() ? $mailbox->expires_at : now();
        $newExpiresAt = self::computeExpiresAt($lifespan, $base);

        $mailbox->update([
            'expires_at' => $newExpiresAt,
            'extended_count' => $mailbox->extended_count + 1,
        ]);

        return $mailbox->fresh();
    }

    public static function rotate(Mailbox $mailbox): Mailbox
    {
        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');
        $newLocalPart = self::generateUniqueLocalPart((string) ($mailbox->prefix_alias ?? ''));

        $mailbox->update([
            'local_part' => $newLocalPart,
            'address' => $newLocalPart.'@'.$domain,
        ]);

        return $mailbox->fresh();
    }

    public static function rename(Mailbox $mailbox, string $newLocalPart): Mailbox
    {
        if ($mailbox->is_permanent) {
            throw new InvalidArgumentException('Mailbox permanen akun SAHAJA ID tidak dapat diubah namanya.');
        }

        $candidate = Str::lower(trim($newLocalPart));

        if (! preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $candidate)) {
            throw new InvalidArgumentException('Nama email harus 3–32 karakter (huruf kecil, angka, titik, garis bawah, atau strip) dan diawali huruf/angka.');
        }

        $reserved = array_map('strtolower', (array) config('tempmail.reserved_local_parts', []));
        if (in_array($candidate, $reserved, true)) {
            throw new InvalidArgumentException("Nama '{$candidate}' termasuk daftar terlarang (reserved).");
        }

        if ($candidate === $mailbox->local_part) {
            throw new InvalidArgumentException('Nama email baru sama dengan nama saat ini.');
        }

        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');
        $newAddress = $candidate.'@'.$domain;

        $existsDirect = Mailbox::where('id', '!=', $mailbox->id)
            ->where(function ($q) use ($candidate, $newAddress) {
                $q->where('local_part', $candidate)->orWhere('address', $newAddress);
            })
            ->exists();

        if ($existsDirect) {
            throw new InvalidArgumentException('Nama email tersebut sudah digunakan.');
        }

        $existsInAliases = Mailbox::active()
            ->where('id', '!=', $mailbox->id)
            ->where('aliases', 'like', '%"'.$candidate.'"%')
            ->exists();

        if ($existsInAliases) {
            throw new InvalidArgumentException('Nama email tersebut sedang aktif sebagai alias mailbox lain.');
        }

        $aliases = is_array($mailbox->aliases) ? $mailbox->aliases : [];
        if (! in_array($mailbox->local_part, $aliases, true)) {
            $aliases[] = $mailbox->local_part;
        }
        // Remove new local_part from aliases if user renames back to a previous alias
        $aliases = array_values(array_filter($aliases, fn ($a) => $a !== $candidate));

        $mailbox->update([
            'local_part' => $candidate,
            'address' => $newAddress,
            'aliases' => $aliases,
        ]);

        return $mailbox->fresh();
    }

    public static function findActiveByLocalPartOrAlias(string $localPart): ?Mailbox
    {
        $lp = Str::lower(trim($localPart));
        if ($lp === '') {
            return null;
        }

        $direct = Mailbox::active()->where('local_part', $lp)->first();
        if ($direct) {
            return $direct;
        }

        $candidates = Mailbox::active()
            ->whereNotNull('aliases')
            ->where('aliases', 'like', '%"'.$lp.'"%')
            ->get();

        foreach ($candidates as $m) {
            $aliases = is_array($m->aliases) ? $m->aliases : [];
            if (in_array($lp, $aliases, true)) {
                return $m;
            }
        }

        return null;
    }

    public static function buildShareUrl(string $shareToken): string
    {
        $base = (string) (config('tempmail.public_base_url') ?: config('app.url') ?: url('/'));

        return rtrim($base, '/').'/s/'.$shareToken;
    }

    public static function findByToken(string $token): ?Mailbox
    {
        return Mailbox::where('token', $token)->first();
    }

    public static function cleanupAttachmentsForMailbox(int $mailboxId): void
    {
        $dir = "private/temp_attachments/{$mailboxId}";
        if (Storage::disk('local')->exists($dir)) {
            Storage::disk('local')->deleteDirectory($dir);
        }
    }

    public static function cleanupAttachmentsForEmail(TempEmail $email): void
    {
        $attachments = is_array($email->attachments_meta) ? $email->attachments_meta : [];
        foreach ($attachments as $att) {
            if (! empty($att['stored_path']) && Storage::disk('local')->exists($att['stored_path'])) {
                Storage::disk('local')->delete($att['stored_path']);
            }
        }
    }

    /**
     * Idempotent helper to ensure permanent mailbox {username}@domain exists for an SSO user.
     */
    public static function ensurePermanentMailboxForUser(?User $user): ?Mailbox
    {
        if (! $user || $user->provider !== 'sahaja_id' || empty($user->username)) {
            return null;
        }

        $ip = app()->runningInConsole() ? '127.0.0.1' : (request()?->ip() ?? '127.0.0.1');
        $result = self::ensurePermanentMailbox($user, $ip);

        return $result['mailbox'];
    }

    /**
     * Ensure permanent mailbox {username}@domain exists for an SSO user.
     *
     * @return array{mailbox: ?Mailbox, created: bool, conflict: bool}
     */
    public static function ensurePermanentMailbox(User $user, ?string $ip = null): array
    {
        $username = Str::lower(trim((string) ($user->username ?? '')));
        if ($username === '' || ! preg_match('/^[a-z0-9]([a-z0-9._-]{1,28}[a-z0-9])?$/', $username)) {
            return ['mailbox' => null, 'created' => false, 'conflict' => false];
        }

        $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');
        $address = $username.'@'.$domain;

        $existing = Mailbox::where('local_part', $username)->first();
        if ($existing) {
            if ($existing->user_id !== null && (int) $existing->user_id !== (int) $user->id) {
                Log::warning('Permanent mailbox conflict for SSO user', [
                    'username' => $username,
                    'user_id' => $user->id,
                    'owner_user_id' => $existing->user_id,
                ]);

                return ['mailbox' => null, 'created' => false, 'conflict' => true];
            }

            $existing->update([
                'user_id' => $user->id,
                'is_permanent' => true,
                'lifespan' => 'forever',
                'expires_at' => null,
            ]);

            return ['mailbox' => $existing->fresh(), 'created' => false, 'conflict' => false];
        }

        $mailbox = Mailbox::create([
            'user_id' => $user->id,
            'local_part' => $username,
            'address' => $address,
            'token' => Str::random(48),
            'lifespan' => 'forever',
            'is_permanent' => true,
            'visibility' => 'private',
            'aliases' => [],
            'burn_after_read' => false,
            'extended_count' => 0,
            'lookup_count' => 0,
            'expires_at' => null,
            'ip_created' => $ip,
            'last_accessed_at' => now(),
        ]);

        return ['mailbox' => $mailbox, 'created' => true, 'conflict' => false];
    }

    public static function purgeExpired(): int
    {
        $expiredIds = Mailbox::where('is_permanent', false)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('id');

        foreach ($expiredIds as $id) {
            self::cleanupAttachmentsForMailbox((int) $id);
        }

        if ($expiredIds->isEmpty()) {
            return 0;
        }

        return Mailbox::whereIn('id', $expiredIds)->delete();
    }

    public static function purgeOldestForever(int $limit = 10): int
    {
        $ids = Mailbox::where('is_permanent', false)
            ->whereNull('expires_at')
            ->orderByRaw('COALESCE(last_accessed_at, created_at) ASC')
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            self::cleanupAttachmentsForMailbox((int) $id);
        }

        if ($ids->isEmpty()) {
            return 0;
        }

        return Mailbox::whereIn('id', $ids)->delete();
    }
}
