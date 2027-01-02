<?php

namespace Tests\Feature;

use App\Cms\Content\EntryService;
use App\Cms\Languages;
use App\Cms\PageCache;
use App\Cms\Seo\RedirectService;
use App\Cms\Settings;
use App\Cms\System\BackupService;
use App\Cms\Theme\ThemeInstaller;
use App\Cms\Webhook;
use App\Filament\Resources\Languages\Pages\ManageLanguages;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Entry;
use App\Models\FormSubmission;
use App\Models\Redirect;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\FileStore;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/** Tekshiruvda topilgan xatolar: har biri qaytalanmasligi uchun. */
class RegressionTest extends TestCase
{
    private function api(string $url)
    {
        return $this->getJson('/api/v1/'.$url, ['X-Api-Key' => ApiKey::issue('t')[1]]);
    }

    public function test_translating_a_parent_later_keeps_old_child_links(): void
    {
        $u = $this->user();
        $parent = $this->write($u, ['slug' => 'xizmatlar']);
        $child = $this->write($u, ['slug' => 'dizayn'], shared: ['parent_id' => $parent->entry_id]);
        $this->write($u, ['slug' => 'dizain'], $child->entry, 'ru', shared: ['parent_id' => $parent->entry_id]);
        $this->get('/ru/dizain')->assertOk();
        $this->write($u, ['slug' => 'uslugi'], $parent->entry, 'ru');
        $this->get('/ru/uslugi/dizain')->assertOk();
        $this->get('/ru/dizain')->assertRedirect('/ru/uslugi/dizain');
    }

    public function test_deleting_a_parent_forever_redirects_its_children(): void
    {
        $u = $this->user();
        $parent = $this->write($u, ['slug' => 'xizmatlar']);
        $this->write($u, ['slug' => 'dizayn'], shared: ['parent_id' => $parent->entry_id]);
        $parent->entry->delete();
        $this->get('/xizmatlar/dizayn')->assertOk();
        $this->actingAs($u);
        Livewire::test(ListPages::class)->filterTable('trashed', false)->callAction(TestAction::make('forceDelete')->table($parent->entry));
        $this->assertNull(Entry::withTrashed()->find($parent->entry_id));
        $this->get('/dizayn')->assertOk();
        $this->get('/xizmatlar/dizayn')->assertRedirect('/dizayn');
        $this->assertTrue(AuditLog::where('action', 'entry.purged')->exists());
    }

    public function test_language_limited_editor_cannot_delete_other_languages(): void
    {
        $t = $this->write($this->user());
        $this->write($this->user(), ['title' => 'Ru'], $t->entry, 'ru');
        $ru = $this->user('editor', ['locales' => ['ru']]);
        $this->assertFalse($ru->can('delete', $t->entry->fresh()));
        $this->assertTrue($this->user('editor', ['locales' => ['ru', 'uz']])->can('delete', $t->entry->fresh()));
        $this->expectException(AuthorizationException::class);
        app(EntryService::class)->delete($ru, $t->entry);
    }

    public function test_old_address_of_the_home_page_leads_home(): void
    {
        $u = $this->user();
        $t = $this->write($u, ['slug' => 'bosh']);
        $this->write($u, ['slug' => 'glavnaya'], $t->entry, 'ru');
        $this->get('/bosh')->assertOk();
        Settings::put(['site.home_id' => $t->entry_id]);
        $this->get('/')->assertOk();
        $this->get('/bosh')->assertRedirect('/');
        $this->get('/ru/glavnaya')->assertRedirect('/ru');
        $this->assertSame('/', $this->api('resolve?path=/bosh')->json('redirect.to'));
    }

    public function test_api_accepts_an_empty_locale_and_prefixed_default_path(): void
    {
        $this->write($this->user(), ['slug' => 'narx']);
        $this->api('site?locale=')->assertOk()->assertJsonPath('data.locale', 'uz');
        $this->api('resolve?path=/uz/narx')->assertOk()->assertJsonPath('redirect.to', '/narx');
    }

    public function test_scheduled_publishing_sends_the_webhook_and_restores_the_cache_time(): void
    {
        Http::fake();
        $u = $this->user();
        $this->write($u, ['slug' => 'bor']);
        $this->write($u, ['slug' => 'ertaga', 'published_at' => now()->addMinutes(3)]);
        Settings::put(['webhook.url' => 'https://front.test/hook']);
        Webhook::send();
        $this->get('/bor')->assertOk();
        $sent = count(Http::recorded());
        $this->travel(30)->minutes();
        $this->get('/bor')->assertOk();
        $this->get('/bor')->assertOk();
        $this->assertCount($sent + 1, Http::recorded());
        $this->assertSame(['/ertaga'], Http::recorded()->last()[0]['paths']);
        $this->assertSame((int) config('cms.page_cache_ttl'), PageCache::ttl());
    }

