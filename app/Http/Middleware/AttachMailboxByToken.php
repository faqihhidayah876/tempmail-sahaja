<?php

namespace App\Http\Middleware;

use App\Models\Mailbox;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttachMailboxByToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Mailbox-Token', '');

        if ($token === '') {
            return response()->json(['error' => 'missing_token'], 401);
        }

        $mailbox = Mailbox::where('token', $token)->first();

        if (! $mailbox) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        if ($mailbox->isExpired()) {
            return response()->json(['error' => 'expired'], 410);
        }

        if ($mailbox->last_accessed_at === null || $mailbox->last_accessed_at->lt(now()->subMinute())) {
            $mailbox->update(['last_accessed_at' => now()]);
        }

        $request->attributes->set('mailbox', $mailbox);

        return $next($request);
    }
}

