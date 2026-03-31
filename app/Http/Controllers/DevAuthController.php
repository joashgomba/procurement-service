<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DevAuthController
{
    public function login(Request $request): RedirectResponse
    {
        $b64 = (string) env('PROCUREMENT_DEV_AUTH_PAYLOAD', '');
        if ($b64 === '') {
            abort(500, 'PROCUREMENT_DEV_AUTH_PAYLOAD is not configured.');
        }

        $json = base64_decode($b64, true);
        if ($json === false) {
            abort(500, 'PROCUREMENT_DEV_AUTH_PAYLOAD must be base64(JSON).');
        }

        $payload = json_decode($json, true);
        if (!is_array($payload)) {
            abort(500, 'PROCUREMENT_DEV_AUTH_PAYLOAD decoded JSON is invalid.');
        }

        // Store JSON directly; Laravel EncryptCookies will encrypt it on response.
        $cookie = cookie(
            name: 'auth_payload_json',
            value: json_encode($payload, JSON_UNESCAPED_SLASHES),
            minutes: 60 * 8,
            path: '/',
            domain: null,
            secure: false,
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        return redirect('/')->withCookie($cookie);
    }
}