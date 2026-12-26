<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MailboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SahajaIdAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('sahaja_id_oauth_state', $state);

        $redirectUri = (string) (config('sahaja_id.redirect_uri') ?: url('/auth/sahaja-id/callback'));

        $query = http_build_query([
            'client_id' => config('sahaja_id.client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => config('sahaja_id.scopes', 'openid profile email'),
            'state' => $state,
        ]);

        return redirect()->away(config('sahaja_id.authorize_url').'?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('sahaja_id_oauth_state', '');
        $receivedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || $receivedState === '' || ! hash_equals($expectedState, $receivedState) || $code === '') {
            return redirect('/app?login=failed');
        }

        $redirectUri = (string) (config('sahaja_id.redirect_uri') ?: url('/auth/sahaja-id/callback'));

        try {
            $tokenResp = Http::asForm()
                ->acceptJson()
                ->timeout(15)
                ->post((string) config('sahaja_id.token_url'), [
                    'grant_type' => 'authorization_code',
                    'client_id' => config('sahaja_id.client_id'),
                    'client_secret' => config('sahaja_id.client_secret'),
                    'redirect_uri' => $redirectUri,
                    'code' => $code,
                ]);

            if (! $tokenResp->successful()) {
                return redirect('/app?login=failed');
            }

            $tokenData = $tokenResp->json();
            $accessToken = (string) ($tokenData['access_token'] ?? '');
            $refreshToken = isset($tokenData['refresh_token']) ? (string) $tokenData['refresh_token'] : null;
            $expiresIn = is_numeric($tokenData['expires_in'] ?? null) ? (int) $tokenData['expires_in'] : 3600;

            if ($accessToken === '') {
                return redirect('/app?login=failed');
            }

            $userResp = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$accessToken,
                    'Accept' => 'application/json',
                ])
                ->get((string) config('sahaja_id.userinfo_url'));

            if (! $userResp->successful()) {
                return redirect('/app?login=failed');
            }

            $data = $userResp->json();
            $providerUserId = (string) ($data['id'] ?? $data['sub'] ?? '');
            if ($providerUserId === '') {
                return redirect('/app?login=failed');
            }

            $username = trim((string) ($data['username'] ?? ''));
            $domain = (string) config('tempmail.domain', 'sahaja-ai.my.id');
            $sahajaEmail = trim((string) ($data['sahaja_email'] ?? ''));
            if ($sahajaEmail === '' && $username !== '') {
                $sahajaEmail = Str::lower($username).'@'.$domain;
            }

            $email = trim((string) ($sahajaEmail ?: ($data['email'] ?? '')));
            if ($email === '') {
                $email = 'sso_'.$providerUserId.'@'.$domain;
            }

            $existing = User::where('provider', 'sahaja_id')
                ->where('provider_user_id', $providerUserId)
                ->first();

            $attributes = [
                'name' => trim((string) ($data['name'] ?? $username ?: 'Pengguna SAHAJA')),
                'username' => $username !== '' ? $username : null,
                'sahaja_email' => $sahajaEmail !== '' ? $sahajaEmail : null,
                'email' => $email,
                'avatar' => ! empty($data['avatar']) ? mb_substr((string) $data['avatar'], 0, 500) : null,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
                'last_login_at' => now(),
                'is_admin' => false,
            ];

            if ($existing) {
                // Keep existing is_admin flag if explicitly promoted in DB, otherwise false
                $attributes['is_admin'] = (bool) $existing->is_admin;
                $existing->update($attributes);
                $user = $existing;
            } else {
                // Avoid unique email collision if an existing non-SSO record shares the email
                if (User::where('email', $email)->exists()) {
                    $attributes['email'] = 'sso_'.$providerUserId.'_'.Str::lower(Str::random(4)).'@'.$domain;
                }
                $attributes['provider'] = 'sahaja_id';
                $attributes['provider_user_id'] = $providerUserId;
                $attributes['password'] = Hash::make(Str::random(64));
                $attributes['is_admin'] = false;

                $user = User::create($attributes);
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            // Auto-provision permanent mailbox {username}@sahaja-ai.my.id
            MailboxService::ensurePermanentMailbox($user, $request->ip());

            return redirect('/app?login=success');
        } catch (Throwable) {
            return redirect('/app?login=failed');
        }
    }

    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $token = $user?->access_token;

        if ($token && config('sahaja_id.revoke_url')) {
            try {
                Http::asForm()->timeout(4)->post((string) config('sahaja_id.revoke_url'), [
                    'token' => $token,
                    'client_id' => config('sahaja_id.client_id'),
                    'client_secret' => config('sahaja_id.client_secret'),
                ]);
            } catch (Throwable) {
                // non-blocking revoke
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect('/app');
    }
}

