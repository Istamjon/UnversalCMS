<?php

namespace App\Cms\Forms;

use App\Cms\Theme\Site;
use App\Models\Form;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\HtmlString;

/** Formani saytga (HTML) va API'ga tayyorlaydi. */
class FormPresenter
{
    public static function html(Form $form, Site $site, string $page = '', bool $preview = false, string $force = ''): HtmlString
    {
        $inline = FormStyle::inline($form->style ?? [], $site);
        // Kod bo'lsa, tanlangan ranglar ham unga ko'chadi: style="" atributi odam yozgan qoidani bosib ketmasin
        if ($code = static::code($form, $force)) {
            $code = ($inline ? FormCss::root($form->key).'{'.$inline.'}' : '').$code;
            $inline = '';
        }

        return new HtmlString(view('forms.form', [
            'form' => $form, 'site' => $site, 'page' => $page, 'preview' => $preview, 'steps' => static::steps($form, $site->locale), 'style' => FormStyle::clean($form->style ?? []),
            'css' => $inline, 'code' => $code, 'pulse' => ! $preview && ! TelegramDelivery::detached() && TelegramDelivery::config($form), 'button' => static::button($form, $site->locale), 'token' => static::token(), 'hint' => static::hint($form, $site->locale),
            'captcha' => $preview ? null : Captcha::widget($site->locale), 'files' => in_array('file', array_column($form->fields(), 'type'), true),
        ])->render());
    }

    /** @return array<string, mixed> */
    public static function toApi(Form $form, string $locale): array
    {
        return [
            'key' => $form->key, 'locale' => $locale, 'steps' => static::steps($form, $locale), 'button' => static::button($form, $locale), 'hint' => static::hint($form, $locale),
            'style' => [...array_diff_key(FormStyle::clean($form->style ?? []), ['parts' => 1]), 'css' => static::code($form), 'variables' => (object) FormStyle::variables($form->style ?? [], new Site($locale))],
        ];
    }

    /** Elementlar uslubi va undan keyin o'z kodi: kod ustun turadi. */
    private static function code(Form $form, string $force = ''): string
    {
        $own = (string) ($form->style['css'] ?? '');

        return FormParts::compile((array) ($form->style['parts'] ?? []), $form->key, $own, $force)['css'].FormCss::compile($own, $form->key)['css'];
    }

    /** Forma ochilgan vaqt: bir zumda yuborilgani robot hisoblanadi. */
    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    /** @return list<array{title: string, fields: list<array<string, mixed>>}> */
    private static function steps(Form $form, string $locale): array
    {
        $say = fn (array $row, string $key) => FormSchema::say($row[$key] ?? [], $locale);

        return array_map(fn (array $step) => ['title' => $say($step, 'title'), 'fields' => array_map(fn (array $f) => [
            'key' => $f['key'], 'type' => $f['type'], 'span' => $f['span'], 'required' => $f['required'], 'label' => $say($f, 'label'), 'placeholder' => $say($f, 'placeholder'), 'help' => $say($f, 'help'),
            'link' => $say($f, 'link'), 'options' => array_map(fn (array $o) => ['value' => $o['key'], 'label' => $say($o, 'label')], $f['options'] ?? []), 'min' => $f['min'] ?? null, 'max' => $f['max'] ?? null,
            ...($f['type'] === 'file' ? ['accept' => FormFiles::extensions($f), 'max_size' => FormFiles::limit($f), 'count' => FormFiles::count($f)] : []),
        ], $step['fields'])], $form->steps ?? []);
    }

    private static function button(Form $form, string $locale): string
    {
        return FormSchema::say($form->settings['button'] ?? [], $locale) ?: __('site.form.send', [], $locale);
    }

    private static function hint(Form $form, string $locale): string
    {
        return count(FormSubmitter::contacts($form)) > 1 ? __('site.form.contact_hint', [], $locale) : '';
    }
}
