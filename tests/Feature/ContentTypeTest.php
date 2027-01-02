<?php

namespace Tests\Feature;

use App\Cms\Content\Fields;
use App\Cms\Media\MediaUsage;
use App\Cms\Settings;
use App\Enums\EntryType;
use App\Filament\Pages\ContentTypes;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Pages\CreateJob;
use App\Filament\Resources\Jobs\Pages\EditJob;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\ApiKey;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Form;
use App\Models\Media;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ContentTypeTest extends TestCase
{
    private function on(string ...$types): void
    {
        Settings::put(['content.types' => $types]);
    }

    public function test_optional_sections_stay_hidden_until_switched_on(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        $this->assertSame(['page', 'post'], array_column(EntryType::active(), 'value'));
        $this->assertFalse(JobResource::canAccess());
        $this->get('/admin')->assertOk()->assertDontSee('Vakansiyalar');

        Livewire::test(ContentTypes::class)->fillForm(['on' => ['vacancy' => true]])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(JobResource::canAccess());
        $this->get('/admin')->assertOk()->assertSee('Vakansiyalar')->assertDontSee('Keys-stadilar');
        $this->write($admin, ['title' => 'Dasturchi'], type: 'vacancy');
        $this->get('/careers/dasturchi')->assertOk();
        $this->get('/sitemap-vacancy-1.xml')->assertOk();
        Menu::create(['name' => 'header', 'location' => 'header', 'items' => [['kind' => 'archive', 'archive' => 'vacancy', 'label' => []]]]);
        $this->get('/careers')->assertOk()->assertSee('<a href="/careers"', false);

        // O'chirilsa yozuv saqlanadi, lekin hech qayerda ko'rinmaydi
        $this->on();
        foreach (['/careers', '/careers/dasturchi', '/sitemap-vacancy-1.xml'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/yoq')->assertNotFound()->assertDontSee('/careers');
        $this->assertSame(1, EntryTranslation::where('type', 'vacancy')->count());
    }

    public function test_job_page_shows_terms_and_closes_after_the_deadline(): void
    {
        $this->on('vacancy');
        $admin = $this->user();
        $form = Form::query()->firstOrFail();
        $deadline = now()->addDays(3)->inSiteTime()->toDateString();
        $t = $this->write($admin, ['title' => 'Dizayner', 'fields' => ['location' => 'Toshkent'], 'blocks' => [['type' => 'text', 'data' => ['html' => '<p>Ish haqida</p>']]]], type: 'vacancy', shared: ['meta' => [
            'employment' => 'full_time', 'country' => 'UZ', 'salary_min' => '5000000', 'salary_max' => '8000000', 'currency' => 'UZS', 'deadline' => $deadline, 'form_id' => $form->id, 'yot' => '<script>',
        ]]);
        $this->assertArrayNotHasKey('yot', $t->entry->meta);

        $page = $this->get('/careers/dizayner')->assertOk()->assertSee('5 000 000 - 8 000 000 UZS')->assertSee('Toshkent')->assertSee('id="apply"', false)->getContent();
        $this->assertStringContainsString('"@type":"JobPosting"', str_replace(': ', ':', $page));
        $this->assertStringContainsString('"validThrough":"'.$deadline.'T23:59:59+05:00"', str_replace(': ', ':', $page));
        $this->get('/careers')->assertSee('Dizayner');

        $this->travel(5)->days();
        $this->get('/careers/dizayner')->assertOk()->assertSee('Bu vakansiya yopilgan')->assertDontSee('JobPosting')->assertDontSee('id="apply"', false);
        $this->get('/careers')->assertOk()->assertDontSee('Dizayner')->assertSee('Hozircha ochiq vakansiya')->assertSee('noindex');
    }

    public function test_page_that_already_uses_the_address_keeps_it(): void
    {
        $admin = $this->user();
        $page = $this->write($admin, ['title' => 'Bizning jamoa', 'slug' => 'vaqtincha']);
        DB::table('entry_translations')->where('id', $page->id)->update(['slug' => 'careers']); // bo'lim qo'shilmasidan oldin yozilgan
        $this->write($admin, ['title' => 'Ichki', 'slug' => 'ichki'], shared: ['parent_id' => $page->entry_id]);
        $this->on('vacancy');
        $this->write($admin, ['title' => 'Dasturchi'], type: 'vacancy');

        $this->get('/careers')->assertOk()->assertSee('<h1>Bizning jamoa</h1>', false);
        $this->get('/careers/ichki')->assertOk()->assertSee('Ichki');
        $this->get('/careers/dasturchi')->assertOk();
        $this->assertSame('careers', $this->write($admin, ['title' => 'Bizning jamoa', 'slug' => 'careers'], $page->entry)->slug);
        $this->assertSame('careers-2', $this->write($admin, ['title' => 'Yangi', 'slug' => 'careers'], locale: 'ru')->slug);
    }

    public function test_custom_fields_are_kept_by_key_and_shown_by_language(): void
    {
        $admin = $this->user();
        $this->actingAs($admin);
        Fields::define(EntryType::Post, [
            ['label' => ['uz' => 'Manba', 'ru' => 'Источник'], 'type' => 'text', 'translatable' => true],
            ['label' => ['uz' => 'Havolasi'], 'type' => 'url'],
            ['label' => ['uz' => 'Ichki raqam'], 'type' => 'number', 'show' => false],
            ['label' => ['uz' => 'Rasmi'], 'type' => 'media'],
        ]);
        $media = Media::create(['path' => 'a.pdf', 'name' => 'Hisobot', 'mime' => 'application/pdf', 'size' => 1]);
        $t = $this->write($admin, ['title' => 'Xabar', 'slug' => 'xabar', 'fields' => ['f_manba' => 'Gazeta']], type: 'post',
            shared: ['meta' => ['f_havolasi' => 'javascript:alert(1)', 'f_ichki_raqam' => '42', 'f_rasmi' => $media->id]]);
        $this->write($admin, ['title' => 'Новость', 'slug' => 'novost', 'fields' => ['f_manba' => 'Газета']], $t->entry, 'ru');

        $this->get('/blog/xabar')->assertOk()->assertSeeInOrder(['Manba', 'Gazeta'])->assertSee('Hisobot')->assertDontSee('alert(1)')->assertDontSee('Ichki raqam');
        $this->get('/ru/blog/novost')->assertOk()->assertSeeInOrder(['Источник', 'Газета']);
        $this->assertSame(1, MediaUsage::entries($media));
        $this->assertSame(['f_manba', 'f_ichki_raqam', 'f_rasmi'], array_column(Fields::show($t->fresh('entry'), true), 'key'));

        // Nomi o'zgarsa ham kalit o'sha, o'chirilgan kalit boshqa maydonga berilmaydi
        $own = Fields::custom(EntryType::Post);
        $own[0]['label']['uz'] = 'Kimdan';
        Fields::define(EntryType::Post, [$own[0]]);
        Fields::define(EntryType::Post, [$own[0], ['label' => ['uz' => 'Ichki raqam'], 'type' => 'text']]);
        $this->assertSame(['f_manba', 'f_ichki_raqam_2'], array_column(Fields::custom(EntryType::Post), 'key'));
        $this->get('/blog/xabar')->assertSeeInOrder(['Kimdan', 'Gazeta']);

        Livewire::test(EditPost::class, ['record' => $t->entry_id])->assertFormSet(['fields.f_manba' => 'Gazeta'])->fillForm(['fields.f_manba' => 'Jurnal'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Jurnal', $t->fresh()->fields['f_manba']);
        $this->assertSame(42, Entry::find($t->entry_id)->meta['f_ichki_raqam']);
        $this->assertSame('Gazeta', $t->revisions()->oldest('id')->reorder('id')->first()->data['fields']['f_manba']);
    }

    public function test_job_is_written_in_the_panel_and_read_over_api(): void
    {
        $this->on('vacancy', 'case');
        $this->actingAs($this->user());
        Livewire::test(CreateJob::class)->fillForm(['title' => 'Menejer', 'status' => 'published', 'meta.salary_min' => 100, 'meta.salary_max' => 50])->call('create')->assertHasFormErrors(['meta.salary_max']);
        Livewire::test(CreateJob::class)->fillForm(['title' => 'Menejer', 'status' => 'published', 'meta.employment' => 'part_time', 'fields.location' => 'Buxoro'])->call('create')->assertHasNoFormErrors();
        $t = EntryTranslation::where('slug', 'menejer')->firstOrFail();
        $this->assertSame('Buxoro', $t->fields['location']);
        Livewire::test(EditJob::class, ['record' => $t->entry_id])->assertFormSet(['meta.employment' => 'part_time', 'fields.location' => 'Buxoro']);

        $key = ApiKey::issue('sinov')[1];
        $this->getJson('/api/v1/entries/vacancy/menejer', ['X-Api-Key' => $key])->assertOk()->assertJsonPath('data.fields.0.key', 'employment')->assertJsonPath('data.expired', false);
    }

    public function test_case_result_has_a_translated_heading(): void
    {
        $this->on('case');
        $this->write($this->user(), ['title' => 'Ofis', 'slug' => 'ofis', 'fields' => ['result' => 'Muddatidan oldin']], type: 'case');
        $this->get('/cases/ofis')->assertOk()->assertSeeInOrder(['<h2>Natija</h2>', 'Muddatidan oldin'], false)->assertDontSee('site.fields');
    }
}
