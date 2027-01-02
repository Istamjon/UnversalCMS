<?php

namespace App\Filament\Support;

use App\Cms\Content\EntryService;
use App\Cms\Content\PreviewToken;
use App\Cms\Languages;
use App\Cms\Seo\SeoAuditor;
use App\Cms\Seo\SeoResolver;
use App\Cms\Settings;
use App\Models\EntryTranslation;
use App\Models\Revision;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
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
        $this->findDraft();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->translation()?->title ?? $this->record->label();
    }

    public function translation(): ?EntryTranslation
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
            'blocks' => $t?->blocks ?: BlockForms::blank(), 'status' => $t?->status->value ?? 'draft',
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
            Notification::make()->info()->title('301 redirect yaratildi')->send();
        }
        if ($t->status->value === 'published') {
            $issues = array_filter(app(SeoAuditor::class)->check($t), fn ($i) => $i['level'] === 'error');
            if ($issues) {
                Notification::make()->warning()->title('Saqlandi, SEO xatolari bor')
                    ->body(implode("\n", array_column($issues, 'message')))->persistent()->send();
            }
        }

        return $t->entry->refresh();
    }

    protected function afterSave(): void
    {
        $this->fillForm();
    }

    /** Sarlavha qatoridagi tugmalar. @return list<Action|ActionGroup> */
    public function editorActions(): array
    {
        $languages = collect(Languages::options())->filter(fn ($n, $c) => auth()->user()->canUseLocale($c));
        $existing = $this->record->translations()->pluck('status', 'locale');
        $translated = fn () => $this->hasTranslation;
        $canPublish = auth()->user()->allows('content.publish');

        return [
            ActionGroup::make($languages->map(fn ($name, $code) => Action::make('lang_'.preg_replace('/\W/', '_', $code))
                ->label(new HtmlString('<span class="cms-flags">'.Languages::mark($code).e($existing->has($code) ? $existing[$code]->getLabel() : 'Tarjima yo\'q').'</span>'))
                ->icon($code === $this->lang ? Heroicon::Check : null)
                ->url(static::getResource()::getUrl('edit', ['record' => $this->record, 'lang' => $code])))->values()->all())
                ->label(Languages::mark($this->lang))->icon(Heroicon::ChevronDown)->iconPosition(IconPosition::After)->button()->color('gray')
                ->visible($languages->count() > 1),
            Action::make('copy')->label('Asosiy tildan nusxa')->color('gray')->icon(Heroicon::OutlinedDocumentDuplicate)
                ->visible(fn () => ! $this->hasTranslation && $existing->has(Languages::default()) && $this->lang !== Languages::default())
                ->action(function () {
                    $source = EntryTranslation::where(['entry_id' => $this->record->id, 'locale' => Languages::default()])->firstOrFail();
                    $this->form->fill([...$this->form->getRawState(), 'title' => $source->title, 'excerpt' => $source->excerpt, 'blocks' => $source->blocks ?? [], 'slug' => null, 'status' => 'draft']);
                    Notification::make()->success()->title('Nusxa olindi')->body('Tarjima qilib saqlang.')->send();
                }),
            $this->previewAction()->visible(Settings::get('site.mode') !== 'headless'),
            Action::make('headlessPreview')->label('Ko\'rib chiqish')->color('gray')->icon(Heroicon::OutlinedEye)->visible(fn () => $this->hasTranslation && Settings::get('site.mode') === 'headless')
                ->url(fn () => ($t = $this->translation()) ? PreviewToken::url($t) : null, shouldOpenInNewTab: true)
                ->tooltip('Saqlangan holatni ochadi')->extraAttributes(['class' => 'cms-preview']),
            ActionGroup::make([
                $this->getSaveFormAction()->label('Saqlash'),
                ActionGroup::make([
                    Action::make('publish')->label('Nashr qilish')->icon(Heroicon::OutlinedGlobeAlt)
                        ->visible(fn () => $canPublish && $this->savedStatus() !== 'published')->action(fn () => $this->saveAs('published')),
                    Action::make('review')->label('Tekshiruvga yuborish')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->visible(fn () => in_array($this->savedStatus(), [null, 'draft'], true))->action(fn () => $this->saveAs('review')),
                    Action::make('unpublish')->label('Qoralamaga qaytarish')->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(fn () => $canPublish && $this->savedStatus() === 'published')->action(fn () => $this->saveAs('draft')),
                ])->label('Saqlash variantlari')->icon(Heroicon::ChevronDown)->color('primary')->button()->hiddenLabel()->dropdownPlacement('bottom-end')->dropdownWidth('sm')
                    ->visible(fn () => auth()->user()->allows('content.edit') || auth()->user()->allows('content.own')),
            ])->buttonGroup(),
            ActionGroup::make([
                Action::make('audit')->label('SEO tekshiruvi')->icon(Heroicon::OutlinedClipboardDocumentCheck)->visible($translated)
                    ->modalHeading('SEO tekshiruvi')->modalSubmitAction(false)->modalCancelActionLabel('Yopish')
                    ->modalContent(fn () => view('filament.seo-audit', ['issues' => app(SeoAuditor::class)->check($this->translation()), 'seo' => app(SeoResolver::class)->entry($this->translation())])),
                Action::make('revisions')->label('Versiyalar')->icon(Heroicon::OutlinedClock)->visible(fn () => $this->hasTranslation && ! auth()->user()->allows('seo.edit') || auth()->user()->allows('content.edit'))
                    ->schema(fn () => [Radio::make('revision')->label('Versiya')->required()->options(
                        $this->translation()?->revisions()->with('user')->limit(30)->get()->mapWithKeys(fn (Revision $r) => [$r->id => $r->created_at->inSiteTime()->format('d.m.Y H:i').' - '.($r->user?->name ?? 'noma\'lum').': '.($r->data['title'] ?? '')]) ?? [])])
                    ->modalDescription('Matn, slug va SEO qaytadi. Nashr holati o\'zgarmaydi.')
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
                })->modalDescription('Savatga o\'tadi, keyin tiklash mumkin.'),
            ]),
        ];
    }

    private function savedStatus(): ?string
    {
        return $this->translation()?->status->value;
    }

    private function saveAs(string $status): void
    {
        $this->withStatus($status, fn () => $this->save());
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }
}
