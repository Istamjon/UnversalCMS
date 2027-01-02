<?php

namespace App\Http\Middleware;

use App\Cms\Panel\Preferences;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** O'rnatgich tili: tanlangani, keyin cookie, keyin brauzer tili. Shu cookie bilan panel ham o'sha tilda ochiladi. */
class SetInstallLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        $locales = array_keys(Preferences::LOCALES);
        $locale = collect([$request->input('lang'), $request->cookie(Preferences::COOKIE)])
            ->first(fn ($code) => in_array($code, $locales, true)) ?? $request->getPreferredLanguage($locales);
        app()->setLocale($locale);
        Cookie::queue(Cookie::forever(Preferences::COOKIE, $locale));

        return $next($request);
    }
}
