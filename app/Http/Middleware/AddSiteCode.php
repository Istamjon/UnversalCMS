<?php

namespace App\Http\Middleware;

use App\Cms\Theme\SiteCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sayt sahifalariga o'z CSS va HTML kodini qo'shadi. "cms.code:css" faqat CSS. */
class AddSiteCode
{
    public function handle(Request $request, Closure $next, string $only = ''): Response
    {
        $response = $next($request);
        if (! $response->isRedirection() && is_string($html = $response->getContent()) && ($new = SiteCode::apply($html, $only !== 'css')) !== $html) {
            $response->setContent($new);
        }

        return $response;
    }
}
