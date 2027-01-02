<?php

namespace Tests\Feature;

use App\Cms\Content\EntryService;
use App\Cms\Content\PreviewToken;
use App\Cms\Install\DemoContent;
use App\Cms\Settings;
use App\Cms\System\BackupService;
use App\Cms\Webhook;
use App\Enums\Role;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Users\UserResource;
use App\Models\ApiKey;
use App\Models\Entry;
use App\Models\FormSubmission;
use App\Models\Menu;
use App\Models\Redirect;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ContentTest extends TestCase
{
    public function test_translations_publish_independently_and_sitemap_links_only_live_ones(): void
    {
        $u = $this->user();
        $t = $this->write($u, ['title' => 'Narxlar']);
        $this->write($u, ['title' => 'Цены', 'status' => 'draft'], $t->entry, 'ru');
        $this->write($u, ['title' => 'Prices'], $t->entry, 'en');

        $this->get('/narxlar')->assertOk()->assertSee('hreflang="en"', false)->assertDontSee('rel="alternate" hreflang="ru"', false)->assertSee('hreflang="x-default"', false);
        $this->get('/en/prices')->assertOk()->assertSee('rel="canonical" href="http://cms.test/en/prices"', false);
        $this->get('/ru/tseny')->assertNotFound();
        $xml = $this->get('/sitemap-page-1.xml')->assertOk()->getContent();
        $this->assertStringContainsString('http://cms.test/narxlar', $xml);
        $this->assertStringNotContainsString('/ru/', $xml);
    }

    public function test_scheduled_entry_appears_on_time_despite_page_cache(): void
    {
        $u = $this->user();
        $this->write($u, ['title' => 'Ertaga', 'published_at' => now()->addMinutes(3)]);
        $this->get('/ertaga')->assertNotFound();
        $this->get('/sitemap-page-1.xml')->assertDontSee('ertaga');
        $this->travel(4)->minutes();
        $this->get('/ertaga')->assertOk();
    }

    public function test_slug_change_redirects_without_chains_and_old_slug_can_be_reused(): void
    {
        $u = $this->user();
        $t = $this->write($u, ['slug' => 'bir']);
        $this->write($u, ['slug' => 'ikki'], $t->entry);
        $this->write($u, ['slug' => 'uch'], $t->entry);
        $this->get('/bir')->assertStatus(301)->assertRedirect('/uch');
        $this->get('/ikki')->assertRedirect('/uch');
        $this->write($u, ['slug' => 'bir'], $t->entry);
        $this->get('/bir')->assertOk();
        $this->assertSame(0, Redirect::where('from_path', '/bir')->count());
    }

    public function test_children_move_with_parent(): void
    {
        $u = $this->user();
        $parent = $this->write($u, ['slug' => 'xizmatlar']);
        $this->write($u, ['slug' => 'dizayn'], shared: ['parent_id' => $parent->entry_id]);
        $this->get('/xizmatlar/dizayn')->assertOk();
        $this->write($u, ['slug' => 'ishlar'], $parent->entry);
        $this->get('/xizmatlar/dizayn')->assertRedirect('/ishlar/dizayn');
    }

    public function test_unsafe_html_and_links_are_removed(): void
    {
        $t = $this->write($this->user(), ['blocks' => [
            ['type' => 'text', 'data' => ['html' => '<p onclick="x()">Salom<script>alert(1)</script><a href="javascript:alert(1)">a</a></p>']],
            ['type' => 'cta', 'data' => ['title' => '<b>x</b>', 'button_label' => 'b', 'button_url' => 'java script:alert(1)']],
        ]]);
        $html = $this->get('/'.$t->slug)->assertOk()->getContent();
        foreach (['alert(1)', 'onclick', '<b>x</b>'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
    }

    public function test_author_works_only_on_own_drafts(): void
    {
        $author = $this->user('author');
        $mine = $this->write($author, ['status' => 'review']);
        $this->assertSame('review', $mine->status->value);
        $this->assertSame($author->id, $mine->entry->user_id);
        $other = $this->write($this->user('editor'), ['title' => 'Boshqa']);

        foreach ([fn () => $this->write($author, [], $other->entry), fn () => app(EntryService::class)->delete($author, $other->entry), fn () => $this->write($author, ['status' => 'published'], $mine->entry)] as $attempt) {
            try {
                $attempt();
                $this->fail('Ruxsat berilmasligi kerak edi');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('review', $mine->fresh()->status->value);
    }

    public function test_seo_role_changes_only_seo_and_locale_limits_apply(): void
    {
        $t = $this->write($this->user(), ['title' => 'Asl', 'slug' => 'asl']);
        $this->write($this->user('seo'), ['title' => 'Buzildi', 'slug' => 'x', 'status' => 'draft', 'seo' => ['title' => 'Yangi title']], $t->entry);
        $t->refresh();
        $this->assertSame(['Asl', 'asl', 'published', 'Yangi title'], [$t->title, $t->slug, $t->status->value, $t->seo['title']]);

        $this->expectException(AuthorizationException::class);
        $this->write($this->user('editor', ['locales' => ['uz']]), [], $t->entry, 'ru');
    }

    public function test_revision_restores_text_but_not_status(): void
    {
        $u = $this->user();
        $t = $this->write($u, ['title' => 'Birinchi']);
        $this->write($u, ['title' => 'Ikkinchi', 'status' => 'draft'], $t->entry);
        $first = $t->revisions()->reorder('id')->first();
        $restored = app(EntryService::class)->restore($u, $first);
        $this->assertSame(['Birinchi', 'draft'], [$restored->title, $restored->status->value]);
    }

    public function test_api_needs_key_and_never_returns_drafts(): void
    {
        $u = $this->user();
        $this->write($u, ['title' => 'Ochiq'], type: 'post');
        $draft = $this->write($u, ['title' => 'Maxfiy', 'status' => 'draft'], type: 'post');
        $later = $this->write($u, ['title' => 'Keyin', 'published_at' => now()->addDay()], type: 'post');
        $this->getJson('/api/v1/entries')->assertUnauthorized();
        [$key, $plain] = array_values(ApiKey::issue('next'));
        $plain = is_string($plain) ? $plain : $key;
        $h = ['Authorization' => 'Bearer '.$plain];
        $this->getJson('/api/v1/entries', $h)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Ochiq');
        foreach ([$draft, $later] as $t) {
            $this->getJson('/api/v1/entries/post/'.$t->slug, $h)->assertNotFound();
            $this->getJson('/api/v1/resolve?path=/blog/'.$t->slug, $h)->assertNotFound();
        }

        $token = PreviewToken::make($draft);
        $this->getJson('/api/v1/preview?token='.$token)->assertUnauthorized();
        $this->getJson('/api/v1/preview?token='.$token, $h)->assertOk()->assertJsonPath('data.title', 'Maxfiy');
        $this->getJson('/api/v1/preview?token='.str_replace($draft->id.'.', $later->id.'.', $token), $h)->assertNotFound();
        $this->travel(3)->hours();
        $this->getJson('/api/v1/preview?token='.$token, $h)->assertNotFound();
    }

    public function test_webhook_is_signed_and_failure_is_harmless(): void
    {
        Settings::put(['webhook.url' => 'https://front.test/hook', 'webhook.secret' => Crypt::encryptString('0123456789abcdef')]);
        Http::fake(['front.test/*' => Http::response('', 500)]);
        $t = $this->write($this->user());
        Webhook::queue(['/'.$t->slug]);
        Webhook::send();
        Http::assertSent(fn ($r) => $r->header('X-Cms-Signature')[0] === 'sha256='.hash_hmac('sha256', $r->body(), '0123456789abcdef') && in_array('/'.$t->slug, $r['paths'], true));
    }

    public function test_form_stores_real_messages_and_ignores_bots(): void
    {
        $data = ['name' => 'Ali', 'phone' => '+998 90 123 45 67', 'message' => 'Salom', '_t' => Crypt::encryptString((string) (time() - 10))];
        $this->postJson('/forms/contact', $data)->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/forms/contact', [...$data, 'website' => 'spam'])->assertOk();
        $this->postJson('/forms/contact', [...$data, '_t' => Crypt::encryptString((string) time())])->assertOk();
        $this->postJson('/forms/contact', ['name' => 'Ali'])->assertStatus(422);
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_preview_shows_draft_only_to_staff(): void
    {
        $t = $this->write($this->user(), ['title' => 'Qoralama matn', 'status' => 'draft']);
        $this->get('/preview/'.$t->id)->assertRedirect();
        $this->actingAs($this->user('author'))->get('/preview/'.$t->id)->assertOk()->assertSee('Qoralama matn')->assertHeader('X-Robots-Tag', 'noindex');
        $this->actingAs($this->user('editor', ['is_active' => false]))->get('/preview/'.$t->id)->assertForbidden();
    }

    public function test_backup_restores_database_exactly(): void
    {
        $u = $this->user();
        app(DemoContent::class)->create($u);
        $before = [Entry::count(), Settings::get('site.home_id'), Entry::first()->translations->pluck('title')->all()];
        // Qaytarish jadvallarni qayta yaratadi, sqlite buni tranzaksiya ichida to'liq bajara olmaydi.
        DB::commit();
        RefreshDatabaseState::$migrated = false;
        $zip = app(BackupService::class)->run(false);
        Entry::query()->forceDelete();
        Settings::put(['site.home_id' => null]);
        app(BackupService::class)->restoreDatabase($zip);
        Settings::flush();
        $this->assertSame($before, [Entry::count(), Settings::get('site.home_id'), Entry::first()->translations->pluck('title')->all()]);
    }

    public function test_every_panel_page_respects_roles(): void
    {
        $super = ['updates', 'backups'];
        $admin = ['settings', 'themes', 'health', 'users', 'languages', 'api-keys', 'audit'];
        $all = ['pages', 'posts', 'media'];
        $expect = ['super_admin' => [$super, $admin, $all], 'admin' => [$admin, $all], 'editor' => [$all], 'author' => [$all], 'seo' => [$all]];
        foreach ($expect as $role => $groups) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            $open = array_merge(...$groups);
            foreach ([...$super, ...$admin, ...$all] as $page) {
                $status = $this->get('/admin/'.$page)->status();
                $this->assertSame(in_array($page, $open, true) ? 200 : 403, $status, "{$role}: {$page}");
            }
        }
    }

    public function test_admin_cannot_touch_or_create_super_admin(): void
    {
        $super = $this->user();
        $admin = $this->user('admin');
        $this->assertFalse($admin->can('update', $super));
        $this->actingAs($admin);
        $this->assertArrayNotHasKey(Role::SuperAdmin->value, UserResource::roles());
        $this->assertFalse($super->can('delete', $super));
    }

    public function test_edit_form_saves_second_language_and_keeps_the_first(): void
    {
        $t = $this->write($this->user(), ['title' => 'Birinchi', 'blocks' => [['type' => 'text', 'data' => ['html' => '<p>Matn</p>']]]]);
        $this->actingAs($this->user('editor'));
        Livewire::withQueryParams(['lang' => 'ru'])->test(EditPage::class, ['record' => $t->entry_id])
            ->fillForm(['title' => 'Первая', 'status' => 'published'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['ru' => 'Первая', 'uz' => 'Birinchi'], $t->entry->translations()->orderBy('locale')->pluck('title', 'locale')->all());
        $this->assertStringContainsString('Matn', $t->fresh()->blocks[0]['data']['html']);
    }

    public function test_interface_speaks_uzbek_and_site_headings_keep_order(): void
    {
        $admin = $this->user();
        $this->write($admin, ['title' => 'Birinchi post', 'slug' => 'birinchi-post', 'status' => 'published'], type: 'post');

        $this->actingAs($admin)->get('/admin/audit')->assertOk()->assertSee('Yozuv yaratildi')->assertDontSee('entry.created');
        $this->get('/admin/posts')->assertOk()->assertDontSee('Apply filters')->assertDontSee('Clear selection');
        $this->get('/blog')->assertOk()->assertSee('<h2><a', false)->assertSee('class="crumbs wrap"', false);
    }

    public function test_removed_sections_leave_no_pages_and_old_references_fall_back(): void
    {
        $admin = $this->user();
        $this->write($admin, ['title' => 'Birinchi post', 'slug' => 'birinchi-post', 'status' => 'published'], type: 'post');
        Menu::create(['name' => 'header', 'location' => 'header', 'items' => [['kind' => 'archive', 'archive' => 'case', 'label' => []]]]);
        $this->write($admin, ['title' => 'Sahifa', 'slug' => 'sahifa', 'status' => 'published', 'blocks' => [['type' => 'entries', 'data' => ['type' => 'vacancy', 'limit' => 3]]]]);

        $this->get('/cases')->assertNotFound();
        $this->get('/careers')->assertNotFound();
        $this->get('/sahifa')->assertOk()->assertSee('Birinchi post')->assertSee('href="/blog"', false)->assertDontSee('/cases');
        $this->actingAs($admin)->get('/admin/cases')->assertNotFound();
    }
}
