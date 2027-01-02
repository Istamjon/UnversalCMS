<?php

namespace App\Http\Controllers;

use App\Cms\Languages;
use App\Cms\Panel\Failures;
use App\Cms\Seo\SeoResolver;
use App\Cms\Settings;
use App\Cms\Theme\Site;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Aloqa formasi. Sahifa keshlangani uchun sessiya va CSRF ishlatilmaydi:
 * himoya yashirin maydon, shifrlangan vaqt belgisi va so'rovlar limiti orqali.
 */
class FormController extends Controller
{
    public function __invoke(Request $request)
    {
        $locale = in_array($request->input('locale'), Languages::codes(), true) ? $request->input('locale') : Languages::default();
        app()->setLocale($locale);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\-\s]{5,}$/'],
            'message' => ['required', 'string', 'max:5000'],
            'page' => ['nullable', 'string', 'max:500'],
        ], ['required' => __('site.form.required'), 'required_without' => __('site.form.contact_required'), 'email' => __('site.form.bad_email'), 'regex' => __('site.form.bad_phone'), 'max' => __('site.form.too_long')]);

        if ($validator->fails()) {
            return $this->reply($request, $locale, false, __('site.form.error'), $validator->errors()->toArray());
        }
        // Robotga ham "yuborildi" deyiladi, lekin hech narsa saqlanmaydi.
        if ($this->looksLikeBot($request)) {
            return $this->reply($request, $locale, true, __('site.form.success'));
        }

        $submission = FormSubmission::create([
            ...collect($validator->validated())->except('page')->all(),
            'locale' => $locale, 'page_url' => $validator->validated()['page'] ?? null,
        ]);
        $this->notify($submission);

        return $this->reply($request, $locale, true, __('site.form.success'));
    }

    private function looksLikeBot(Request $request): bool
    {
        if ($request->filled('website')) {
            return true;
        }
        try {
            $age = time() - (int) Crypt::decryptString((string) $request->input('_t'));
        } catch (Throwable) {
            return true;
        }

        return $age < 2 || $age > 172800;
    }

    private function notify(FormSubmission $s): void
    {
        $to = Settings::get('contact.recipient') ?: Settings::get('org.email');
        if (! $to) {
            return;
        }
        try {
            $rows = array_filter(['Ism' => $s->name, 'Email' => $s->email, 'Telefon' => $s->phone, 'Sahifa' => $s->page_url]);
            $text = "Saytdan yangi ariza\n\n".implode("\n", array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($rows), $rows))."\n\n{$s->message}";
            Mail::raw($text, function ($mail) use ($to, $s) {
                $mail->to($to)->subject('Yangi ariza: '.$s->name);
                if ($s->email) {
                    $mail->replyTo($s->email, $s->name);
                }
            });
            Failures::clear(Failures::MAIL);
        } catch (Throwable $e) {
            // Ariza bazada saqlangan, pochta xatosi mijozga ko'rinmaydi.
            Failures::record(Failures::MAIL, $e->getMessage());
            Log::error('Ariza xabari yuborilmadi: '.$e->getMessage());
        }
    }

    private function reply(Request $request, string $locale, bool $ok, string $message, array $errors = [])
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'errors' => $errors], $ok ? 200 : 422);
        }

        return response()->view('theme::form-result', [
            'site' => new Site($locale), 'ok' => $ok, 'message' => $message, 'errorList' => collect($errors)->flatten()->all(),
            'seo' => app(SeoResolver::class)->plain($message, $locale),
        ], $ok ? 200 : 422);
    }
}
