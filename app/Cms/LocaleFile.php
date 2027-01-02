<?php

namespace App\Cms;

use App\Cms\Theme\SiteTexts;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use App\Models\Language;
use App\Models\User;
use RuntimeException;

/** Tilni bitta JSON faylga chiqaradi va shunday fayldan qo'shadi yoki yangilaydi. */
class LocaleFile
{
    private const TYPE = 'cms-locale';

    public static function export(Language $language): string
    {
        // Tarjimasi yo'q matn ham bo'sh qator bo'lib tushadi: tarjimon nimani yozishini ko'radi
        $texts = SiteTexts::all($language->code);

        return json_encode([
            'type' => self::TYPE, 'code' => $language->code, 'name' => $language->name, 'hreflang' => $language->hreflang,
            'texts' => array_combine(SiteTexts::keys(), array_map(fn (string $key) => $texts[$key] ?? '', SiteTexts::keys())),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    /** Yangi til kodi nega to'g'ri kelmasligi. Mumkin bo'lsa null. */
    public static function codeError(string $code): ?string
    {
        return match (true) {
            ! preg_match('/^[a-z]{2}(-[a-z0-9]{2,4})?$/', $code) || in_array($code, config('cms.reserved'), true) => __('Til kodi noto\'g\'ri: :value', ['value' => $code]),
            EntryTranslation::where(['type' => EntryType::Page->value, 'locale' => Languages::default(), 'slug' => $code])->exists() => __('Shu slug bilan sahifa bor, u ochilmay qoladi. Avval sahifa slug\'ini o\'zgartiring.'),
            default => null,
        };
    }

    /**
     * Yangi til nofaol holda qo'shiladi: kontenti tayyor bo'lguncha saytda ko'rinmaydi.
     *
     * @return array{language: Language, created: bool, texts: int, skipped: int}
     */
    public static function import(string $json, User $user): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ($data['type'] ?? null) !== self::TYPE || ! is_string($data['code'] ?? null) || ! is_array($data['texts'] ?? null)) {
            throw new RuntimeException(__('Bu til fayli emas. Avval bitta tilni yuklab olib, shu faylni to\'ldiring.'));
        }
        $code = $data['code'];
        $language = Language::where('code', $code)->first();
        if (! ($created = ! $language) && ! $user->canUseLocale($code)) {
            throw new RuntimeException(__('Bu til sizga ochiq emas.'));
        }

        $texts = [];
        $skipped = 0;
        $known = array_flip(SiteTexts::keys());
        foreach ($data['texts'] as $key => $text) {
            if ($text === '' || $text === null) {
                continue; // bo'sh qator mavjud tarjimani o'chirmaydi
            }
            isset($known[$key]) && is_string($text) && SiteTexts::error($key, $text) === null ? $texts[$key] = $text : $skipped++;
        }

        if ($created) {
            $name = trim((string) (is_string($data['name'] ?? null) ? $data['name'] : ''));
            $hreflang = is_string($data['hreflang'] ?? null) ? $data['hreflang'] : '';
            if ($error = static::codeError($code)) {
                throw new RuntimeException($error);
            }
            if ($name === '' || mb_strlen($name) > 60 || ! preg_match('/^[a-z]{2,3}(-[A-Z][a-z]{3})?(-[A-Z]{2})?$/', $hreflang) || Language::where('hreflang', $hreflang)->exists()) {
                throw new RuntimeException(__('Fayldagi til nomi yoki hreflang noto\'g\'ri yoki band.'));
            }
            $language = Language::create(['code' => $code, 'name' => $name, 'hreflang' => $hreflang, 'is_active' => false, 'is_default' => false, 'sort' => (int) Language::max('sort') + 1]);
        }
        SiteTexts::save($code, $texts);

        return ['language' => $language, 'created' => $created, 'texts' => count($texts), 'skipped' => $skipped];
    }
}
