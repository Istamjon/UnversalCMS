<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SystemController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/install', [InstallController::class, 'index']);
    Route::post('/install/database', [InstallController::class, 'database']);
    Route::post('/install/run', [InstallController::class, 'run']);
    Route::get('/install/done', [InstallController::class, 'done']);

    Route::middleware('auth')->group(function () {
        Route::get('/preview/{translation}', PreviewController::class)->middleware('cms.code:css')->name('preview')->whereNumber('translation');
        Route::get('/preview/draft/{type}/{locale}/{entry?}', [PreviewController::class, 'draft'])->middleware('cms.code:css')->name('preview.draft')->whereNumber('entry');
        Route::get('/preview/form/{form}/{locale}', [PreviewController::class, 'form'])->middleware('cms.code:css')->name('preview.form')->whereNumber('form');
        Route::get('/system/backups/{file}', [SystemController::class, 'backup'])->name('backup.download')->where('file', '[A-Za-z0-9_\-]+\.zip');
        Route::get('/system/submissions/{submission}/{index}', [SystemController::class, 'file'])->name('submission.file')->whereNumber(['submission', 'index']);
    });
});

Route::prefix('api/v1')->middleware(['cms.key', SubstituteBindings::class])->group(function () {
    Route::get('site', [ApiController::class, 'site']);
    Route::get('entries', [ApiController::class, 'entries']);
    Route::get('entries/{type}/{slug}', [ApiController::class, 'entry']);
    Route::get('search', [ApiController::class, 'search']);
    Route::get('resolve', [ApiController::class, 'resolve']);
    Route::get('preview', [ApiController::class, 'preview']);
    Route::get('redirects', [ApiController::class, 'redirects']);
    Route::get('forms', [ApiController::class, 'forms']);
    Route::get('forms/{form:key}', [ApiController::class, 'form']);
    Route::post('forms/{form:key}', [ApiController::class, 'submitForm']);
});

// Ochiq sayt sessiya ochmaydi: sahifalar to'liq keshlanadi.
Route::post('/forms/contact', FormController::class)->middleware(['throttle:10,1', 'cms.code'])->name('forms.contact');
Route::post('/forms/pulse', [FormController::class, 'pulse'])->middleware('throttle:20,1,form-pulse')->name('forms.pulse');
Route::middleware(SubstituteBindings::class)->group(function () {
    Route::post('/forms/{form:key}/submit', [FormController::class, 'submit'])->middleware(['throttle:10,1,form-submit', 'cms.code'])->name('forms.submit');
    Route::post('/forms/{form:key}/step', [FormController::class, 'step'])->middleware('throttle:60,1,form-step')->name('forms.step');
});
Route::get('/robots.txt', [SiteController::class, 'robots']);
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->middleware('cms.cache');
Route::get('/sitemap-{type}-{page}.xml', [SiteController::class, 'sitemapFile'])->middleware('cms.cache')->whereNumber('page');
Route::get('/{path?}', [SiteController::class, 'show'])->middleware(['cms.cache', 'cms.code'])->where('path', '^(?!admin(/|$)|api(/|$)|livewire).*$')->name('site');
