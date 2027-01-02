<?php

namespace App\Filament\Support;

use App\Cms\Media\MediaService;
use App\Models\Media;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Media kutubxonasidan tanlash yoki shu joyning o'zida yangi fayl yuklash. */
class MediaSelect extends Select
{
    protected bool $imagesOnly = true;

    public function anyFile(): static
    {
        $this->imagesOnly = false;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $query = fn () => Media::query()->when($this->imagesOnly, fn ($q) => $q->where('mime', 'like', 'image/%'))->latest('id');
        $label = fn (Media $m) => '<span class="cms-media-opt">'.($m->isImage() ? '<img src="'.e($m->thumb()).'" alt="">' : '').'<span>'.e($m->name).'</span></span>';

        $this->allowHtml()->searchable()->native(false)
            ->options(fn () => $query()->limit(30)->get()->mapWithKeys(fn ($m) => [$m->id => $label($m)])->all())
            ->getSearchResultsUsing(fn (string $search) => $query()->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')->limit(30)->get()->mapWithKeys(fn ($m) => [$m->id => $label($m)])->all())
            ->getOptionLabelUsing(fn ($value) => ($m = Media::find($value)) ? $label($m) : null)
            ->getOptionLabelsUsing(fn (array $values) => Media::whereIn('id', $values)->get()->mapWithKeys(fn ($m) => [$m->id => $label($m)])->all())
            ->placeholder('Tanlang yoki + orqali yuklang')
            ->createOptionForm(Gate::allows('create', Media::class) ? [
                static::upload('file')->required(),
            ] : null)
            ->createOptionUsing(fn (array $data) => static::save($data['file'])?->id);
    }

    public static function upload(string $name): FileUpload
    {
        return FileUpload::make($name)->label('Fayl')->storeFiles(false)
            ->acceptedFileTypes(array_keys(MediaService::TYPES))
            ->maxSize((int) (min(MediaService::bytes((string) ini_get('upload_max_filesize')) ?: PHP_INT_MAX, MediaService::bytes((string) ini_get('post_max_size')) ?: PHP_INT_MAX) / 1024))
            ->helperText('Hosting limiti: '.ini_get('upload_max_filesize'));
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
}
