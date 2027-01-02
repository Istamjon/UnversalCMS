<?php

namespace App\Cms\Forms;

use App\Cms\Languages;
use App\Cms\Panel\Failures;
use App\Cms\Settings;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Forma javoblarini tekshiradi, saqlaydi va xabar yuboradi. Sayt ham, API ham shu yerdan o'tadi. */
class FormSubmitter
{
    /**
     * @param  int|null  $step  faqat shu bosqich tekshiriladi, null bo'lsa hammasi. Fayllar faqat oxirida tekshiriladi, har bosqichda qayta yuklanmaydi
     * @return array{values: array<string, mixed>, errors: array<string, list<string>>, step: int|null} step: birinchi xato turgan bosqich
     */
    public static function check(Form $form, array $input, string $locale, ?int $step = null): array
    {
        $fields = array_filter($form->fields(), fn (array $f) => $f['type'] !== 'note' && ! ($f['type'] === 'file' && $step !== null) && ($step === null || $f['step'] === $step));
        $t = fn (string $key, array $with = []) => __('site.form.'.$key, $with, $locale);
        $rules = $messages = $data = [];
        foreach ($fields as $f) {
            $key = $f['key'];
            $value = $input[$key] ?? null;
            if ($f['type'] === 'file') {
                $data[$key] = FormFiles::wrap($value);
                [$own, $say] = FormFiles::rules($f, $t);
                $rules += $own;
                $messages += $say;

                continue;
            }
            $data[$key] = is_string($value) ? trim($value) : $value;
            $type = match ($f['type']) {
                'email' => ['string', 'email', 'max:190'],
                'tel' => ['string', 'max:50', 'regex:/^[0-9+()\-\s]{5,}$/'],
                'name' => ['string', 'max:150'],
                'textarea' => ['string', 'max:5000'],
                'number' => ['numeric', ...($f['min'] !== null ? ['min:'.$f['min']] : []), ...($f['max'] !== null ? ['max:'.$f['max']] : [])],
                'date' => ['date_format:Y-m-d'],
                'select', 'radio' => ['string', Rule::in(array_column($f['options'], 'key'))],
                'checks' => ['array', 'max:'.FormSchema::MAX_OPTIONS],
                'consent' => $f['required'] ? ['accepted'] : ['boolean'],
                default => ['string', 'max:500'],
            };
            $rules[$key] = [$f['required'] ? 'required' : 'nullable', ...$type];
            if ($f['type'] === 'checks') {
                $rules[$key.'.*'] = ['string', Rule::in(array_column($f['options'], 'key'))];
                $messages[$key.'.*.in'] = $t('bad_choice');
            }
            $messages += [
                $key.'.required' => $t($f['type'] === 'consent' ? 'consent' : (in_array($f['type'], FormSchema::CHOICES, true) ? 'choose' : 'required')), $key.'.accepted' => $t('consent'),
                $key.'.email' => $t('bad_email'), $key.'.regex' => $t('bad_phone'), $key.'.numeric' => $t('bad_number'), $key.'.date_format' => $t('bad_date'), $key.'.in' => $t('bad_choice'),
                $key.'.min' => $t('min', ['value' => $f['min'] ?? '']), $key.'.max' => $f['type'] === 'number' ? $t('max', ['value' => $f['max'] ?? '']) : $t('too_long'),
            ];
        }
        $validator = Validator::make($data, $rules, $messages + ['string' => $t('bad_choice'), 'array' => $t('bad_choice'), 'boolean' => $t('bad_choice')]);
        $errors = [];
        foreach ($validator->errors()->toArray() as $key => $list) {
            $errors[strtok($key, '.')] ??= $list;
        }

        // Telefon yoki email: xato shu maydonlarning oxirgi bosqichida chiqadi, oldingilarida odam hali yozib ulgurmagan
        if ($contacts = static::contacts($form)) {
            $last = max(array_column($contacts, 'step'));
            $blank = ! array_filter($contacts, fn (array $f) => is_string($input[$f['key']] ?? null) && trim($input[$f['key']]) !== '');
            if ($blank && ($step === null || $step === $last)) {
                $errors[collect($contacts)->firstWhere('step', $last)['key']] ??= [$t('contact_required')];
            }
        }
        $at = null;
        foreach ($form->fields() as $f) {
            if (isset($errors[$f['key']])) {
                $at = $f['step'];
                break;
            }
        }

        return ['values' => $errors ? [] : $data, 'errors' => $errors, 'step' => $at];
    }

