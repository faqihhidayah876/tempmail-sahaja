<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EmailIngestService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookMailController extends Controller
{
    public function store(Request $request): Response
    {
        $expected = (string) config('services.webhook_mail.secret', '');
        $provided = (string) $request->header('X-Webhook-Secret', '');

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            abort(403, 'Invalid secret');
        }

        EmailIngestService::ingest($request->all());

        return response()->noContent();
    }
}

