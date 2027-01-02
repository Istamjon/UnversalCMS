<?php

namespace App\Http\Middleware;

use App\Cms\Forms\TelegramDelivery;
use App\Cms\Install\Installation;
use App\Cms\PageCache;
use App\Cms\System\BackupSchedule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $installer = $request->is('install', 'install/*');
        if (! Installation::done()) {
            return $installer ? $next($request) : redirect('/install');
        }
        abort_if($installer && ! $request->is('install/done'), 404);
        rescue(fn () => PageCache::tick());
        rescue(fn () => TelegramDelivery::tick());
        rescue(fn () => BackupSchedule::tick());

        return $next($request);
    }
}
