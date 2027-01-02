<?php

namespace App\Filament\Pages;

use App\Cms\Languages;
use App\Cms\Theme\SiteTexts;
use App\Filament\Support\Translated;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use UnitEnum;

/** Saytning tayyor yozuvlari: tugma, xabar va sarlavhalar. Kontent tarjimasi bu yerda emas, yozuvning o'zida. */
class ThemeTranslations extends Page
{
    use Translated;

    protected static ?string $slug = 'theme-translations';

    protected static ?string $title = 'Tema tarjimalari';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Lokalizatsiya';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.theme-translations';

    #[Locked]
    public string $lang = '';

    /** @var array<string, mixed> lang/{til}/site.php dagi kabi ichma-ich */
    public array $texts = [];

    public static function canAccess(): bool
    {
        return (auth()->user()?->allows('settings.manage') ?? false) && static::languages() !== [];
    }

    /** @return array<string, string> Foydalanuvchiga ochiq tillar, nofaoli ham */
    public static function languages(): array
    {
        return Languages::all()->filter(fn (array $l) => auth()->user()->canUseLocale($l['code']))->pluck('name', 'code')->all();
    }

    public function mount(): void
    {
        $open = static::languages();
        $asked = request()->query('lang');
        $this->lang = is_string($asked) && isset($open[$asked]) ? $asked : (string) array_key_first($open);
        $this->texts = $this->state();
    }

    private function state(): array
    {
        $texts = SiteTexts::all($this->lang);

        return Arr::undot(array_combine(SiteTexts::keys(), array_map(fn (string $key) => $texts[$key] ?? '', SiteTexts::keys())));
    }

    public function getSubheading(): string
    {
        return __('Tugma, xabar va sarlavha kabi tayyor yozuvlar. O\'zgartirganingiz CMS yangilansa ham saqlanadi.');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $builtin = SiteTexts::builtin($this->lang);
        $changed = SiteTexts::changed($this->lang);
        $rows = ['site' => [], 'form' => []];
        foreach (SiteTexts::keys() as $key) {
            $rows[str_starts_with($key, 'form.') ? 'form' : 'site'][] = [
                'key' => $key, 'builtin' => $builtin[$key] ?? '', 'changed' => isset($changed[$key]),
                // Asosiy tilning o'zida solishtirish uchun CMS'ning asl matni turadi
                'source' => $this->lang === Languages::default() ? ($builtin[$key] ?? SiteTexts::builtin('uz')[$key]) : SiteTexts::source($key),
            ];
        }

        return ['groups' => [__('Sayt') => $rows['site'], __('Formalar') => $rows['form']], 'languages' => static::languages(),
            'missing' => count(array_diff(SiteTexts::keys(), array_keys(SiteTexts::all($this->lang))))];
    }

    public function save(): void
    {
        abort_unless(static::canAccess() && isset(static::languages()[$this->lang]), 403);
        $this->resetErrorBag();
        $texts = array_map(fn ($text) => is_string($text) ? trim($text) : '', array_intersect_key(Arr::dot($this->texts), array_flip(SiteTexts::keys())));
        foreach ($texts as $key => $text) {
            if ($text !== '' && $error = SiteTexts::error($key, $text)) {
                $this->addError('texts.'.$key, $error);
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            Notification::make()->danger()->title(__('Saqlanmadi'))->body(__('Qizil bilan belgilangan qatorlarni tuzating.'))->send();

            return;
        }
        SiteTexts::save($this->lang, $texts);
        AuditLog::record('texts.updated', static::languages()[$this->lang]);
        $this->texts = $this->state();
        $this->dispatch('texts-saved');
        Notification::make()->success()->title(__('Saqlandi'))->send();
    }
}
