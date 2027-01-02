<?php

namespace Tests\Feature;

use App\Cms\Content\ContentText;
use App\Cms\Content\MapEmbed;
use App\Cms\Content\Sanitizer;
use App\Cms\Media\MediaService;
use App\Cms\Seo\SeoHealth;
use App\Cms\Settings;
use App\Cms\Theme\LazyLoad;
use App\Enums\EntryType;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Media\Pages\ManageMedia;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Category;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Media;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VisualEditorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('media');
    }

    private function photo(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        for ($i = 0; $i < 200; $i++) {
            imagefilledrectangle($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), random_int(0, 0xFFFFFF));
        }
        imagejpeg($image, $file = tempnam(sys_get_temp_dir(), 'cms'), 100);

        return $file;
    }

    public function test_formatting_survives_and_unsafe_styles_do_not(): void
    {
        $html = Sanitizer::html('<p style="position:fixed; text-align: center" class="x"><span data-color="blue" class="color" style="--color: red">a</span><span class="q" style="color:red">b</span><u>c</u></p><h5>d</h5><hr><script>1</script>');

        $this->assertStringContainsString('<p style="text-align: center">', $html);
        $this->assertStringContainsString('<span data-color="blue" class="color" style="color: #1f5fbf;', $html);
        $this->assertStringContainsString('<span>b</span><u>c</u></p><h5>d</h5><hr', $html);
        $this->assertStringNotContainsString('fixed', $html);
        $this->assertStringNotContainsString('url(', Sanitizer::html('<span class="color" data-color="url(//x)">a</span>'));
    }

    public function test_any_text_and_background_colour_is_kept(): void
    {
        $this->actingAs($this->user());
        $html = '<p><mark data-color="#ffee00">sariq fon</mark> <mark data-color="#102030"><span class="color" data-color="#ff00aa">ikkalasi</span></mark> <span class="color" data-color="#abcd">shaffof</span></p>';
        Livewire::test(CreatePost::class)->set('data.title', 'Ranglar')->set('data.blocks', [['type' => 'text', 'data' => ['html' => $html]]])->call('create')->assertHasNoFormErrors();
        $t = EntryTranslation::firstOrFail();
        $saved = $t->blocks[0]['data']['html'];

        $this->assertStringContainsString('<mark data-color="#ffee00" class="on-light" style="background-color: #ffee00; color: #10262b">sariq fon</mark>', $saved);
        $this->assertStringContainsString('<mark data-color="#102030" class="on-dark" style="background-color: #102030; color: #ffffff"><span data-color="#ff00aa" class="color" style="color: #ff00aa;', $saved);
        $this->assertStringContainsString('data-color="#abcd"', $saved);

        // Qayta ochib saqlashda ham, saytda ham o'sha rang.
        Livewire::withQueryParams(['lang' => 'uz'])->test(EditPost::class, ['record' => $t->entry_id])->call('save')->assertHasNoFormErrors();
        $this->assertSame($saved, $t->fresh()->blocks[0]['data']['html']);
        foreach (['url(//x)', 'red;position:fixed', '#12345', 'pink'] as $bad) {
            $this->assertStringContainsString('<mark>a</mark>', Sanitizer::html('<mark data-color="'.$bad.'" style="background:url(//x)">a</mark>'));
        }
    }

    public function test_empty_text_block_is_not_saved(): void
    {
        $this->actingAs($this->user());
        Livewire::test(CreatePost::class)->assertCount('data.blocks.content', 1)->fillForm(['title' => 'Bo\'sh post'])->call('create')->assertHasNoFormErrors();

        $this->assertSame([], EntryTranslation::firstOrFail()->blocks);
    }

    public function test_autosave_keeps_the_record_and_can_be_restored(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $t = $this->write($user, ['title' => 'Nashrdagi'], type: 'post');
        $open = fn () => Livewire::withQueryParams(['lang' => 'uz'])->test(EditPost::class, ['record' => $t->entry_id]);

        $page = $open()->set('data.title', 'Yarim tayyor')->call('autosave');
        $this->assertNotNull($page->effects['returns'][0]['saved']);
        $this->assertSame('Nashrdagi', $t->refresh()->title);

        // Yangi yozilgan matn eski nusxani o'chirib yubormaydi
        $page = $open()->assertSee('Saqlanmagan matn bor')->set('data.title', 'Boshqa')->call('autosave')->call('restoreDraft');
        $this->assertSame('Yarim tayyor', $page->get('data.title'));

        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame('Yarim tayyor', $t->refresh()->title);
        $open()->assertDontSee('Saqlanmagan matn bor');
    }

    public function test_unsaved_text_can_be_previewed_only_by_its_author(): void
    {
        $this->actingAs($this->user());
        Livewire::test(CreatePost::class)->fillForm(['title' => 'Hali saqlanmagan', 'blocks' => [['type' => 'text', 'data' => ['html' => '<p>Sinov matni</p>']]]])->call('autosave');

        $this->get('/preview/draft/post/uz')->assertOk()->assertSee('Hali saqlanmagan')->assertSee('Sinov matni')->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertSame(0, Entry::count());

        $this->actingAs($this->user('editor'))->get('/preview/draft/post/uz')->assertNotFound();
    }

    public function test_fields_are_filled_from_the_text(): void
    {
        $this->actingAs($this->user());
        $media = Media::create(['name' => 'a.jpg', 'path' => '2027/01/a.jpg', 'mime' => 'image/jpeg', 'size' => 1]);
        $text = 'Ofis mebeli qulay bo\'lsin. Mebel yillar davomida xizmat qiladi va xodimlar sog\'lig\'ini asraydi.';
        $page = Livewire::test(CreatePost::class)->fillForm(['title' => 'Ofis mebeli', 'blocks' => [['type' => 'text', 'data' => ['html' => "<h2>Kirish</h2><p>{$text}</p><p><img src=\"/uploads/2027/01/a.jpg\" alt=\"\"></p>"]]]]);
        foreach (['excerpt' => 'excerpt', 'seo.description' => 'seo_description', 'seo.keywords' => 'seo_keywords', 'media_id' => 'media_id', 'slug' => 'slug'] as $field => $action) {
            $page->callAction(TestAction::make('fill_'.$action)->schemaComponent($field));
        }

        $this->assertSame($text, $page->get('data.excerpt'));
        $this->assertSame($text, $page->get('data.seo.description'));
        $this->assertSame('mebel', substr($page->get('data.seo.keywords')[0], 0, 5));
        $this->assertSame($media->id, (int) $page->get('data.media_id'));
        $this->assertSame('ofis-mebeli', $page->get('data.slug'));

        $page->call('create')->assertHasNoFormErrors();
        $this->assertContains('ofis', EntryTranslation::firstOrFail()->seo['keywords']);
    }

    public function test_category_can_be_added_from_the_editor(): void
    {
        $this->actingAs($this->user());
        $page = Livewire::test(CreatePost::class)->callAction(TestAction::make('createOption')->schemaComponent('categories'), ['name' => 'Yangiliklar']);

        $category = Category::with('translations')->firstOrFail();
        $this->assertSame('yangiliklar', $category->translation('uz')->slug);
        $this->assertEquals([$category->id], $page->get('data.categories'));
    }

    public function test_seo_score_grows_as_the_post_is_completed(): void
    {
        $score = fn (array $data) => app(SeoHealth::class)->check($data, EntryType::Post, 'uz');
        $this->assertSame(0, $score([])['score']);

        $full = $score([
            'title' => 'Ofis uchun mebel tanlash qoidalari',
            'media_id' => 1,
            'seo' => ['keywords' => ['mebel'], 'description' => str_repeat('Mebel tanlash bo\'yicha maslahat. ', 4)],
            'blocks' => [['type' => 'text', 'data' => ['html' => '<h2>Mebel</h2><p>'.str_repeat('Yaxshi mebel tanlash. ', 120).'<a href="/aloqa">Aloqa</a></p>']]],
        ]);
        $this->assertSame(100, $full['score'], json_encode($full, JSON_UNESCAPED_UNICODE));
    }

    public function test_keyword_matches_suffixes_and_apostrophes(): void
    {
        $this->assertTrue(ContentText::contains('Oʻzbekistonda mebellarni tanlash', "O'zbekiston"));
        $this->assertFalse(ContentText::contains('Stol va stul', 'mebel'));
        $this->assertFalse(ContentText::contains('Stol va stul', ''));
    }

    public function test_uploaded_photo_is_compressed_by_the_settings(): void
    {
        $service = app(MediaService::class);
        Settings::put(['media.max_width' => 1400, 'media.small' => 300, 'media.medium' => 600, 'media.large' => 1200]);
        $media = $service->store($this->photo(2000, 1000), 'foto.jpg');

        $this->assertSame([1400, 700], [$media->width, $media->height]);
        $this->assertSame([300, 600, 1200], collect(array_keys($media->variants))->sort()->values()->all());
        $this->assertSame(1400, getimagesize(Storage::disk('media')->path($media->path))[0]);

        Settings::put(['media.small' => 400]);
        $service->rebuild($media);
        $this->assertArrayHasKey(400, $media->refresh()->variants);
        $this->assertCount(4, Storage::disk('media')->allFiles());

        Settings::put(['media.optimize' => false]);
        $plain = $service->store($file = $this->photo(2000, 1000), 'asl.jpg');
        $this->assertSame([2000, [], filesize($file)], [$plain->width, $plain->variants, $plain->size]);
    }

    public function test_lazy_loading_follows_the_settings(): void
    {
        $user = $this->user();
        $this->write($user, ['title' => 'Xarita', 'blocks' => [
            ['type' => 'text', 'data' => ['html' => '<p><img src="/uploads/a.jpg" alt="a"></p>']],
            ['type' => 'video', 'data' => ['url' => 'https://youtu.be/abcdefghijk', 'title' => 'Video']],
            ['type' => 'map', 'data' => ['url' => 'https://www.google.com/maps/embed?pb=1', 'title' => 'Ofis']],
        ]]);

        $html = $this->get('/xarita')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<img src="/uploads/a.jpg"[^>]*loading="lazy"~', $html);
        $this->assertSame(2, preg_match_all('~<iframe[^>]*loading="lazy"~', $html));

        Settings::put(['media.lazy' => false, 'perf.lazy_iframes' => false]);
        $html = $this->get('/xarita')->getContent();
        $this->assertDoesNotMatchRegularExpression('~<(?:img|iframe)[^>]*loading="lazy"~', $html);
        $this->assertSame('<img src="a" fetchpriority="high">', LazyLoad::content('<img src="a" fetchpriority="high">'));
    }

    public function test_map_accepts_only_known_services(): void
    {
        $this->assertSame('https://www.google.com/maps/embed?pb=1&x=2', MapEmbed::url('<iframe src="https://www.google.com/maps/embed?pb=1&amp;x=2" width="600"></iframe>'));
        $this->assertSame('https://yandex.uz/map-widget/v1/?um=1', MapEmbed::url('https://yandex.uz/map-widget/v1/?um=1'));
        foreach (['https://evil.example/maps/embed?pb=1', 'javascript:alert(1)', 'https://www.google.com.evil.example/maps/embed?x', '', null] as $bad) {
            $this->assertNull(MapEmbed::url($bad), (string) $bad);
        }
    }

    public function test_media_page_switches_between_grid_and_list(): void
    {
        $this->actingAs($this->user());
        Media::create(['name' => 'a.pdf', 'path' => '2027/01/a.pdf', 'mime' => 'application/pdf', 'size' => 2048]);

        Livewire::test(ManageMedia::class)->assertSet('mode', 'grid')->assertTableColumnDoesNotExist('created_at')
            ->callAction('list')->assertSet('mode', 'list')->assertTableColumnExists('created_at')->assertSee('a.pdf');
        $this->assertSame('list', cookie()->queued('cms_media_view')?->getValue());
        Livewire::withCookies(['cms_media_view' => 'list'])->test(ManageMedia::class)->assertSet('mode', 'list');
    }

    public function test_media_settings_are_validated_and_saved(): void
    {
        $this->actingAs($this->user());
        $page = Livewire::test(SiteSettings::class)->assertSet('data.media__small', 480)->assertSet('data.media__lazy', true);
        $page->fillForm(['media__small' => 900, 'media__medium' => 800])->call('save')->assertHasFormErrors(['media__medium']);
        $page->fillForm(['media__small' => 320, 'media__medium' => 800, 'media__quality' => 70, 'perf__lazy_iframes' => false])->call('save')->assertHasNoFormErrors();

        $this->assertSame([320, 800, 1600], MediaService::widths());
        $this->assertEquals([70, false], [Settings::get('media.quality'), Settings::get('perf.lazy_iframes')]);
    }
}
