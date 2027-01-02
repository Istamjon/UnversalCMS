<?php

namespace App\Http\Middleware;

use App\Cms\Content\Search;
use App\Cms\Content\Urls;
use App\Cms\PageCache;
use App\Cms\Settings;
use App\Enums\EntryType;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PageCacheMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || Settings::get('cache.pages', true) === false) {
            return $next($request);
        }

        // Qidiruv natijasi keshlanmaydi: har so'z kesh jadvalini to'ldirib yuborardi
        if (Urls::splitLocale($request->path())[1] === Search::SLUG) {
            return $next($request);
        }

        // Kalitga faqat ma'noli parametrlar kiradi: utm belgilari yoki ?page=abc keshni ko'paytirmaydi.
        $query = [];
        if (in_array(Urls::splitLocale($request->path())[1], array_filter(array_map(fn (EntryType $t) => $t->prefix(), EntryType::active())), true)) {
            $page = (int) filter_var($request->query('page'), FILTER_VALIDATE_INT);
            $category = $request->query('category');
            $query = array_filter(['page' => $page > 1 ? $page : null, 'category' => is_string($category) ? $category : null]);
        }
        $key = PageCache::key($request->getSchemeAndHttpHost().$request->getPathInfo().'?'.http_build_query($query));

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
