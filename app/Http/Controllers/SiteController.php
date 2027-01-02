<?php

namespace App\Http\Controllers;

use App\Cms\Content\Blocks;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Media\InlineImages;
use App\Cms\Seo\RedirectService;
use App\Cms\Seo\SeoResolver;
use App\Cms\Seo\Sitemap;
use App\Cms\Settings;
use App\Cms\Theme\LazyLoad;
use App\Cms\Theme\Site;
use App\Enums\EntryType;
use App\Models\CategoryTranslation;
use App\Models\EntryTranslation;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SiteController extends Controller
{
    public function show(Request $request, string $path = '')
    {
        if ($hit = RedirectService::match('/'.$path)) {
            Redirect::whereKey($hit['id'])->increment('hits');

            return redirect($hit['to'], $hit['code']);
        }
        if (Settings::get('site.mode') === 'headless') {
            $target = (string) Settings::get('site.headless_url');

            return $target !== '' && parse_url($target, PHP_URL_HOST) !== $request->getHost()
                ? redirect(Urls::absolute('/'.$path), 302)
                : $this->notFound(Languages::default());
        }

        // /uz/sahifa => /sahifa, /bosh-sahifa => /: dublikat manzil bo'lmasin
        if (($canonical = Urls::canonicalPath($path)) !== null) {
            return redirect($canonical, 301);
        }

        [$locale, $rest] = Urls::splitLocale($path);
        foreach (EntryType::cases() as $type) {
            if ($type->hasArchive() && $rest === $type->prefix()) {
                return $this->archive($request, $type, $locale);
            }
        }

        $translation = Urls::find($path);
        if (! $translation) {
            return $rest === '' ? $this->emptyHome($locale) : $this->notFound($locale);
        }

        return response(self::render($translation));
    }

    public static function render(EntryTranslation $t, bool $preview = false): string
    {
        app()->setLocale($t->locale);
        $t->loadMissing(['entry.media', 'entry.author', 'entry.categories.translations', 'entry.translations']);
        $resolver = app(SeoResolver::class);
        $links = [];
        foreach ($t->entry->translations as $other) {
            if ($other->setRelation('entry', $t->entry)->isLive()) {
                $links[$other->locale] = Urls::path($other);
            }
        }
        $seo = $resolver->entry($t);
        if ($preview) {
            $seo['robots'] = 'noindex, nofollow';
        }
        $isHome = $t->entry->id === Urls::homeId();

        return LazyLoad::page(InlineImages::enhance(view($isHome || $t->type === EntryType::Page ? 'theme::page' : 'theme::'.$t->type->value, [
            'site' => new Site($t->locale, $links),
            'page' => $t,
            'entry' => $t->entry,
            'blocks' => $t->blocks ?? [],
            'media' => Blocks::media($t->blocks ?? []),
            'crumbs' => $isHome ? [] : $resolver->crumbs($t),
            'seo' => $seo,
            'isHome' => $isHome,
            'preview' => $preview,
        ])->render(), $t->locale));
    }

    private function archive(Request $request, EntryType $type, string $locale)
    {
        app()->setLocale($locale);
        $category = null;
        if (is_string($slug = $request->query('category')) && $slug !== '') {
            $category = CategoryTranslation::where(['locale' => $locale, 'slug' => $slug])->first();
            if (! $category) {
                return $this->notFound($locale);
            }
        }
        $items = EntryTranslation::live()->with(['entry.media', 'entry.author', 'entry.categories.translations'])
            ->where(['type' => $type->value, 'locale' => $locale])
            ->when($category, fn ($q) => $q->whereHas('entry.categories', fn ($c) => $c->whereKey($category->category_id)))
            ->latest('published_at')->latest('id')->paginate(9)->withPath(Urls::archive($type, $locale))
            ->appends($category ? ['category' => $category->slug] : []);
        if ($items->currentPage() > 1 && $items->isEmpty()) {
            return $this->notFound($locale);
        }
        $title = ($category ? $category->name.' - ' : '').__("site.types.{$type->value}");
        $links = [];
        foreach (Languages::codes() as $code) {
            $links[$code] = Urls::archive($type, $code);
        }
        $seo = app(SeoResolver::class)->archive($type, $locale, $title, $items->currentPage());
        if ($category) {
            $seo['canonical'] .= (str_contains($seo['canonical'], '?') ? '&' : '?').'category='.$category->slug;
            $seo['alternates'] = [];
        }
        $categories = CategoryTranslation::where('locale', $locale)
            ->whereIn('category_id', fn ($q) => $q->select('category_entry.category_id')->from('category_entry')
                ->join('entry_translations', 'entry_translations.entry_id', '=', 'category_entry.entry_id')
                ->where(['entry_translations.type' => $type->value, 'entry_translations.locale' => $locale, 'entry_translations.status' => 'published'])
                ->where('entry_translations.published_at', '<=', now())
                ->join('entries', 'entries.id', '=', 'category_entry.entry_id')->whereNull('entries.deleted_at'))
            ->orderBy('name')->get();

        return response(LazyLoad::page(view('theme::archive', compact('items', 'type', 'title', 'seo', 'categories', 'category') + ['site' => new Site($locale, $links)])->render()));
    }

    private function emptyHome(string $locale)
    {
        app()->setLocale($locale);
        // Shu tilda bosh sahifa yo'q bo'lsa, asosiy tilnikiga yuboriladi.
        if ($locale !== Languages::default()) {
            return redirect('/', 302);
        }

        return response()->view('theme::welcome', ['site' => new Site($locale), 'seo' => app(SeoResolver::class)->plain(Settings::text('site.title', $locale, 'CMS'), $locale)]);
    }

    private function notFound(string $locale): Response
    {
        app()->setLocale($locale);

        return response()->view('theme::404', ['site' => new Site($locale), 'seo' => app(SeoResolver::class)->plain(__('site.not_found'), $locale)], 404);
    }

    public function robots()
    {
        $body = Settings::get('seo.discourage')
            ? "User-agent: *\nDisallow: /\n"
            : trim((string) Settings::get('seo.robots', "User-agent: *\nDisallow: /admin\nDisallow: /preview"))."\n\nSitemap: ".Urls::absolute('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap(Sitemap $sitemap)
    {
        return response($sitemap->index(), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function sitemapFile(Sitemap $sitemap, string $type, int $page)
    {
        $type = EntryType::tryFrom($type);
        $xml = $type && $page > 0 ? $sitemap->file($type, $page) : null;
        abort_unless($xml, 404);

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
