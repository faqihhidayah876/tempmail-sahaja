<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('tempmail.internal.secret', '');
        $provided = (string) $request->header('X-Internal-Secret', '');

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'ok' => false,
                'error' => 'invalid_internal_secret',
                'message' => 'Internal secret tidak valid.',
            ], 403);
        }

        return $next($request);
    }
}

