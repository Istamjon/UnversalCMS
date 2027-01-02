<?php

namespace App\Cms\Seo;

use App\Cms\Content\ContentText;
use App\Cms\Content\Fields;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use App\Models\Media;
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
            'keywords' => implode(', ', (array) ($seo['keywords'] ?? [])),
            'robots' => $seo['robots'] ?? 'index, follow',
            'canonical' => $seo['canonical'] ?? $url,
            'og_title' => $seo['og_title'] ?? $title,
            'og_description' => $seo['og_description'] ?? $description,
            'og_type' => in_array($entry->type, [EntryType::Post, EntryType::CaseStudy], true) ? 'article' : 'website',
            'twitter_card' => $seo['twitter_card'] ?? ($image ? 'summary_large_image' : 'summary'),
            'image' => $image ? url($image->url()) : null,
            'url' => $url,
            'locale' => $t->locale,
            'alternates' => $alternates,
            'schema' => array_values(array_filter([
                $isHome ? $this->organization($t->locale) : null,
                $isHome ? null : $this->breadcrumb($t),
                in_array($entry->type, [EntryType::Post, EntryType::CaseStudy], true) ? $this->article($t, $url, $image, $description) : null,
                $entry->type === EntryType::Job ? $this->job($t) : null,
                $this->faq($t),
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

    /** Sahifadagi hamma savol-javob bloki bitta FAQPage bo'ladi. */
    private function faq(EntryTranslation $t): ?array
    {
        $items = [];
        foreach ($t->blocks ?? [] as $block) {
            foreach (($block['type'] ?? '') === 'faq' ? ($block['data']['items'] ?? []) : [] as $item) {
                $question = trim((string) ($item['question'] ?? ''));
                $answer = trim((string) ($item['html'] ?? ''));
                if ($question !== '' && trim(strip_tags($answer)) !== '') {
                    $items[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
                }
            }
        }

        return $items ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items] : null;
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

    /** Google vakansiya belgisi. Joyi yozilmagan yoki muddati o'tgan vakansiya uchun berilmaydi: Google uni xato deb ko'rsatadi. */
    private function job(EntryTranslation $t): ?array
    {
        $get = fn (string $key) => Fields::value($t, $key);
        $country = $get('country');
        if (Fields::expired($t) || ! $country || ! ($get('location') || $get('remote'))) {
            return null;
        }
        $min = $get('salary_min');
        $max = $get('salary_max');
        $logo = Media::find(Settings::get('site.logo_id'));
        $html = ContentText::of($t->blocks ?? [])->html();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $t->title,
            'description' => $html !== '' ? $html : e($t->excerpt ?: $t->title),
            'identifier' => ['@type' => 'PropertyValue', 'name' => Settings::text('site.title', $t->locale, 'CMS'), 'value' => (string) $t->entry_id],
            'datePosted' => $t->published_at?->toDateString(),
            'validThrough' => $get('deadline') ? $get('deadline').'T23:59:59'.now()->inSiteTime()->format('P') : null,
            'employmentType' => $get('employment') ? strtoupper($get('employment')) : null,
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => Settings::get('org.legal_name') ?: Settings::text('site.title', $t->locale, 'CMS'), 'sameAs' => Urls::absolute('/'), 'logo' => $logo ? url($logo->url()) : null]),
            'jobLocation' => $get('location') ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $get('location'), 'addressCountry' => $country]] : null,
            'jobLocationType' => $get('remote') ? 'TELECOMMUTE' : null,
            'applicantLocationRequirements' => $get('remote') ? ['@type' => 'Country', 'name' => $country] : null,
            'baseSalary' => $min || $max ? ['@type' => 'MonetaryAmount', 'currency' => $get('currency') ?? 'UZS',
                'value' => array_filter(['@type' => 'QuantitativeValue', 'minValue' => $min, 'maxValue' => $max, 'unitText' => 'MONTH'])] : null,
        ]);
    }

    private function article(EntryTranslation $t, string $url, ?Media $image, string $description): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => Str::limit($t->title, 107),
            'description' => $description,
            'keywords' => implode(', ', (array) ($t->seo['keywords'] ?? [])) ?: null,
            'image' => $image ? [url($image->url())] : null,
            'datePublished' => $t->published_at?->toIso8601String(),
            'dateModified' => ($t->updated_at ?? $t->published_at)?->toIso8601String(),
            'author' => $t->entry->author ? ['@type' => 'Person', 'name' => $t->entry->author->name] : null,
            'publisher' => ['@type' => 'Organization', 'name' => Settings::text('site.title', $t->locale)],
            'mainEntityOfPage' => $url,
            'inLanguage' => Languages::hreflang($t->locale),
        ]);
    }
}
