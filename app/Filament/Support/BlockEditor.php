<?php

namespace App\Filament\Support;

use App\Cms\Content\BlockDocument;
use App\Cms\Content\Blocks;
use App\Cms\Content\EditorRenderer;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\Actions\CustomBlockAction;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\StateCasts\RichEditorStateCast;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Collection;
use Livewire\Attributes\Renderless;
use Tiptap\Editor;

/**
 * Matn va bloklar bitta muharrirda. Formaga bloklar ro'yxati kiradi va chiqadi, ochiq turganda holat bitta hujjat bo'ladi.
 * Brauzerdagi qismi: public/cms/admin.js (cmsEditor) va public/cms/editor-colors.js.
 */
class BlockEditor extends RichEditor
{
    public function getDefaultStateCasts(): array
    {
        return [
            ...array_filter(parent::getDefaultStateCasts(), fn ($cast) => ! $cast instanceof RichEditorStateCast),
            new BlockEditorCast,
        ];
    }

    public function callAfterStateUpdated(bool $shouldBubbleToParents = true): static
    {
        if (! BlockDocument::is($state = $this->getRawState())) {
            $this->rawState((new BlockEditorCast)->set($state));
        }

        return parent::callAfterStateUpdated($shouldBubbleToParents);
    }

    public function getTipTapEditor(): Editor
    {
        return app(Editor::class, ['configuration' => EditorRenderer::make()->getTipTapPhpConfiguration()]);
    }

    public function getTipTapJsExtensions(): array
    {
        return ['/cms/editor-colors.js?v='.config('cms.version').'-'.@filemtime(public_path('cms/editor-colors.js'))];
    }

    public function getDefaultActions(): array
    {
        return $this->isDisabled() ? [] : [
            ...array_filter(parent::getDefaultActions(), fn (Action $action) => $action->getName() !== CustomBlockAction::NAME),
            static::blockAction(),
        ];
    }

    #[Exposed]
    #[Renderless]
    public function getCustomBlockPreviewsForJs(array $customBlocks = []): array
    {
        $blocks = array_filter($customBlocks, fn ($block) => is_array($block) && is_string($block['id'] ?? null) && is_array($block['config'] ?? null) && is_int($block['key'] ?? null));
        $media = Blocks::media(array_column($blocks, 'config'));

        return array_values(array_map(fn (array $block) => ['key' => $block['key'], ...static::look($block['id'], $block['config'], $media)], $blocks));
    }

    /** Blokning muharrirdagi ko'rinishi. @return array{label: string, preview: string, shouldApplyProseStylingToPreview: bool} */
    public static function look(string $type, array $data, ?Collection $media = null): array
    {
        return [
            'label' => BlockForms::label($type),
            'preview' => base64_encode(trim(view('filament.block-preview', ['type' => $type, 'data' => $data, 'media' => $media ?? Blocks::media($data)])->render())),
            'shouldApplyProseStylingToPreview' => false,
        ];
    }

    /**
     * Blok oynasi: qo'yish va tahrirlash. Argumentlar: id (tur), config (ma'lumot), at (hujjatdagi joyi yoki almashtiriladigan bo'sh satr), mode.
     */
    private static function blockAction(): Action
    {
        $type = fn (array $arguments) => (string) ($arguments['id'] ?? '');

        return Action::make(CustomBlockAction::NAME)
            ->modalHeading(fn (array $arguments) => BlockForms::label($type($arguments)))
            ->modalWidth('3xl')->stickyModalHeader()->stickyModalFooter()
            ->modalSubmitActionLabel(fn (array $arguments) => ($arguments['mode'] ?? '') === 'edit' ? __('Tayyor') : __('Qo\'shish'))
            ->fillForm(fn (array $arguments) => $arguments['config'] ?? null)
            ->schema(fn (array $arguments) => BlockForms::schema($type($arguments)))
            ->action(function (array $arguments, array $data, BlockEditor $component) use ($type) {
                $id = $type($arguments);
                $at = $arguments['at'] ?? null;
                $edit = ($arguments['mode'] ?? '') === 'edit';
                if (! BlockForms::has($id) || $at === null) {
                    return;
                }
                if (! $edit && BlockForms::isSingle($id) && in_array($id, array_column(BlockDocument::toBlocks((array) $component->getRawState()), 'type'), true)) {
                    Notification::make()->warning()->title(__('Bu blok sahifada bitta bo\'ladi'))->send();

                    return;
                }
                // Formada yo'q, lekin yozuvda bor maydon (masalan, API orqali yozilgani) saqlanib qoladi.
                $data = [...(array) ($arguments['config'] ?? []), ...$data];
                $attrs = ['id' => $id, 'config' => $data, ...static::look($id, $data)];
                $component->runCommands($edit
                    ? [EditorCommand::make('setNodeSelection', [(int) $at]), EditorCommand::make('updateAttributes', ['customBlock', $attrs])]
                    : [EditorCommand::make('insertContentAt', [is_array($at) ? ['from' => (int) ($at['from'] ?? 0), 'to' => (int) ($at['to'] ?? 0)] : (int) $at, ['type' => 'customBlock', 'attrs' => $attrs]])]);
            });
    }
}
