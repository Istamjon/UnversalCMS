<?php

namespace App\Http\Controllers;

use App\Cms\Panel\Preferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Panel tilini almashtiradi. Sayt tiliga ta'sir qilmaydi. */
class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->validate(['locale' => ['required', 'string', Rule::in(array_keys(Preferences::LOCALES))]])['locale'];
        Preferences::put($request->user(), ['locale' => $locale]);

        return back(fallback: '/admin')->withCookie(cookie()->forever(Preferences::COOKIE, $locale));
    }
}
