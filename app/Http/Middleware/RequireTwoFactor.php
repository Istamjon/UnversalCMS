<?php

namespace App\Http\Middleware;

use App\Cms\Settings;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Illuminate\Http\Request;

/** Sozlamada majburiy qilingan bo'lsa, kodi yo'q xodim avval uni yoqadi. */
class RequireTwoFactor extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        return Settings::get('security.two_factor') ? parent::handle($request, $next) : $next($request);
    }
}
