<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ConsumePayloadController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $b64 = (string) $request->query('payload', '');
        $decoded = base64_decode($b64, true);

        if ($decoded === false) {
            return redirect('/')->with('error', 'Invalid auth payload.');
        }

        $payload = json_decode($decoded, true);

        if (!is_array($payload) || !isset($payload['user_id'], $payload['company_id'])) {
            return redirect('/')->with('error', 'Invalid auth payload.');
        }

        $request->session()->put('auth_payload', $payload);

        return redirect('/')->with('success', 'Authenticated.');
    }
}
