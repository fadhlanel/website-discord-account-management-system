<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateBot
{
    /**
     * Validate the bearer token against the hashed token stored in settings.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $storedHash = Setting::get('bot_api_token_hash');

        if (! is_string($token) || ! is_string($storedHash) || $storedHash === '' || ! hash_equals($storedHash, hash('sha256', $token))) {
            return response()->json([
                'message' => 'Invalid or missing bot token.',
            ], 401);
        }

        return $next($request);
    }
}
