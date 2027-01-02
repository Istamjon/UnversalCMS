<?php

namespace Tests\Feature;

use App\Cms\Content\Search;
use App\Cms\Settings;
use App\Models\ApiKey;
use App\Models\EntryTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SearchTest extends TestCase
{
    private function text(string $html): array
    {
        return ['blocks' => [['type' => 'text', 'data' => ['html' => "<p>{$html}</p>"]]]];
    }

    public function test_finds_words_regardless_of_suffix_apostrophe_and_case(): void
    {
        $u = $this->user();
        $this->write($u, ['title' => 'Biz haqimizda', 'slug' => 'biz', ...$this->text('Kompaniyamiz O‘zbekistonda <b>binolarni</b> quradi & sotadi.')]);
        $this->write($u, ['title' => 'Yangi binolar', 'slug' => 'yangi-binolar', 'published_at' => now()->subYear(), ...$this->text('Ro\'yxat.')], type: 'post');
        $this->write($u, ['title' => 'О компании', 'slug' => 'o-kompanii', ...$this->text('Строим бинолар')], locale: 'ru');
        $this->write($u, ['title' => 'Qoralama binolar', 'status' => 'draft']);
        $this->write($u, ['title' => 'Yashirin binolar', 'slug' => 'yashirin', 'seo' => ['robots' => 'noindex, follow']]);

        // Sarlavhadagi birinchi chiqadi
        $this->get('/search?q=BINONI')->assertOk()->assertSeeInOrder(['Topildi: 2', '/blog/yangi-binolar', '/biz'], false)->assertSee('<mark>binolarni</mark>', false)
            ->assertDontSee('Qoralama')->assertDontSee('Yashirin')->assertDontSee('/ru/o-kompanii')->assertSee('noindex', false);
        $this->get('/search?q='.rawurlencode("o'zbekiston quradi"))->assertSee('Topildi: 1')->assertSee('<mark>O‘zbekistonda</mark>', false);
        $this->get('/ru/search?q=компании')->assertOk()->assertSee('/ru/o-kompanii')->assertSee('Найдено: 1');
        $this->get('/search?q=yoq-narsa')->assertOk()->assertSee('hech narsa topilmadi');
        $this->get('/search?q=a')->assertSee('Kamida ikki harf');
        $this->get('/search?q=%25_')->assertOk()->assertSee('Kamida ikki harf');
        $this->get('/search?q='.rawurlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->get('/search?q[]=x')->assertOk();
    }

    public function test_results_are_not_cached_and_are_limited(): void
    {
        $this->write($this->user(), ['title' => 'Birinchi sahifa']);
        $this->get('/search?q=birinchi')->assertSee('Topildi: 1')->assertHeaderMissing('X-Cache');
        $this->get('/search?q=ikkinchi')->assertDontSee('Topildi');
        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit('site-search:127.0.0.1');
        }
        $this->get('/search?q=birinchi')->assertStatus(429)->assertSee('Juda ko')->assertDontSee('Topildi');
    }

    public function test_switch_and_existing_page_win_over_search(): void
    {
        $u = $this->user();
        $this->get('/search')->assertOk();
        $this->get('/yoq')->assertSee('action="/search"', false);
        $page = $this->write($u, ['title' => 'Izlash sahifasi', 'slug' => 'izlash']);
        DB::table('entry_translations')->where('id', $page->id)->update(['slug' => 'search']);
        $this->get('/search')->assertOk()->assertSee('<h1>Izlash sahifasi</h1>', false)->assertDontSee('class="find"', false);
        $this->assertNull(Search::url('uz'));
        $this->assertSame('/ru/search', Search::url('ru'));

        $page->entry->forceDelete();
        Settings::put(['search.enabled' => false]);
        $this->get('/search')->assertNotFound()->assertDontSee('role="search"', false);
    }

    public function test_old_entries_are_indexed_by_the_migration_and_api_searches(): void
    {
        $t = $this->write($this->user(), ['title' => 'Eski matn', ...$this->text('Qurilish <i>ashyolari</i>')]);
        $migration = require database_path('migrations/2027_01_02_000004_add_search_to_entry_translations.php');
        $migration->down();
        $migration->up();
        $this->assertSame('eski matn qurilish ashyolari', EntryTranslation::find($t->id)->search_text);

        $this->getJson('/api/v1/search?q=ashyo', ['X-Api-Key' => ApiKey::issue('t')[1]])->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.snippet', 'Qurilish <mark>ashyolari</mark>')->assertJsonMissingPath('data.0.search_text');
    }
}
