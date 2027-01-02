<?php

namespace App\Cms\Seo;

use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use Illuminate\Support\Carbon;

class Sitemap
{
    private const PER_FILE = 1000;

    public function index(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (EntryType::active() as $type) {
            $query = $this->query($type);
            $pages = (int) ceil((clone $query)->count() / self::PER_FILE);
            $last = (clone $query)->max('updated_at');
            for ($i = 1; $i <= $pages; $i++) {
                $loc = e(Urls::absolute("/sitemap-{$type->value}-{$i}.xml"));
                $xml .= "  <sitemap><loc>{$loc}</loc><lastmod>".Carbon::parse($last)->toIso8601String()."</lastmod></sitemap>\n";
            }
        }

        return $xml.'</sitemapindex>';
    }

    public function file(EntryType $type, int $page): ?string
    {
        $rows = $this->query($type)->with('entry')->orderBy('id')->forPage($page, self::PER_FILE)->get();
        if ($rows->isEmpty()) {
            return null;
        }
        $siblings = EntryTranslation::live()->with('entry')->whereIn('entry_id', $rows->pluck('entry_id')->unique())->get()->groupBy('entry_id');
        $resolver = app(SeoResolver::class);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($rows as $t) {
            $url = Urls::absolute(Urls::path($t));
            if (str_contains((string) ($t->seo['robots'] ?? ''), 'noindex') || rtrim($t->seo['canonical'] ?? $url, '/') !== rtrim($url, '/')) {
                continue;
            }
            $xml .= '  <url><loc>'.e($url).'</loc><lastmod>'.$t->updated_at->toIso8601String().'</lastmod>';
            foreach ($resolver->alternates($siblings->get($t->entry_id, collect())) as $lang => $href) {
                $xml .= '<xhtml:link rel="alternate" hreflang="'.e($lang).'" href="'.e($href).'"/>';
            }
            $xml .= "</url>\n";
        }

        return $xml.'</urlset>';
    }

    private function query(EntryType $type)
    {
        return EntryTranslation::live()->where('type', $type->value)->whereIn('locale', Languages::codes());
    }
}
