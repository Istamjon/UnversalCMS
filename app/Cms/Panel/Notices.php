<?php

namespace App\Cms\Panel;

use App\Cms\Forms\TelegramBot;
use App\Cms\Languages;
use App\Cms\System\Health;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Filament\Pages\Backups;
use App\Filament\Pages\Security;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\SystemHealth;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\EntryTranslation;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Bildirishnomalar alohida saqlanmaydi, ish holatidan yig'iladi: ariza yopilsa yoki matn nashr bo'lsa, o'zi yo'qoladi.
 * Har kim faqat o'zi bajara oladigan ishni ko'radi.
 */
class Notices
{
    private const LIMIT = 30;

    /** @return list<array{id: string, kind: string, title: string, text: string, url: string, at: ?Carbon, unread: bool}> */
    public static function for(User $user): array
    {
        $since = (int) Preferences::get($user, 'seen_at', 0);
        $seen = (array) Preferences::get($user, 'seen', []);
        $items = [...static::problems($user), ...static::submissions($user), ...static::reviews($user)];
        usort($items, fn ($a, $b) => ($b['at']?->timestamp ?? PHP_INT_MAX) <=> ($a['at']?->timestamp ?? PHP_INT_MAX));

        return array_map(fn (array $n) => [...$n, 'unread' => ! in_array($n['id'], $seen, true) && ($n['at'] === null || $n['at']->timestamp > $since)], $items);
    }

    /** @param list<array<string, mixed>> $items */
    public static function markRead(User $user, array $items, ?string $id = null): void
    {
        $read = array_column(array_filter($items, fn (array $n) => ! $n['unread'] || $id === null || $n['id'] === $id), 'id');
        // Ro'yxatga sig'magan eskilari ham o'qilgan bo'ladi
        Preferences::put($user, ['seen' => $read, ...($id === null ? ['seen_at' => now()->timestamp] : [])]);
    }

    private static function submissions(User $user): array
    {
        if (! $user->allows('submissions.manage')) {
            return [];
        }

        return FormSubmission::where('status', 'new')->latest('id')->limit(self::LIMIT)->get()->map(fn (FormSubmission $s) => [
            'id' => 's'.$s->id, 'kind' => 'submission', 'title' => __('Yangi ariza: :name', ['name' => $s->name]), 'text' => Str::limit((string) $s->message, 90),
            'url' => SubmissionResource::getUrl(), 'at' => $s->created_at,
        ])->all();
    }

    private static function reviews(User $user): array
    {
        $types = array_filter(EntryType::active(), fn (EntryType $t) => $user->allows('content.publish', $t));
        $locales = array_filter(Languages::codes(), fn (string $c) => $user->canUseLocale($c));

        return EntryTranslation::with('entry')->whereHas('entry', fn ($q) => $q->whereNull('deleted_at'))->where('status', Status::Review->value)
            ->whereIn('type', array_map(fn (EntryType $t) => $t->value, $types))->whereIn('locale', $locales)
            ->latest('updated_at')->limit(self::LIMIT)->get()->map(fn (EntryTranslation $t) => [
                // Matn qayta o'zgartirilsa, yana yangi bo'ladi
                'id' => 'r'.$t->id.'-'.$t->updated_at->timestamp, 'kind' => 'review', 'title' => __('Tekshiruv kutmoqda: :title', ['title' => $t->title]),
                'text' => $t->type->label().', '.(Languages::options()[$t->locale] ?? $t->locale), 'url' => Desk::editUrl($t), 'at' => $t->updated_at,
            ])->all();
    }

    private static function problems(User $user): array
    {
        if (! $user->allows('settings.manage')) {
            return [];
        }
        $items = [];
        foreach ([Failures::MAIL => __('Ariza xati emailga yuborilmadi'), Failures::WEBHOOK => __('Webhook yetib bormadi'), Failures::TELEGRAM => __('Ariza Telegramga yetib bormadi'), Failures::CAPTCHA => __('Captcha tekshirilmayapti, arizalar usiz qabul qilinyapti'), Failures::BACKUP => __('Avtomatik zaxira olinmadi')] as $kind => $title) {
            if (($kind !== Failures::BACKUP || Backups::canAccess()) && $failed = Failures::last($kind)) {
                $items[] = ['id' => $kind.$failed['at'], 'kind' => 'problem', 'title' => $title, 'text' => $kind === Failures::TELEGRAM ? TelegramBot::explain($failed['message']) : $failed['message'], 'url' => match ($kind) {
                    Failures::CAPTCHA => Security::getUrl(), Failures::BACKUP => Backups::getUrl(), default => SiteSettings::getUrl($kind === Failures::TELEGRAM ? ['tab' => 'telegram'] : []),
                }, 'at' => Carbon::createFromTimestamp($failed['at'])];
            }
        }
        foreach (static::badChecks() as $label) {
            $items[] = ['id' => 'h'.$label, 'kind' => 'problem', 'title' => __('Hosting muammosi: :name', ['name' => __($label)]), 'text' => __('Salomatlik sahifasida yechimi yozilgan.'), 'url' => SystemHealth::getUrl(), 'at' => null];
        }

        return $items;
    }

    /** Hostingdagi jiddiy kamchiliklar nomi. Tekshiruv diskka yozib ko'radi, har so'rovda takrorlanmasin. @return list<string> */
    public static function badChecks(): array
    {
        return Cache::remember('cms.health_bad', 600, fn () => array_column(array_filter((new Health)->checks(), fn ($c) => $c['state'] === 'bad'), 'label'));
    }
}
