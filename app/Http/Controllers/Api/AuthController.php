<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MailboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function me(): JsonResponse
    {
        $user = Auth::user();

        if ($user && $user->provider === 'sahaja_id') {
            MailboxService::ensurePermanentMailboxForUser($user);
        }

        return response()->json([
            'authenticated' => $user !== null,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'sahaja_email' => $user->sahaja_email ?: $user->email,
                'avatar' => $user->avatar,
            ] : null,
            'limits' => [
                'guest_lifespans' => MailboxService::GUEST_LIFESPANS,
                'user_lifespans' => MailboxService::VALID_LIFESPANS,
            ],
        ]);
    }
}