    public function test_webhook_names_the_deleted_page(): void
    {
        Http::fake();
        $t = $this->write($u = $this->user(), ['slug' => 'narx']);
        Settings::put(['webhook.url' => 'https://front.test/hook']);
        Webhook::send();
        app(EntryService::class)->delete($u, $t->entry);
        Webhook::send();
        $this->assertSame(['/narx'], Http::recorded()->last()[0]['paths']);
    }

    public function test_keys_languages_and_redirects_reach_the_audit_log(): void
    {
        $this->actingAs($this->user());
        ApiKey::issue('Sayt')[0]->delete();
        $r = Redirect::create(['from_path' => '/a', 'to_url' => '/b', 'code' => 301]);
        $r->update(['to_url' => '/c']);
        RedirectService::moved('/x', '/y');
        $this->assertSame(['apikey.created', 'apikey.deleted', 'redirect.created', 'redirect.updated'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_page_cache_does_not_grow_without_limit(): void
    {
        $this->write($this->user(), ['slug' => 'narx']);
        $this->get('/narx')->assertHeader('X-Cache', 'MISS');
        $this->get('/narx?page=2')->assertHeader('X-Cache', 'HIT');
        $this->get('/blog')->assertHeader('X-Cache', 'MISS');
        $this->get('/blog?page=abc')->assertHeader('X-Cache', 'HIT');

        $store = new FileStore(new Filesystem, $dir = $this->tmp.'/kesh');
        $store->put('eski', str_repeat('a', 50), 10);
        $store->put('yangi', 'b', 7200);
        $store->forever('doim', 'c');
        $this->travel(1)->minutes();
        PageCache::sweep($store);
        $this->assertCount(2, (new Filesystem)->allFiles($dir));
        $this->assertSame(['b', 'c'], [$store->get('yangi'), $store->get('doim')]);
    }

    public function test_form_left_open_for_days_is_not_lost_silently(): void
    {
        $send = fn (int $age) => $this->postJson('/forms/contact/submit', ['_t' => Crypt::encryptString((string) (time() - $age)), 'locale' => 'uz', 'name' => 'Ali', 'phone' => '+998901234567', 'message' => 'Salom']);
        $send(4 * 86400)->assertOk();
        $this->assertSame(1, FormSubmission::count());
        $send(60 * 86400)->assertStatus(422)->assertJsonPath('message', __('site.form.expired', [], 'uz'));
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_redirect_to_its_own_prefixed_address_is_a_loop(): void
    {
        $this->actingAs($this->user());
        foreach (['/uz/eski', 'http://cms.test/eski'] as $to) {
            Livewire::test(ManageRedirects::class)->callAction('create', ['from_path' => '/eski', 'to_url' => $to, 'code' => 301, 'is_active' => true])->assertHasFormErrors(['to_url']);
        }
        $this->assertSame(0, Redirect::count());
        Livewire::test(ManageRedirects::class)->callAction('create', ['from_path' => '/eski', 'to_url' => 'https://boshqa.uz/eski', 'code' => 301, 'is_active' => true])->assertHasNoFormErrors();
    }

    public function test_new_language_does_not_hide_an_existing_page(): void
    {
        $this->actingAs($u = $this->user());
        $this->write($u, ['slug' => 'it']);
        $new = fn (array $data) => Livewire::test(ManageLanguages::class)->callAction('create', ['name' => 'X', 'sort' => 5, 'is_active' => true, 'is_default' => false, ...$data]);
        $new(['code' => 'it', 'hreflang' => 'it'])->assertHasFormErrors(['code']);
        $new(['code' => 'fr', 'hreflang' => 'ru'])->assertHasFormErrors(['hreflang']);
        $new(['code' => 'fr', 'hreflang' => 'fr'])->assertHasNoFormErrors();
        $this->assertContains('fr', Languages::codes());
    }

    public function test_category_link_waits_for_the_scheduled_post(): void
    {
        $u = $this->user();
        $c = Category::create([]);
        $c->translations()->create(['locale' => 'uz', 'name' => 'Yangiliklar', 'slug' => 'yangiliklar']);
        $this->write($u, ['title' => 'Keyin', 'published_at' => now()->addDay()], type: 'post', shared: ['categories' => [$c->id]]);
        $this->get('/blog')->assertOk()->assertDontSee('category=yangiliklar', false);
        $this->write($u, ['title' => 'Hozir'], type: 'post', shared: ['categories' => [$c->id]]);
        $this->get('/blog')->assertSee('category=yangiliklar', false);
    }

    public function test_own_canonical_stays_in_the_sitemap_and_faq_has_schema(): void
    {
        $this->write($this->user(), ['slug' => 'narx', 'seo' => ['canonical' => 'http://cms.test/narx'], 'blocks' => [
            ['type' => 'faq', 'data' => ['items' => [['question' => 'Qancha?', 'html' => '<p>Ming <b>so\'m</b></p>'], ['question' => '', 'html' => '']]]],
        ]]);
        $this->write($this->user(), ['slug' => 'nusxa', 'seo' => ['canonical' => 'https://asl.uz/narx']]);
        $this->get('/sitemap-page-1.xml')->assertSee('http://cms.test/narx', false)->assertDontSee('nusxa');
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $this->get('/narx')->getContent(), $m);
        $faq = collect($m[1])->map(fn ($j) => json_decode($j, true))->firstWhere('@type', 'FAQPage');
        $this->assertCount(1, $faq['mainEntity']);
        $this->assertSame('Ming so\'m', html_entity_decode(strip_tags($faq['mainEntity'][0]['acceptedAnswer']['text']), ENT_QUOTES));
    }

    public function test_restored_and_scheduled_pages_win_over_an_old_redirect(): void
    {
        $this->actingAs($u = $this->user());
        $t = $this->write($u, ['slug' => 'aksiya']);
        $this->write($u, ['slug' => 'bayram', 'published_at' => now()->addHour()]);
        app(EntryService::class)->delete($u, $t->entry);
        Redirect::create(['from_path' => '/aksiya', 'to_url' => '/blog', 'code' => 301, 'is_active' => true]);
        Redirect::create(['from_path' => '/bayram', 'to_url' => '/blog', 'code' => 301, 'is_active' => true]);
        $this->get('/aksiya')->assertRedirect('/blog');
        Livewire::test(ListPages::class)->filterTable('trashed', false)->callAction(TestAction::make('restore')->table($t->entry));
        $this->get('/aksiya')->assertOk();
        $this->assertTrue(AuditLog::where('action', 'entry.restored')->exists());

        $this->get('/bayram')->assertRedirect('/blog');
        $this->travel(2)->hours();
        $this->get('/bayram')->assertOk();
    }

    public function test_taken_slug_message_names_the_page_in_the_trash(): void
    {
        $t = $this->write($u = $this->user(), ['title' => 'Eski narxlar', 'slug' => 'narx']);
        app(EntryService::class)->delete($u, $t->entry);
        $this->expectExceptionMessage('Eski narxlar');
        $this->write($u, ['slug' => 'narx']);
    }

    public function test_abandoned_update_opens_the_site_again(): void
    {
        $root = $this->tmp.'/yangilash';
        $dir = $root.'/storage/app/private/updates';
        $flag = $root.'/storage/framework/maintenance.php';
        foreach ([$dir, dirname($flag), $root.'/public'] as $path) {
            mkdir($path, 0755, true);
        }
        copy(public_path('update.php'), $root.'/public/update.php');
        preg_match("~maintenance\.php'\), <<<'PHP'\n(.*?)\n        PHP\);~s", file_get_contents(app_path('Cms/System/UpdateService.php')), $m);
        file_put_contents($flag, preg_replace('/^ {8}/m', '', $m[1]));
        $open = fn () => Process::run([PHP_BINARY, '-r', 'require $argv[1]; echo "SAYT";', $flag])->output();
        $state = fn (string $phase, int $age) => file_put_contents($dir.'/state.json', json_encode(['token' => 't', 'zip' => '', 'manifest' => '', 'from' => '1', 'to' => '2', 'phase' => $phase, 'index' => 0, 'moves' => [], 'error' => null, 'step' => 1])) && touch($dir.'/state.json', time() - $age);

        $state('extract', 60);
        $this->assertStringContainsString('503', $open());
        $state('swap', 5000);
        $this->assertStringContainsString('503', $open());
        $state('extract', 5000);
        $this->assertSame('SAYT', $open());
        $this->assertFileDoesNotExist($flag);

        // Kechikib qaytgan sahifa endi fayllarni almashtirmaydi
        $step = fn () => json_decode(Process::run([PHP_BINARY, '-r', '$_SERVER["REQUEST_METHOD"] = "POST"; $_POST = ["token" => "t"]; require $argv[1];', $root.'/public/update.php'])->output(), true)['phase'] ?? null;
        $this->assertSame(['rollback', 'restore', 'failed'], [$step(), $step(), $step()]);
    }

    public function test_backup_works_before_the_first_upload(): void
    {
        $this->app->usePublicPath($this->tmp.'/public-yoq');
        $this->assertFileExists(app(BackupService::class)->run(true));
    }

    public function test_broken_theme_manifest_gives_a_clear_message(): void
    {
        $zip = new ZipArchive;
        $zip->open($file = $this->tmp.'/tema.zip', ZipArchive::CREATE);
        $zip->addFromString('theme.json', json_encode(['name' => ['x'], 'version' => '1']));
        $zip->close();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('theme.json');
        app(ThemeInstaller::class)->inspect($file);
    }
}
