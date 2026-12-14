<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class GpoCallbackAccess
{
    /** Give the gateway a callback URL bound to this merchant reference. */
    public function url(string $routeName, string $reference): string
    {
        $path = URL::signedRoute($routeName, ['gpo_ref' => $reference], absolute: false);

        return url($path);
    }

    /** Return the signed reference, or null for a legacy IP-authorized callback. */
    public function verify(Request $request, string $context): ?string
    {
        if ($request->query->has('signature') || $request->query->has('gpo_ref')) {
            $reference = $request->query('gpo_ref');
            if (! is_string($reference) || $reference === '' || ! $request->hasValidSignature(false)) {
                Log::warning("{$context}: assinatura do callback inválida", ['ip' => $request->ip()]);
                abort(403);
            }

            return $reference;
        }

        $allowed = array_filter(array_map('trim', explode(',', (string) config('services.gpo.callback_ips', ''))));
        if (in_array($request->ip(), $allowed, true)) {
            return null;
        }

        if (empty($allowed) && app()->environment('local', 'testing')) {
            return null;
        }

        Log::warning("{$context}: callback sem origem autorizada", ['ip' => $request->ip()]);
        abort(empty($allowed) ? 503 : 403);
    }

    public function verifyReference(?string $signedReference, ?string $payloadReference): void
    {
        if ($signedReference !== null && $signedReference !== $payloadReference) {
            abort(403);
        }
    }
}
