<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = (string) ($request->bearerToken() ?: $request->header('X-Api-Key'));
        $guard = 'api-fail:'.$request->ip();
        if (RateLimiter::tooManyAttempts($guard, 30)) {
            return response()->json(['message' => 'Too many attempts'], 429);
        }
        $key = $plain === '' ? null : ApiKey::where('hash', hash('sha256', $plain))->first();
        if (! $key) {
            RateLimiter::hit($guard, 60);

            return response()->json(['message' => 'Invalid API key'], 401);
        }

        $bucket = 'api:'.$key->id;
        if (RateLimiter::tooManyAttempts($bucket, $key->rate_limit)) {
            return response()->json(['message' => 'Rate limit exceeded'], 429, ['Retry-After' => RateLimiter::availableIn($bucket)]);
        }
        RateLimiter::hit($bucket, 60);
        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinutes(5))) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
