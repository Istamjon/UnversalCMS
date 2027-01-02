<?php

namespace App\Http\Middleware;

use App\Cms\Panel\Preferences;
use Closure;
use Illuminate\Http\Request;

class SetPanelLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        app()->setLocale(Preferences::locale($request->user(), $request->cookie(Preferences::COOKIE)));

        return $next($request);
    }
}
