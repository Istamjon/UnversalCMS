<?php

namespace Tests\Feature;

use App\Cms\Access\Roles;
use App\Cms\LocaleFile;
use App\Cms\Media\MediaUsage;
use App\Cms\Seo\Robots;
use App\Cms\Settings;
use App\Cms\Theme\Site;
use App\Cms\Theme\SiteCode;
use App\Cms\Theme\SiteTexts;
use App\Cms\Theme\Widgets;
use App\Filament\Pages\CustomCss;
use App\Filament\Pages\CustomHtml;
use App\Filament\Pages\RobotsEditor;
use App\Filament\Pages\ThemeOptions;
use App\Filament\Pages\ThemeTranslations;
use App\Filament\Pages\WidgetAreas;
use App\Filament\Resources\Languages\Pages\ManageLanguages;
use App\Models\ApiKey;
use App\Models\Language;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    public function test_each_section_opens_only_for_its_ability(): void
    {
        $settings = ['themes', 'theme-options', 'custom-css', 'robots', 'languages', 'theme-translations'];
        $all = [...$settings, 'menus', 'widgets', 'custom-html'];
        foreach (['super_admin' => $all, 'admin' => [...$settings, 'menus', 'widgets'], 'editor' => ['menus', 'widgets'], 'author' => []] as $role => $open) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            foreach ($all as $url) {
                $this->assertSame(in_array($url, $open, true) ? 200 : 403, $this->get('/admin/'.$url)->status(), "{$role} {$url}");
            }
        }
    }

    public function test_code_reaches_every_site_page_but_not_the_panel_and_preview_skips_scripts(): void
    {
        $this->actingAs($user = $this->user());
        $t = $this->write($user, ['slug' => 'sahifa']);
        Livewire::test(CustomCss::class)->fillForm(['css' => '.a::after { content: "</style><script>x</script>" }'])->call('save')->assertHasFormErrors(['css']);
        Livewire::test(CustomCss::class)->fillForm(['css' => '.a::after { content: "</b>" }'])->call('save')->assertHasNoFormErrors();
        Livewire::test(CustomHtml::class)->fillForm(['head' => '<meta name="bosh" content="$1">', 'body' => '<i id="boshi"></i>', 'footer' => '<script>oxiri()</script>'])->call('save')->assertHasNoFormErrors();

        foreach (['/sahifa' => 200, '/blog' => 200, '/yoq-sahifa' => 404] as $url => $status) {
            $html = $this->get($url)->assertStatus($status)->getContent();
            $this->assertStringContainsString('<meta name="bosh" content="$1">'."\n".'<style id="site-css">.a::after { content: "<\/b>" }</style>'."\n</head>", $html, $url);
            $this->assertMatchesRegularExpression('~<body>\s*<i id="boshi"></i>~', $html);
            $this->assertMatchesRegularExpression('~<script>oxiri\(\)</script>\s*</body>~', $html);
        }
        $this->get('/sahifa')->assertHeader('X-Cache', 'HIT')->assertSee('oxiri()', false);
        $this->get('/preview/'.$t->id)->assertOk()->assertSee('site-css', false)->assertDontSee('oxiri()', false);
        $this->get('/admin/custom-css')->assertOk()->assertDontSee('id="site-css"', false)->assertDontSee('<script>oxiri()', false);
    }

    public static function css(): array
    {
        return [
            ['a{color:red}', null], ['/* } */ a{b:url(data:image/png;base64,a{b)}', null], ['@media (min-width:1px){a{content:"}"}}', null], ['.w-1\/2{a:b}', null], ['', null],
            ["a{\n b:c", '1-qator: }'], ['a{}}', '1-qator: Ortiqcha }'], ["a{}\n/* x", '2-qator: Izoh'], ["a{}\nb{c:\"d\n}", '2-qator: Qo'], ['a{b:calc(1px}', '1-qator: )'], ['<style>a{}</style>', 'Bu yerga faqat CSS'],
        ];
    }

    #[DataProvider('css')]
    public function test_broken_css_is_refused_with_its_line(string $css, ?string $error): void
    {
        $error === null ? $this->assertNull(SiteCode::cssError($css)) : $this->assertStringStartsWith($error, (string) SiteCode::cssError($css));
    }

    public function test_unclosed_html_is_refused(): void
    {
        foreach (["<b>a</b>\n<script>x", '<!-- izoh', '<noscript><img>', '</body>', '<head>'] as $bad) {
            $this->assertNotNull(SiteCode::htmlError($bad), $bad);
        }
        foreach (['', '<script>if (a<b) { s = "<!--" }</script><!-- a --><noscript><iframe src="x"></iframe></noscript>', '<header>a</header>'] as $good) {
            $this->assertNull(SiteCode::htmlError($good), $good);
        }
    }

    public function test_robots_is_edited_on_its_own_page(): void
    {
        $this->actingAs($this->user());
        Settings::put(['seo.robots' => "User-agent: *\nDisallow: /eski"]);
        Livewire::test(RobotsEditor::class)->assertFormSet(['text' => "User-agent: *\nDisallow: /eski"])
            ->fillForm(['text' => "User-agent: *\nDisallow: /"])->assertSee('butun saytni qidiruvdan yopadi')
            ->fillForm(['text' => "User-agent: *\nDisallow: /yangi"])->assertDontSee('butun saytni qidiruvdan yopadi')->call('save')->assertHasNoFormErrors();
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /yangi')->assertSee('Sitemap: ');
        Livewire::test(RobotsEditor::class)->fillForm(['text' => ''])->call('save');
        $this->get('/robots.txt')->assertSee('Disallow: /admin');
        $this->assertFalse(Robots::blocksAll("User-agent: BadBot\nDisallow: /\nUser-agent: *\nDisallow:"));
        $this->assertTrue(Robots::blocksAll("User-agent: *\nUser-agent: X\nDisallow: / # hammasi"));
    }

    public function test_saved_theme_options_open_on_the_new_page(): void
    {
        $this->actingAs($this->user());
        Settings::put(['theme.default' => ['primary' => '#123456']]);
        Livewire::test(ThemeOptions::class)->assertFormSet(['primary' => '#123456'])->fillForm(['primary' => '#654321'])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertSee('--primary:#654321', false);
    }

    public function test_widgets_are_saved_cleaned_and_shown_in_their_place(): void
    {
        $this->actingAs($user = $this->user('editor'));
        $media = Media::create(['name' => 'a.jpg', 'path' => '2027/01/a.jpg', 'mime' => 'image/jpeg', 'size' => 10]);
        $this->write($user, ['title' => 'Birinchi post', 'slug' => 'post'], null, 'uz', 'post');
        Settings::put([Widgets::KEY => ['boshqa_tema' => [['type' => 'posts', 'data' => []]]]]);
        $page = Livewire::test(WidgetAreas::class)->fillForm([
            'footer' => [
                ['type' => 'text', 'data' => ['title' => ['uz' => 'Biz haqimizda'], 'html' => ['uz' => '<p onclick="x()">Salom<script>y()</script></p>']]],
                ['type' => 'links', 'data' => ['items' => [['label' => ['uz' => 'Aloqa', 'ru' => 'Контакты'], 'url' => '/aloqa', 'new_tab' => true], ['label' => ['uz' => 'Yomon'], 'url' => 'javascript:z()']]]],
                ['type' => 'contacts', 'data' => []],
                ['type' => 'image', 'data' => ['media_id' => $media->id]],
            ],
            'sidebar' => [['type' => 'posts', 'data' => ['limit' => 3]]],
        ])->call('save')->assertHasNoFormErrors();
        $this->assertCount(4, $page->get('data.footer'));
        $this->assertArrayHasKey('boshqa_tema', Settings::get(Widgets::KEY));
        $this->assertTrue(MediaUsage::inSettings($media));

        $home = $this->get('/blog')->assertOk()->assertSee('Biz haqimizda')->assertSee('<p>Salom</p>', false)->assertSee('target="_blank" rel="noopener" >Aloqa</a>', false)
            ->assertDontSee('javascript:', false)->assertDontSee('Yomon')->assertDontSee('widget-contacts', false)->assertSee('/2027/01/a.jpg', false)->getContent();
        $this->assertMatchesRegularExpression('~<aside class="side".*widget-posts.*Birinchi post.*</aside>~s', $home);
        $this->get('/blog/post')->assertOk()->assertSee('<aside class="side"', false);
        $this->get('/')->assertOk()->assertDontSee('<aside', false);
        // Tarjimasi yo'q matn asosiy tilda, posti yo'q ro'yxat umuman chiqmaydi
        $this->get('/ru/blog')->assertSee('Контакты')->assertSee('Biz haqimizda')->assertDontSee('<aside', false);

        $this->getJson('/api/v1/site', ['X-Api-Key' => ApiKey::issue('Sinov')[1]])->assertOk()->assertJsonPath('data.widgets.footer.0.title', 'Biz haqimizda')->assertJsonPath('data.widgets.sidebar.0.items.0.title', 'Birinchi post');
    }

    public function test_theme_text_is_translated_reset_and_guarded(): void
    {
        $this->actingAs($this->user());
        $this->get('/yoq')->assertSee('Sahifa topilmadi');
        $page = Livewire::test(ThemeTranslations::class)->assertSet('lang', 'uz')->assertSet('texts.not_found', 'Sahifa topilmadi')
            ->set('texts.not_found', 'Bunday <b>sahifa</b> yo\'q')->set('texts.types.post', 'Xabarlar')->set('texts.form.step', 'Qadam :n')->call('save')->assertHasErrors('texts.form.step');
        $this->assertSame([], SiteTexts::changed('uz'));
        $page->set('texts.form.step', 'Qadam :n/:total')->call('save')->assertHasNoErrors();
        $this->assertSame(['types.post', 'not_found', 'form.step'], array_values(array_intersect(SiteTexts::keys(), array_keys(SiteTexts::changed('uz')))));
        $this->get('/yoq')->assertSee('Bunday <b>sahifa</b> yo\'q')->assertDontSee('<b>sahifa</b>', false);
        $this->get('/blog')->assertSee('Xabarlar')->assertSee('Hozircha hech narsa');
        $this->get('/ru/blog')->assertSee('Новости');

        $page->set('texts.not_found', '')->set('texts.types.post', 'Yangiliklar')->call('save')->assertSet('texts.not_found', 'Sahifa topilmadi');
        $this->assertSame(['form.step' => 'Qadam :n/:total'], SiteTexts::changed('uz'));
        $this->get('/yoq')->assertSee('Sahifa topilmadi');
    }

    public function test_translator_limited_by_language_sees_only_own_language(): void
    {
        $role = Roles::save($this->user(), null, ['name' => 'Tarjimon', 'abilities' => ['settings.manage'], 'locales' => ['ru']]);
        $user = $this->user($role);
        $this->actingAs($user);
        Livewire::withQueryParams(['lang' => 'uz'])->test(ThemeTranslations::class)->assertSet('lang', 'ru');
        $this->expectException(RuntimeException::class);
        LocaleFile::import(LocaleFile::export(Language::firstWhere('code', 'uz')), $user);
    }

    public function test_language_is_downloaded_filled_in_and_imported(): void
    {
        $this->actingAs($user = $this->user());
        Livewire::test(ManageLanguages::class)->callTableAction('download', Language::firstWhere('code', 'ru'))->assertFileDownloaded('til-ru.json');
        $data = json_decode(LocaleFile::export(Language::firstWhere('code', 'ru')), true);
        $this->assertSame('Меню', $data['texts']['menu']);

        $data = ['type' => 'cms-locale', 'code' => 'de', 'name' => 'Deutsch', 'hreflang' => 'de', 'texts' => ['menu' => 'Menü', 'form.step' => 'Schritt', 'begona' => 'x', 'all' => '', 'home' => 'Startseite']];
        $file = fn (array $data) => UploadedFile::fake()->createWithContent('til.json', json_encode($data));
        Livewire::test(ManageLanguages::class)->callAction('import', ['file' => $file($data)])->assertHasNoActionErrors()->assertNotified('Til qo\'shildi: Deutsch');
        $german = Language::firstWhere('code', 'de');
        $this->assertFalse($german->is_active);
        $this->assertEqualsCanonicalizing(['menu' => 'Menü', 'home' => 'Startseite'], SiteTexts::changed('de'));
        $german->update(['is_active' => true]);
        $this->assertSame('Startseite', __('site.home', [], 'de'));
        $this->assertStringContainsString('Menü', $this->get('/de/blog')->assertOk()->getContent());

        LocaleFile::import(json_encode([...$data, 'texts' => ['menu' => 'Navigation']]), $user);
        $this->assertSame('Startseite', SiteTexts::changed('de')['home']);
        foreach (['{}', 'x', json_encode([...$data, 'code' => 'up']), json_encode([...$data, 'code' => '../uz']), json_encode([...$data, 'code' => 'fr', 'hreflang' => 'de'])] as $bad) {
            try {
                LocaleFile::import($bad, $user);
                $this->fail($bad);
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
        $german->delete();
        $this->assertSame([], SiteTexts::changed('de'));
    }

    public function test_site_works_without_widgets_in_theme(): void
    {
        $this->assertSame('', (string) (new Site('uz'))->widgets('yoq'));
        $this->get('/blog')->assertOk()->assertDontSee('widgets', false);
    }
}
