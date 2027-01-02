<?php

namespace Tests\Feature;

use App\Cms\Content\Autosave;
use App\Cms\Languages;
use App\Enums\EntryType;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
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

    /** Blok oynasini to'ldirib yuboradi va muharrirga ketgan buyruqlarni qaytaradi. */
    private function block(Testable $page, array $arguments, array $data): array
    {
        $page->callAction(TestAction::make('customBlock')->schemaComponent('blocks')->arguments($arguments), $data)->assertHasNoActionErrors();
        $sent = collect($page->effects['dispatches'] ?? [])->firstWhere('name', 'run-rich-editor-commands');

        return $sent['params']['commands'] ?? [];
    }

    private function editorTypes(Testable $page): array
    {
        return array_column($page->get('data.blocks')['content'], 'type');
    }

    public function test_text_and_blocks_open_in_one_editor_and_are_saved_back_as_blocks(): void
    {
        $blocks = [
            ['type' => 'hero', 'data' => ['title' => 'Salom', 'text' => 'Kirish']],
            ['type' => 'text', 'data' => ['html' => '<h2>Bo\'lim</h2><p>Oldingi</p><p></p><p>Keyingi</p>']],
            ['type' => 'entries', 'data' => ['title' => 'Blog', 'type' => 'post', 'limit' => 3]],
            ['type' => 'eski_blok', 'data' => ['x' => ['y' => 1]]],
        ];
        $page = $this->editor($blocks);
        $before = EntryTranslation::firstOrFail()->blocks;

        // Blokdan oldin, keyin va ikki blok orasida yozish uchun satr bor.
        $this->assertSame(['paragraph', 'customBlock', 'heading', 'paragraph', 'paragraph', 'paragraph', 'customBlock', 'paragraph', 'customBlock', 'paragraph'], $this->editorTypes($page));
        $this->assertStringContainsString('Salom', base64_decode($page->get('data.blocks')['content'][1]['attrs']['preview']));

        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame(['hero', 'text', 'entries', 'eski_blok'], array_column(EntryTranslation::firstOrFail()->blocks, 'type'));
        $saved = EntryTranslation::firstOrFail()->blocks;
        foreach ([0, 2, 3] as $i) {
            $this->assertSame($before[$i], $saved[$i]);
        }
        $this->assertStringContainsString('Oldingi', $saved[1]['data']['html']);

        // Qayta ochib saqlash hech narsani o'zgartirmaydi.
        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame($saved, EntryTranslation::firstOrFail()->blocks);
    }

    public function test_block_is_inserted_into_the_text_and_edited(): void
    {
        $page = $this->editor([['type' => 'text', 'data' => ['html' => '<p>Oldingi</p><p></p><p>Keyingi</p>']]]);

        [$insert] = $this->block($page, ['id' => 'quote', 'mode' => 'insert', 'at' => ['from' => 9, 'to' => 11]], ['text' => 'Iqtibos']);
        $this->assertSame(['insertContentAt', ['from' => 9, 'to' => 11]], [$insert['name'], $insert['arguments'][0]]);

        $doc = $page->get('data.blocks');
        array_splice($doc['content'], 1, 1, [$insert['arguments'][1]]);
        $page->set('data.blocks', $doc)->call('save')->assertHasNoFormErrors();
        $saved = EntryTranslation::firstOrFail()->blocks;
        $this->assertSame(['text', 'quote', 'text'], array_column($saved, 'type'));
        $this->assertStringContainsString('Oldingi', $saved[0]['data']['html']);
        $this->assertSame('Iqtibos', $saved[1]['data']['text']);
        $this->assertStringContainsString('Keyingi', $saved[2]['data']['html']);

        // Formada yo'q maydon tahrirdan keyin ham turadi.
        $edit = $this->block($page, ['id' => 'quote', 'mode' => 'edit', 'at' => 9, 'config' => $saved[1]['data'] + ['source' => 'api']], ['text' => 'Yangi']);
        $this->assertSame(['setNodeSelection', 'updateAttributes'], array_column($edit, 'name'));
        $this->assertSame(['Yangi', 'api'], [$edit[1]['arguments'][1]['config']['text'], $edit[1]['arguments'][1]['config']['source']]);
    }

    public function test_block_without_required_fields_unknown_or_repeated_is_not_inserted(): void
    {
        $page = $this->editor([
            ['type' => 'text', 'data' => ['html' => '<p>Matn</p><p></p>']],
            ['type' => 'contact_form', 'data' => ['title' => 'Aloqa']],
        ]);
        $this->assertSame([], $this->block($page, ['id' => 'contact_form', 'mode' => 'insert', 'at' => 0], []));
        $this->assertSame([], $this->block($page, ['id' => 'yoq', 'mode' => 'insert', 'at' => 0], []));
        $page->callAction(TestAction::make('customBlock')->schemaComponent('blocks')->arguments(['id' => 'quote', 'mode' => 'insert', 'at' => 0]), [])->assertHasActionErrors(['text']);
    }

    public function test_block_dropped_inside_a_list_or_quote_is_not_lost(): void
    {
        $line = fn (string $text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
        $page = $this->editor([]);
        $page->set('data.blocks', ['type' => 'doc', 'content' => [
            ['type' => 'blockquote', 'content' => [$line('Ichida'), ['type' => 'customBlock', 'attrs' => ['id' => 'cta', 'config' => ['title' => 'Yozing']]]]],
            $line('Oxiri'),
        ]])->call('save')->assertHasNoFormErrors();

        $saved = EntryTranslation::firstOrFail()->blocks;
        $this->assertSame(['text', 'cta', 'text'], array_column($saved, 'type'));
        $this->assertSame('Yozing', $saved[1]['data']['title']);
        $this->assertStringContainsString('<blockquote><p>Ichida</p></blockquote>', $saved[0]['data']['html']);
    }

    public function test_draft_saved_by_the_previous_editor_can_be_restored(): void
    {
        Storage::fake('local');
        $page = $this->editor([['type' => 'text', 'data' => ['html' => '<p>Nashrdagi</p>']]]);
        $t = EntryTranslation::firstOrFail();
        Autosave::put(auth()->id(), EntryType::Page, $t->entry_id, 'uz', ['title' => 'Qoralama', 'blocks' => [
            'a1' => ['type' => 'text', 'data' => ['html' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Eski ko\'rinishdagi matn']]]]]]],
            'b2' => ['type' => 'quote', 'data' => ['text' => 'Iqtibos']],
        ]]);

        Livewire::withQueryParams(['lang' => 'uz'])->test(EditPage::class, ['record' => $t->entry_id])->call('restoreDraft')->call('save')->assertHasNoFormErrors();
        $saved = $t->fresh()->blocks;
        $this->assertSame(['text', 'quote'], array_column($saved, 'type'));
        $this->assertStringContainsString('Eski ko', $saved[0]['data']['html']);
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
