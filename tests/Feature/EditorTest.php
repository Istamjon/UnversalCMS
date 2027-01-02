<?php

namespace Tests\Feature;

use App\Cms\Languages;
use App\Enums\EntryType;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class EditorTest extends TestCase
{
    private function editor(array $blocks, string $status = 'draft'): Testable
    {
        $user = $this->user();
        $this->actingAs($user);
        $t = $this->write($user, ['status' => $status, 'blocks' => $blocks]);

        return Livewire::withQueryParams(['lang' => 'uz'])->test(EditPage::class, ['record' => $t->entry_id]);
    }

    private function split(Testable $page, int $index, string $block): Testable
    {
        return $page->call('mountAction', 'split', ['item' => array_key_first($page->get('data.blocks')), 'index' => $index, 'block' => $block], ['schemaComponent' => 'form.blocks']);
    }

    public function test_block_is_inserted_at_the_empty_line_of_a_text(): void
    {
        $page = $this->editor([['type' => 'text', 'data' => ['html' => '<p>Oldingi</p><p></p><p>Keyingi</p>']]]);
        $this->split($page, 1, 'quote');

        $blocks = array_values($page->get('data.blocks'));
        $this->assertSame(['text', 'quote', 'text'], array_column($blocks, 'type'));

        $key = array_keys($page->get('data.blocks'))[1];
        $page->set("data.blocks.{$key}.data.text", 'Iqtibos')->call('save')->assertHasNoFormErrors();

        $saved = EntryTranslation::firstOrFail()->blocks;
        $this->assertStringContainsString('Oldingi', $saved[0]['data']['html']);
        $this->assertStringNotContainsString('Keyingi', $saved[0]['data']['html']);
        $this->assertSame('Iqtibos', $saved[1]['data']['text']);
        $this->assertStringContainsString('Keyingi', $saved[2]['data']['html']);
    }

    public function test_insert_ignores_unknown_and_repeated_single_blocks(): void
    {
        $page = $this->editor([
            ['type' => 'text', 'data' => ['html' => '<p>Matn</p><p></p>']],
            ['type' => 'contact_form', 'data' => ['title' => 'Aloqa']],
        ]);
        $this->split($page, 1, 'contact_form');
        $this->split($page, 1, 'yoq');

        $this->assertSame(['text', 'contact_form'], array_column(array_values($page->get('data.blocks')), 'type'));
    }

    public function test_save_menu_changes_the_status(): void
    {
        $page = $this->editor([]);
        $page->call('mountAction', 'publish', [], ['schemaComponent' => 'form.editor-actions']);
        $this->assertSame('published', EntryTranslation::firstOrFail()->status->value);

        $page->call('mountAction', 'unpublish', [], ['schemaComponent' => 'form.editor-actions']);
        $this->assertSame('draft', EntryTranslation::firstOrFail()->status->value);
    }

    public function test_failed_publish_keeps_the_previous_status(): void
    {
        $page = $this->editor([]);
        $page->fillForm(['title' => ''])->call('mountAction', 'publish', [], ['schemaComponent' => 'form.editor-actions'])->assertHasFormErrors(['title']);

        $this->assertSame('draft', EntryTranslation::firstOrFail()->status->value);
        $this->assertSame('draft', $page->get('data.status'));
    }

    public function test_author_cannot_publish_from_the_save_menu(): void
    {
        $author = $this->user('author');
        $this->actingAs($author);
        $t = $this->write($author, ['status' => 'draft']);
        $page = Livewire::withQueryParams(['lang' => 'uz'])->test(EditPage::class, ['record' => $t->entry_id])->assertDontSee('Saqlash va nashr qilish');
        rescue(fn () => $page->call('mountAction', 'publish', [], ['schemaComponent' => 'form.editor-actions']), report: false);

        $this->assertSame('draft', $t->refresh()->status->value);
    }

    public function test_create_and_publish(): void
    {
        $this->actingAs($this->user());
        Livewire::test(CreatePage::class)->fillForm(['title' => 'Yangi sahifa'])
            ->call('mountAction', 'publish', [], ['schemaComponent' => 'form.editor-actions'])->assertHasNoFormErrors();

        $t = EntryTranslation::firstOrFail();
        $this->assertSame(['yangi-sahifa', 'published', EntryType::Page], [$t->slug, $t->status->value, $t->type]);
    }

    public function test_global_search_finds_any_language_and_skips_trash(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->write($user, ['title' => 'Narxlar']);
        $gone = $this->write($user, ['title' => 'Narxlar eski']);
        Entry::findOrFail($gone->entry_id)->delete();

        $this->assertCount(1, PageResource::getGlobalSearchResults('narxlar'));
    }

    public function test_languages_are_shown_as_flags(): void
    {
        $this->assertSame('/cms/flags/gb.svg', Languages::flag('en'));
        $this->assertStringContainsString('alt="', Languages::mark('uz')->toHtml());

        // Bayroq fayli yo'q til va asosiysi bilan bir xil bayroqli til kod bilan ko'rinadi
        $this->assertNull(Languages::flag('de'));
        $this->assertNull(Languages::flag('uz-cyrl'));
        $this->assertStringContainsString('>DE</abbr>', Languages::mark('de')->toHtml());

        $this->editor([])->assertSee('/cms/flags/uz.svg', false);
        $this->get('/')->assertOk()->assertSee('/cms/flags/gb.svg', false);
    }

    public function test_dashboard_and_list_tabs_show_counts(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $draft = $this->write($user, ['title' => 'Qoralama yozuv', 'status' => 'draft']);
        $live = $this->write($user, ['title' => 'Ochiq yozuv', 'slug' => 'ochiq-yozuv', 'status' => 'published']);

        $this->get('/admin')->assertOk()->assertSee('Qoralama yozuv')->assertSee('Tarjima kutmoqda');

        app()->setLocale('uz');
        $this->assertSame('1 daqiqa avval', now()->subMinute()->diffForHumans());

        $list = Livewire::test(ListPages::class);
        $tabs = $list->instance()->getCachedTabs();
        $this->assertSame([2, 1, 1, 0, 0], array_values(array_map(fn ($tab) => (int) $tab->getBadge(), $tabs)));
        $list->set('activeTab', 'published')->assertCanSeeTableRecords([$live->entry])->assertCanNotSeeTableRecords([$draft->entry]);
    }
}
