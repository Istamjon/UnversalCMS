{{-- Laravel'ning hamma xato sahifasi shu andozadan chiqadi. Baza yoki sessiya ishlamasa ham ochilishi kerak: ularga tegilmaydi. --}}
@php
    $code = trim($__env->yieldContent('code')) ?: '500';
    $panel = request()->is('admin', 'admin/*');
    [$title, $text] = match ($code) {
        '401', '403' => [__('Ruxsat yo\'q'), __('Bu sahifa sizning rolingizga ochilmagan.')],
        '404' => [__('Sahifa topilmadi'), __('Manzilni tekshiring.')],
        '419' => [__('Sahifa eskirdi'), __('Sahifani yangilab, qayta urinib ko\'ring.')],
        '429' => [__('So\'rovlar juda ko\'p'), __('Bir daqiqadan keyin qayta urinib ko\'ring.')],
        '503' => [__('Sayt yangilanmoqda'), __('Birozdan keyin qayta kiring.')],
        default => [__('Serverda xato'), __('Birozdan keyin qayta urinib ko\'ring. Xato jurnalga yozildi.')],
    };
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>{{ $title }}</title>
<style>
@foreach (['cyrillic' => 'U+0301,U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116', 'latin-ext' => 'U+0100-02BA,U+1E00-1E9F', 'latin' => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+2000-206F,U+20AC,U+2122'] as $set => $range)
@@font-face{font-family:Onest;src:url(/cms/fonts/onest-{{ $set }}-wght-normal.woff2) format("woff2");font-weight:100 900;font-display:swap;unicode-range:{{ $range }}}
@endforeach
:root{--p:#2a6ac6;--on:#fff;--bg:#f9fafe;--t:#16213f;--m:#56648a;color-scheme:light}@media(prefers-color-scheme:dark){:root{--p:#8fbaf4;--on:#081d54;--bg:#0a1228;--t:#eef2fb;--m:#a5b2d0;color-scheme:dark}}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;align-items:center;background:var(--bg);color:var(--t);font:16px/1.55 Onest,system-ui,sans-serif}main{width:100%;max-width:34rem;margin:auto;padding:2.5rem 1.5rem}
small{font-size:1rem;color:var(--m)}h1{margin:.25rem 0 .5rem;font-size:2rem;line-height:1.2;letter-spacing:-.02em}p{margin:0 0 1.75rem;color:var(--m)}a{display:inline-flex;align-items:center;min-height:2.75rem;padding:.5rem 1.25rem;border-radius:.5rem;background:var(--p);color:var(--on);font-weight:600;text-decoration:none}a:focus-visible{outline:3px solid var(--p);outline-offset:3px}
</style></head><body><main><small>{{ $code }}</small><h1>{{ $title }}</h1><p>{{ $text }}</p>
@if ($code !== '503')<a href="{{ $panel ? '/admin' : '/' }}">{{ $panel ? __('Asosiy panel') : __('Bosh sahifa') }}</a>@endif
</main></body></html>
