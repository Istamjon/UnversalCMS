<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Cms\Content\PreviewToken;
use App\Cms\Content\Urls;
use App\Cms\Languages;
use App\Cms\Seo\SeoAuditor;
use App\Cms\Seo\SeoResolver;
use App\Models\EntryTranslation;
use App\Models\Revision;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

abstract class EditEntry extends EditRecord
{
    use SavesEntry;

    #[Locked]
    public string $lang = '';

    #[Locked]
    public bool $hasTranslation = false;

    #[Locked]
    public ?string $liveSlug = null;

    public function mount(int|string $record): void
    {
        $allowed = array_values(array_filter(Languages::codes(), fn ($c) => auth()->user()->canUseLocale($c)));
        abort_unless((bool) $allowed, 403, 'Sizga birorta ham til ochilmagan.');
        $wanted = request()->query('lang');
        $this->lang = in_array($wanted, $allowed, true) ? $wanted : (in_array(Languages::default(), $allowed, true) ? Languages::default() : $allowed[0]);
        parent::mount($record);
        abort_if($this->record->trashed(), 404);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->translation()?->title ?? $this->record->label();
    }

    public function getSubheading(): string
    {
        $name = Languages::options()[$this->lang] ?? $this->lang;
        $t = $this->translation();
        if (! $t) {
            return "{$name} tilida tarjima hali yo'q. To'ldirib saqlasangiz, yaratiladi.";
        }

        return $name.': '.($t->isScheduled() ? $t->published_at->inSiteTime()->format('d.m.Y H:i').' da nashr qilinadi' : $t->status->getLabel()).'  '.Urls::path($t);
    }

    protected function translation(): ?EntryTranslation
    {
        return EntryTranslation::with('entry')->where(['entry_id' => $this->record->id, 'locale' => $this->lang])->first();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $t = $this->translation();
        $this->hasTranslation = (bool) $t;
        $this->liveSlug = $t?->isLive() ? $t->slug : null;

        return [
            ...$data,
            'categories' => $this->record->categories()->pluck('categories.id')->all(),
            'redirect' => true,
            'title' => $t?->title, 'slug' => $t?->slug, 'excerpt' => $t?->excerpt,
            'blocks' => $t?->blocks ?? [], 'status' => $t?->status->value ?? 'draft',
            'published_at' => $t?->published_at, 'seo' => $t?->seo ?? [],
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $t = $this->persist($record, $this->lang, $data);
        $moved = $this->liveSlug && $t->isLive() && $this->liveSlug !== $t->slug && ($data['redirect'] ?? true);
        $this->hasTranslation = true;
        $this->liveSlug = $t->isLive() ? $t->slug : null;

        if ($moved) {
            Notification::make()->info()->title('Eski manzildan 301 yo\'naltirish yaratildi')->send();
        }
        if ($t->status->value === 'published') {
            $issues = array_filter(app(SeoAuditor::class)->check($t), fn ($i) => $i['level'] === 'error');
            if ($issues) {
                Notification::make()->warning()->title('Sahifa saqlandi, lekin SEO kamchiliklari bor')
                    ->body(implode("\n", array_column($issues, 'message')))->persistent()->send();
            }
        }

        return $t->entry->refresh();
    }

    protected function afterSave(): void
    {
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        $languages = collect(Languages::options())->filter(fn ($n, $c) => auth()->user()->canUseLocale($c));
        $existing = $this->record->translations()->pluck('status', 'locale');

        return [
            ActionGroup::make($languages->map(fn ($name, $code) => Action::make('lang_'.preg_replace('/\W/', '_', $code))
                ->label($name.': '.($existing->has($code) ? $existing[$code]->getLabel() : 'yo\'q'))
                ->icon($code === $this->lang ? Heroicon::Check : null)
                ->url(static::getResource()::getUrl('edit', ['record' => $this->record, 'lang' => $code])))->values()->all())
                ->label($languages[$this->lang] ?? $this->lang)->icon(Heroicon::OutlinedLanguage)->button()->color('gray')
                ->visible($languages->count() > 1),
            Action::make('copy')->label('Asosiy tildan nusxa olish')->color('gray')->icon(Heroicon::OutlinedDocumentDuplicate)
                ->visible(! $this->hasTranslation && $existing->has(Languages::default()) && $this->lang !== Languages::default())
                ->action(function () {
                    $source = EntryTranslation::where(['entry_id' => $this->record->id, 'locale' => Languages::default()])->firstOrFail();
                    $this->form->fill([...$this->form->getRawState(), 'title' => $source->title, 'excerpt' => $source->excerpt, 'blocks' => $source->blocks ?? [], 'slug' => null, 'status' => 'draft']);
                    Notification::make()->success()->title('Nusxa olindi')->body('Endi matnni tarjima qilib saqlang.')->send();
                }),
            Action::make('preview')->label('Ko\'rib chiqish')->color('gray')->icon(Heroicon::OutlinedEye)->visible($this->hasTranslation)
                ->url(fn () => ($t = $this->translation()) ? PreviewToken::url($t) : null, shouldOpenInNewTab: true)
                ->tooltip('Oxirgi saqlangan holat ochiladi'),
            Action::make('audit')->label('SEO tekshiruvi')->color('gray')->icon(Heroicon::OutlinedClipboardDocumentCheck)->visible($this->hasTranslation)
                ->modalHeading('SEO tekshiruvi')->modalSubmitAction(false)->modalCancelActionLabel('Yopish')
                ->modalContent(fn () => view('filament.seo-audit', ['issues' => app(SeoAuditor::class)->check($this->translation()), 'seo' => app(SeoResolver::class)->entry($this->translation())])),
            ActionGroup::make([
                Action::make('revisions')->label('Oldingi versiyalar')->icon(Heroicon::OutlinedClock)->visible($this->hasTranslation && ! auth()->user()->allows('seo.edit') || auth()->user()->allows('content.edit'))
                    ->schema(fn () => [Radio::make('revision')->label('Qaysi versiya qaytarilsin?')->required()->options(
                        $this->translation()?->revisions()->with('user')->limit(30)->get()->mapWithKeys(fn (Revision $r) => [$r->id => $r->created_at->inSiteTime()->format('d.m.Y H:i').' - '.($r->user?->name ?? 'noma\'lum').': '.($r->data['title'] ?? '')]) ?? [])])
                    ->modalDescription('Matn, slug va SEO qaytariladi, nashr holati o\'zgarmaydi. Hozirgi versiya ham ro\'yxatda qoladi.')
                    ->modalSubmitActionLabel('Qaytarish')
                    ->action(function (array $data) {
                        $revision = Revision::where('entry_translation_id', $this->translation()->id)->findOrFail($data['revision']);
                        try {
                            app(EntryService::class)->restore(auth()->user(), $revision);
                        } catch (AuthorizationException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }
                        $this->fillForm();
                        Notification::make()->success()->title('Versiya qaytarildi')->send();
                    }),
                DeleteAction::make()->using(function ($record) {
                    app(EntryService::class)->delete(auth()->user(), $record);

                    return true;
                }),
            ]),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }
}
