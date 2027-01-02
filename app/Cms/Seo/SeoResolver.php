<?php

namespace App\Cms\Seo;

use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use App\Models\Media;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** SEO ma'lumoti bitta joyda hisoblanadi: Blade tema ham, API ham shundan oladi. */
class SeoResolver
{
    /** @return array<string, mixed> */
    public function entry(EntryTranslation $t): array
    {
        $entry = $t->entry;
        $seo = $t->seo ?? [];
        $url = Urls::absolute(Urls::path($t));
        $isHome = $entry->id === Urls::homeId();
        $title = $seo['title'] ?? $this->template($entry->type->value, $t->title, $t->locale, $isHome);
        $description = $seo['description'] ?? $this->describe($t);
        $image = Media::find($seo['og_media_id'] ?? null) ?? $entry->media ?? Media::find(Settings::get('seo.default_media_id'));
        $alternates = $this->alternates($entry->translations()->live()->with('entry')->get());

        return $this->build([
            'title' => $title,
            'description' => $description,
            'robots' => $seo['robots'] ?? 'index, follow',
            'canonical' => $seo['canonical'] ?? $url,
            'og_title' => $seo['og_title'] ?? $title,
            'og_description' => $seo['og_description'] ?? $description,
            'og_type' => $entry->type === EntryType::Post ? 'article' : 'website',
            'twitter_card' => $seo['twitter_card'] ?? ($image ? 'summary_large_image' : 'summary'),
            'image' => $image ? url($image->url()) : null,
            'url' => $url,
            'locale' => $t->locale,
            'alternates' => $alternates,
            'schema' => array_values(array_filter([
                $isHome ? $this->organization($t->locale) : null,
                $isHome ? null : $this->breadcrumb($t),
                $entry->type === EntryType::Post ? $this->article($t, $url, $image, $description) : null,
                $entry->type === EntryType::Vacancy ? $this->job($t, $description) : null,
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    public function archive(EntryType $type, string $locale, string $title, int $page = 1): array
    {
        $alternates = [];
        foreach (Languages::codes() as $code) {
            if ($code === $locale || EntryTranslation::live()->where(['type' => $type->value, 'locale' => $code])->exists()) {
                $alternates[Languages::hreflang($code)] = Urls::absolute(Urls::archive($type, $code));
            }
        }
        $url = Urls::absolute(Urls::archive($type, $locale)).($page > 1 ? "?page={$page}" : '');
        $title = $this->template('archive', $title, $locale);

        return $this->build([
            'title' => $title, 'description' => '', 'robots' => 'index, follow', 'canonical' => $url,
            'og_title' => $title, 'og_description' => '', 'og_type' => 'website', 'twitter_card' => 'summary',
            'image' => null, 'url' => $url, 'locale' => $locale,
            'alternates' => $page > 1 ? [] : $this->withDefault($alternates), 'schema' => [],
        ]);
    }

    /** @return array<string, mixed> */
    public function plain(string $title, string $locale): array
    {
        $title = $this->template('archive', $title, $locale);

        return $this->build(['title' => $title, 'description' => '', 'robots' => 'noindex, follow', 'canonical' => null, 'og_title' => $title, 'og_description' => '', 'og_type' => 'website', 'twitter_card' => 'summary', 'image' => null, 'url' => null, 'locale' => $locale, 'alternates' => [], 'schema' => []]);
    }

    private function build(array $seo): array
    {
        if (Settings::get('seo.discourage')) {
            $seo['robots'] = 'noindex, nofollow';
        }
        $seo['site_name'] = Settings::text('site.title', $seo['locale'], 'CMS');
        $seo['og_locale'] = str_replace('-', '_', Languages::hreflang($seo['locale']));

        return $seo;
    }

    public function template(string $type, string $title, string $locale, bool $isHome = false): string
    {
        $site = Settings::text('site.title', $locale, 'CMS');
        $tagline = Settings::text('site.description', $locale);
        if ($isHome || $title === $site) {
            return $tagline !== '' ? "{$site} | {$tagline}" : $site;
        }
        $template = Settings::text("seo.template.{$type}", $locale) ?: '{title} | {site}';

        return trim(strtr($template, ['{title}' => $title, '{site}' => $site, '{tagline}' => $tagline]));
    }

    private function describe(EntryTranslation $t): string
    {
        $text = (string) $t->excerpt;
        if ($text === '') {
            foreach ($t->blocks ?? [] as $block) {
                if (! empty($block['data']['html'])) {
                    $text = $block['data']['html'];
                    break;
                }
            }
        }
        $text = html_entity_decode(strip_tags(str_replace('>', '> ', $text)), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $text)), 157, '...');
    }

    /** Faqat nashrdagi tarjimalar kiradi, shuning uchun havolalar doim ikki tomonlama. */
    public function alternates($translations): array
    {
        $codes = Languages::codes();
        $out = [];
        foreach ($translations as $t) {
            if (in_array($t->locale, $codes, true) && ! str_contains((string) ($t->seo['robots'] ?? ''), 'noindex')) {
                $out[Languages::hreflang($t->locale)] = Urls::absolute(Urls::path($t));
            }
        }

        return $this->withDefault($out);
    }

    private function withDefault(array $alternates): array
    {
        if (count($alternates) < 2) {
            return [];
        }
        $default = Languages::hreflang(Languages::default());
        if (isset($alternates[$default])) {
            $alternates['x-default'] = $alternates[$default];
        }

        return $alternates;
    }

    private function organization(string $locale): array
    {
        $logo = Media::find(Settings::get('site.logo_id'));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => Settings::get('org.legal_name') ?: Settings::text('site.title', $locale),
            'url' => Urls::absolute('/'),
            'logo' => $logo ? url($logo->url()) : null,
            'email' => Settings::get('org.email'),
            'telephone' => Settings::get('org.phone'),
            'address' => ($address = Settings::text('org.address', $locale)) !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => $address] : null,
            'sameAs' => array_values(array_filter(array_column((array) Settings::get('org.socials', []), 'url'))) ?: null,
        ]);
    }

    private function breadcrumb(EntryTranslation $t): array
    {
        $items = [];
        foreach ($this->crumbs($t) as $i => $crumb) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb['title'], 'item' => Urls::absolute($crumb['path'])];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** @return list<array{title:string,path:string}> */
    public function crumbs(EntryTranslation $t): array
    {
        $entry = $t->entry;
        $crumbs = [['title' => $t->title, 'path' => Urls::path($t)]];
        if ($entry->type->hasArchive()) {
            array_unshift($crumbs, ['title' => __("site.types.{$entry->type->value}", [], $t->locale), 'path' => Urls::archive($entry->type, $t->locale)]);
        } else {
            $seen = [$entry->id];
            for ($parent = $entry->parent; $parent && ! in_array($parent->id, $seen, true); $parent = $parent->parent) {
                $seen[] = $parent->id;
                $pt = $parent->translation($t->locale);
                if ($pt?->isLive()) {
                    array_unshift($crumbs, ['title' => $pt->title, 'path' => Urls::path($pt)]);
                }
            }
        }
        array_unshift($crumbs, ['title' => __('site.home', [], $t->locale), 'path' => Urls::home($t->locale)]);

        return $crumbs;
    }

    private function article(EntryTranslation $t, string $url, ?Media $image, string $description): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => Str::limit($t->title, 107),
            'description' => $description,
            'image' => $image ? [url($image->url())] : null,
            'datePublished' => $t->published_at?->toIso8601String(),
            'dateModified' => ($t->updated_at ?? $t->published_at)?->toIso8601String(),
            'author' => $t->entry->author ? ['@type' => 'Person', 'name' => $t->entry->author->name] : null,
            'publisher' => ['@type' => 'Organization', 'name' => Settings::text('site.title', $t->locale)],
            'mainEntityOfPage' => $url,
            'inLanguage' => Languages::hreflang($t->locale),
        ]);
    }

    private function job(EntryTranslation $t, string $description): array
    {
        $meta = $t->entry->meta ?? [];
        $html = collect($t->blocks ?? [])->pluck('data.html')->filter()->implode('');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $t->title,
            'description' => $html !== '' ? $html : e($description),
            'datePosted' => $t->published_at?->toDateString(),
            'validThrough' => ! empty($meta['valid_through']) ? Carbon::parse($meta['valid_through'], config('cms.timezone'))->endOfDay()->toIso8601String() : null,
            'employmentType' => $meta['employment_type'] ?? null,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => Settings::get('org.legal_name') ?: Settings::text('site.title', $t->locale), 'sameAs' => Urls::absolute('/')],
            'jobLocationType' => ! empty($meta['remote']) ? 'TELECOMMUTE' : null,
            'applicantLocationRequirements' => ! empty($meta['remote']) ? ['@type' => 'Country', 'name' => $meta['country'] ?? 'UZ'] : null,
            'jobLocation' => ! empty($meta['city']) ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $meta['city'], 'addressCountry' => $meta['country'] ?? 'UZ']] : null,
            'baseSalary' => ! empty($meta['salary_from']) ? ['@type' => 'MonetaryAmount', 'currency' => $meta['salary_currency'] ?? 'UZS', 'value' => array_filter(['@type' => 'QuantitativeValue', 'minValue' => (float) $meta['salary_from'], 'maxValue' => ! empty($meta['salary_to']) ? (float) $meta['salary_to'] : null, 'unitText' => 'MONTH'])] : null,
        ]);
    }
}
