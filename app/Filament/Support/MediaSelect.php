<?php

namespace App\Filament\Support;

use App\Cms\Media\MediaService;
use App\Filament\Resources\Media\MediaResource;
use App\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\ModalTableSelect;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/** Rasm maydoni: tanlov media kutubxonasi oynasida qilinadi, yangi fayl ham shu oynada yuklanadi. */
class MediaSelect extends ModalTableSelect
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->tableConfiguration(MediaPickerTable::class)
            ->getOptionLabelUsing(fn ($value) => Media::find($value)?->name)
            ->getOptionLabelsUsing(fn (array $values) => Media::whereIn('id', $values)->pluck('name', 'id')->all())
            ->selectAction(fn (Action $action, MediaSelect $component) => static::window($action)
                ->label(fn () => blank($component->getState()) ? ($component->isMultiple() ? __('Rasmlarni tanlash') : __('Rasm tanlash')) : ($component->isMultiple() ? __('Tanlovni o\'zgartirish') : __('Almashtirish')))
                ->button()->color('gray')->icon(Heroicon::OutlinedPhoto)->iconPosition('before')
                ->schema(static::browser('selection', $component->isMultiple())))
            ->registerActions([
                fn (MediaSelect $component) => Action::make('detach')->label(__('Olib tashlash'))->icon(Heroicon::XMark)->iconButton()->color('gray')
                    ->visible(! $component->isDisabled())
                    ->action(function (array $arguments) use ($component) {
                        $state = $component->isMultiple()
                            ? array_values(array_filter((array) $component->getState(), fn ($id) => (string) $id !== (string) ($arguments['id'] ?? '')))
                            : null;
                        $component->state($state)->callAfterStateUpdated();
                    }),
            ]);
    }

    /** Kutubxona oynasining umumiy ko'rinishi. */
    public static function window(Action $action): Action
    {
        return $action->modalHeading(__('Media kutubxonasi'))->slideOver(false)->modalWidth('7xl')->modalSubmitActionLabel(__('Tanlash'))
            ->stickyModalHeader()->stickyModalFooter()->extraModalWindowAttributes(['class' => 'cms-picker']);
    }

    /** Oyna ichi: yuklash tugmasi va rasmlar jadvali. @return list<Component> */
    public static function browser(string $name, bool $multiple = false, bool $required = false): array
    {
        return [
            Hidden::make('uploads')->default(0)->dehydrated(false),
            Actions::make([
                Action::make('upload')->label(__('Fayl yuklash'))->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                    ->visible(fn () => auth()->user()->can('create', Media::class))
                    ->modalHeading(__('Fayl yuklash'))->modalWidth('lg')->modalSubmitActionLabel(__('Yuklash'))
                    ->schema(static::uploadForm($multiple ? 20 : 1, imagesOnly: true))
                    ->action(function (array $data, Get $get, Set $set) use ($name, $multiple) {
                        if ($ids = array_map(fn (Media $m) => (string) $m->id, static::saveAll($data))) {
                            $set($name, $multiple ? array_values(array_unique([...array_map(strval(...), (array) $get($name)), ...$ids])) : $ids[0]);
                            $set('uploads', (int) $get('uploads') + 1);
                        }
                    }),
            ])->key('media-upload'),
            MediaTable::make($name)->hiddenLabel()->label(__('Rasmlar'))->validationAttribute(__('Rasm'))->multiple($multiple)->tableConfiguration(MediaPickerTable::class)
                ->required($required)->validationMessages(['required' => __('Rasmni tanlang.')]),
        ];
    }

    /** @return list<Component> */
    public static function uploadForm(int $max = 20, bool $imagesOnly = false): array
    {
        return [
            static::upload('files', $imagesOnly)->multiple()->maxFiles($max)->required(),
            Select::make('folder_id')->label(__('Papka'))->options(fn () => MediaResource::folders())->placeholder(__('Papkasiz'))->visible(fn () => MediaResource::folders() !== []),
        ];
    }

    /** @param array<string, mixed> $data @return list<Media> */
    public static function saveAll(array $data): array
    {
        $folder = ($data['folder_id'] ?? null) ? (int) $data['folder_id'] : null;
        $saved = array_values(array_filter(array_map(fn ($file) => static::save($file, $folder), $data['files'])));
        $saved && Notification::make()->success()->title(__(':value ta fayl yuklandi', ['value' => count($saved)]))
            ->body(array_filter($saved, fn (Media $m) => $m->isImage()) ? __('Alt matnini Media bo\'limida yozing.') : null)->send();

        return $saved;
    }

    public static function upload(string $name, bool $imagesOnly = false): FileUpload
    {
        $types = array_filter(MediaService::TYPES, fn (string $mime) => ! $imagesOnly || str_starts_with($mime, 'image/'), ARRAY_FILTER_USE_KEY);

        return FileUpload::make($name)->label($imagesOnly ? __('Rasm') : __('Fayllar'))->storeFiles(false)->imagePreviewHeight('110')
            ->acceptedFileTypes(array_keys($types))
            ->validationMessages(['mimetypes' => __('Bu fayl turi qabul qilinmaydi.')])
            ->maxSize((int) (min(MediaService::bytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX, MediaService::bytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX) / 1024))
            ->helperText(__(':value. Ko\'pi bilan :value2', ['value' => strtoupper(implode(', ', $types)), 'value2' => ini_get('upload_max_filesize')]));
    }

    public static function save(mixed $file, ?int $folder = null): ?Media
    {
        try {
            $media = app(MediaService::class)->store($file->getRealPath(), $file->getClientOriginalName(), $folder);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($file->getClientOriginalName())->body($e->getMessage())->send();

            return null;
        }
        if ($media->note) {
            Notification::make()->warning()->title($media->name)->body($media->note)->send();
        }

        return $media;
    }

    public function toEmbeddedHtml(): string
    {
        $ids = array_filter((array) $this->getState());
        $found = $ids ? Media::whereIn('id', $ids)->get()->keyBy('id') : collect();
        $html = '';
        foreach ($ids as $id) {
            $media = $found->get($id);
            $detach = $this->isDisabled() ? '' : $this->getAction('detach')(['id' => $id])->toHtml();
            $html .= '<li>'.($media ? '<img src="'.e($media->isImage() ? $media->thumb() : '/cms/file.svg').'" alt=""><span>'.e($media->name).'</span>' : '<span>'.e(__('Fayl o\'chirilgan')).'</span>').$detach.'</li>';
        }
        $id = $this->getId();
        $described = $this->getAccessibilityAttributes()['aria-describedby'] ?? null;

        return $this->wrapEmbeddedHtml(new HtmlString(
            '<div class="cms-media'.($this->isMultiple() ? ' is-many' : '').'" role="group" id="'.e($id).'" aria-labelledby="'.e($id).'-label"'.($described ? ' aria-describedby="'.e($described).'"' : '').'>'
            .($html ? '<ul>'.$html.'</ul>' : '').($this->isDisabled() ? ($html ? '' : '<span class="cms-note">'.e(__('Tanlanmagan')).'</span>') : $this->getAction('select')->toHtml()).'</div>'
        ), labelTag: 'div');
    }
}