    /** "Telefon yoki email yetarli" qoidasi yoqilgan bo'lsa, shu maydonlar. @return list<array<string, mixed>> */
    public static function contacts(Form $form): array
    {
        return empty($form->settings['contact_any']) ? [] : array_values(array_filter($form->fields(), fn (array $f) => in_array($f['type'], ['tel', 'email'], true)));
    }

    /** @param array<string, mixed> $values check() qaytargan qiymatlar */
    public static function store(Form $form, array $values, string $locale, ?string $page): FormSubmission
    {
        $main = [];
        $data = [];
        foreach ($form->fields() as $f) {
            $files = $f['type'] === 'file' ? FormFiles::store($values[$f['key']] ?? []) : [];
            $text = $files ? FormFiles::readable($files) : static::readable($f, $values[$f['key']] ?? null);
            if ($text === '') {
                continue;
            }
            // Ism, aloqa va xabar ro'yxat hamda qidiruv uchun o'z ustunida ham turadi
            $column = ['name' => 'name', 'email' => 'email', 'tel' => 'phone', 'textarea' => 'message'][$f['type']] ?? null;
            $isMain = $column !== null && ! isset($main[$column]);
            if ($isMain) {
                $main[$column] = $text;
            }
            $data[] = ['key' => $f['key'], 'type' => $f['type'], 'label' => FormSchema::say($f['label'], Languages::default()), 'value' => $text, 'main' => $isMain, ...($files ? ['files' => $files] : [])];
        }
        $rest = implode(', ', array_map(fn (array $d) => $d['label'].': '.$d['value'], array_filter($data, fn (array $d) => ! $d['main'] && $d['type'] !== 'consent')));
        $submission = FormSubmission::create([
            'form_id' => $form->id, 'name' => $main['name'] ?? $main['phone'] ?? $main['email'] ?? Str::limit($form->name, 140), 'email' => $main['email'] ?? null, 'phone' => $main['phone'] ?? null,
            'message' => $main['message'] ?? ($rest !== '' ? Str::limit($rest, 5000) : null), 'data' => $data, 'locale' => $locale, 'page_url' => $page,
        ]);
        static::notify($submission->setRelation('form', $form));

        return $submission;
    }

    private static function readable(array $field, mixed $value): string
    {
        $labels = collect($field['options'] ?? [])->mapWithKeys(fn (array $o) => [$o['key'] => FormSchema::say($o['label'], Languages::default())]);

        return match ($field['type']) {
            'note', 'file' => '',
            'consent' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Ha' : 'Yo\'q',
            'select', 'radio' => (string) ($labels[(string) $value] ?? ''),
            'checks' => implode(', ', array_map(fn ($v) => $labels[$v] ?? '', array_unique((array) $value))),
            default => (string) $value,
        };
    }

    public static function notify(FormSubmission $s): void
    {
        TelegramDelivery::queue($s);
        $own = array_filter(array_map('trim', explode(',', (string) ($s->form->settings['recipients'] ?? ''))));
        $to = $own ?: array_filter([Settings::get('contact.recipient') ?: Settings::get('org.email')]);
        if (! $to) {
            return;
        }
        try {
            $rows = $s->data
                ? [...array_map(fn (array $d) => [$d['label'], $d['value']], $s->data), ['Sahifa', $s->page_url]]
                : [['Ism', $s->name], ['Email', $s->email], ['Telefon', $s->phone], ['Sahifa', $s->page_url], ['Xabar', $s->message]];
            $lines = array_map(fn (array $r) => str_contains((string) $r[1], "\n") ? "{$r[0]}:\n{$r[1]}" : "{$r[0]}: {$r[1]}", array_filter($rows, fn (array $r) => (string) $r[1] !== ''));
            if (count(FormFiles::forMail($s)) < count(FormFiles::of($s))) {
                $lines[] = 'Katta fayllar xatga sig\'madi, ular panelda: '.SubmissionResource::getUrl(panel: 'admin');
            }
            $text = 'Saytdan yangi ariza'.($s->form && ! $s->form->isStandard() ? ': '.$s->form->name : '')."\n\n".implode("\n", $lines);
            Mail::raw($text, function ($mail) use ($to, $s) {
                $mail->to($to)->subject('Yangi ariza: '.$s->name);
                if ($s->email) {
                    $mail->replyTo($s->email, $s->name);
                }
                foreach (FormFiles::forMail($s) as $path => $name) {
                    $mail->attach($path, ['as' => $name]);
                }
            });
            Failures::clear(Failures::MAIL);
        } catch (Throwable $e) {
            // Ariza bazada saqlangan, pochta xatosi mijozga ko'rinmaydi.
            Failures::record(Failures::MAIL, $e->getMessage());
            Log::error('Ariza xabari yuborilmadi: '.$e->getMessage());
        }
    }
}
