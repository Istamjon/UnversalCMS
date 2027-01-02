<?php

namespace App\Http\Middleware;

use App\Cms\PageCache;
use App\Cms\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PageCacheMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || Settings::get('cache.pages', true) === false) {
            return $next($request);
        }

        // Kalitga faqat ma'noli parametrlar kiradi: utm belgilari keshni ko'paytirmaydi.
        $query = Arr::only($request->query(), ['page', 'category']);
        $key = PageCache::key($request->getSchemeAndHttpHost().$request->getPathInfo().'?'.http_build_query(array_filter($query, 'is_string')));

        if ($hit = Cache::get($key)) {
            return response($hit['body'], 200, ['Content-Type' => $hit['type'], 'X-Cache' => 'HIT']);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && is_string($response->getContent())) {
            Cache::put($key, ['body' => $response->getContent(), 'type' => $response->headers->get('Content-Type')], PageCache::ttl());
            $response->headers->set('X-Cache', 'MISS');
        }

        return $response;
    }
}
