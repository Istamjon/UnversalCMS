<?php

namespace Tests\Feature;

use App\Cms\Panel\Failures;
use App\Cms\Panel\Notices;
use App\Cms\Panel\Preferences;
use App\Filament\Livewire\Inbox;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Menu;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class PanelHeaderTest extends TestCase
{
    public function test_panel_language_is_kept_per_user_and_does_not_touch_the_site(): void
    {
        [$first, $second] = [$this->user(), $this->user('editor')];
        $this->actingAs($first)->from('/admin/posts')->post('/admin/locale', ['locale' => 'ru'])->assertRedirect('/admin/posts')->assertCookie(Preferences::COOKIE, 'ru');

        $this->actingAs($first)->get('/admin/posts')->assertOk()->assertSee('lang="ru"', false)->assertSee('Посты')->assertSee('Резервные копии')->assertDontSee('Zaxira nusxalar');
        $this->flushSession();
        $this->actingAs($second)->get('/admin/posts')->assertOk()->assertSee('lang="uz"', false)->assertSee('Postlar');
        $this->get('/')->assertOk()->assertSee('lang="uz"', false);

        $this->flushSession();
        $this->actingAs($first)->post('/admin/locale', ['locale' => 'en']);
        $this->get('/admin/roles')->assertOk()->assertSee('SEO specialist')->assertSee('Roles');
        $this->post('/admin/locale', ['locale' => '../uz'])->assertSessionHasErrors('locale');
        $this->assertSame('en', Preferences::get($first, 'locale'));
    }

    public function test_guest_cannot_change_language_but_login_page_follows_the_cookie(): void
    {
        $this->post('/admin/locale', ['locale' => 'ru'])->assertRedirect('/admin/login');
        $this->withCookie(Preferences::COOKIE, 'ru')->get('/admin/login')->assertOk()->assertSee('lang="ru"', false);
    }

    public function test_notices_show_only_what_the_user_can_act_on(): void
    {
        FormSubmission::create(['name' => 'Ali', 'phone' => '+998900000000', 'message' => 'Salom', 'locale' => 'uz', 'status' => 'new']);
        $this->write($this->user('author'), ['title' => 'Tekshiring', 'status' => 'review'], null, 'uz', 'post');
        Failures::record(Failures::WEBHOOK, 'HTTP 500');
        $kinds = fn (string $role) => collect(Notices::for($this->user($role)))->where('at', '!=', null)->pluck('kind')->unique()->sort()->values()->all();

        $this->assertSame(['problem', 'review', 'submission'], $kinds('super_admin'));
        $this->assertSame([], $kinds('author'));
        $this->assertContains('review', $kinds('editor'));
        $this->assertNotContains('problem', $kinds('editor'));

        Failures::clear(Failures::WEBHOOK);
        FormSubmission::query()->update(['status' => 'closed']);
        $this->assertSame(['review'], $kinds('super_admin'));
    }

    public function test_notices_are_marked_read_one_by_one_and_all_at_once(): void
    {
        $user = $this->user();
        foreach (['Ali', 'Vali'] as $name) {
            FormSubmission::create(['name' => $name, 'phone' => '1', 'message' => 'Salom', 'locale' => 'uz', 'status' => 'new']);
        }
        $unread = fn () => collect(Notices::for($user))->where('kind', 'submission')->where('unread', true)->count();
        $this->actingAs($user);
        $this->assertSame(2, $unread());

        Livewire::test(Inbox::class)->assertSee('Vali')->call('open', 's'.FormSubmission::max('id'))->assertRedirect();
        $this->assertSame(1, $unread());
        Livewire::test(Inbox::class)->call('readAll')->assertSee('Ali');
        $this->assertSame(0, $unread());

        $this->travel(5)->seconds();
        FormSubmission::create(['name' => 'Yangi', 'phone' => '1', 'message' => 'Salom', 'locale' => 'uz', 'status' => 'new']);
        $this->assertSame(1, $unread());
        $this->assertSame(3, collect(Notices::for($this->user()))->where('kind', 'submission')->where('unread', true)->count());
    }

    public function test_reading_notices_keeps_the_page_cache(): void
    {
        $version = cache('cms.page_version');
        Preferences::put($this->user(), ['seen_at' => 1]);
        $this->assertSame($version, cache('cms.page_version'));
    }

    public function test_every_panel_text_has_russian_and_english_translation(): void
    {
        $texts = [];
        foreach ([...File::allFiles(app_path()), ...File::allFiles(resource_path('views/filament'))] as $file) {
            $code = $file->getContents();
            preg_match_all("/\\b__\\('((?:[^'\\\\]|\\\\.)+)'/", $code, $calls);
            preg_match_all("/static \\?string \\$(?:title|navigationLabel|modelLabel|pluralModelLabel) = '((?:[^'\\\\]|\\\\.)+)'/", $code, $labels);
            $texts = [...$texts, ...$calls[1], ...$labels[1]];
        }
        $theme = json_decode(File::get(base_path('themes/default/theme.json')), true);
        $texts = [...$texts, ...array_values($theme['widgets'])];
        foreach ($theme['settings'] as $group) {
            $texts = [...$texts, $group['title'], ...array_column($group['fields'], 'label')];
        }
        $texts = array_filter(array_unique(array_map('stripslashes', $texts)), fn ($t) => ! str_starts_with($t, 'site.') && ! str_starts_with($t, 'filament'));
        $this->assertGreaterThan(600, count($texts));
        foreach (['ru', 'en'] as $locale) {
            $have = json_decode(File::get(lang_path($locale.'.json')), true);
            $this->assertSame([], array_values(array_diff($texts, array_keys($have))), $locale);
        }
    }

    public function test_flags_share_the_line_of_their_field_and_browsers_do_not_fill_settings(): void
    {
        $this->actingAs($this->user());
        $html = $this->get('/admin/settings')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~fi-sr-only[^>]*>\s*UZ\b.{0,1500}fi-input-wrp-label[^>]*>\s*<img class="cms-flag".{0,900}autocomplete="off"~s', $html);
        $this->assertStringContainsString('autocomplete="new-password"', $html);

        $page = $this->write($this->user());
        $this->get("/admin/pages/{$page->entry_id}/edit")->assertOk()->assertDontSee('Holat <img', false);
    }

    public function test_edit_screens_lead_back_to_their_list(): void
    {
        $this->actingAs($this->user());
        $form = Form::query()->firstOrFail();
        $menu = Menu::query()->firstOr(fn () => Menu::create(['name' => 'Yuqori', 'location' => 'header', 'items' => []]));
        foreach (["/admin/menus/{$menu->id}/edit" => '/admin/menus', "/admin/forms/{$form->id}/edit" => '/admin/forms', '/admin/roles/editor' => '/admin/roles'] as $page => $list) {
            $this->assertMatchesRegularExpression('~<a[^>]*href="[^"]*'.$list.'"[^>]*class="[^"]*cms-back~s', $this->get($page)->assertOk()->getContent());
        }
    }

    public function test_error_page_speaks_the_panel_language_and_leads_home(): void
    {
        $this->actingAs($this->user());
        $this->get('/admin/roles/yoq-rol')->assertNotFound()->assertSee('Sahifa topilmadi')->assertSee('href="/admin"', false);
    }
}
