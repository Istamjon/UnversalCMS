<?php

namespace App\Http\Controllers;

use App\Cms\Forms\Captcha;
use App\Cms\Forms\FormSchema;
use App\Cms\Forms\FormSubmitter;
use App\Cms\Forms\TelegramDelivery;
use App\Cms\Languages;
use App\Cms\Seo\SeoResolver;
use App\Cms\Theme\Site;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Sayt formalari. Sahifa keshlangani uchun sessiya va CSRF ishlatilmaydi:
 * himoya yashirin maydon, shifrlangan vaqt belgisi va so'rovlar limiti orqali.
 */
class FormController extends Controller
{
    /** Sahifa telefonda bir necha kun ochiq turishi mumkin, shuning uchun muddat uzun. */
    private const MAX_AGE = 30 * 86400;

    /** Formalar bo'limida tuzilgan forma. */
    public function submit(Request $request, Form $form)
    {
        $locale = $this->locale($request);
        $result = FormSubmitter::check($form, $request->all(), $locale);
        if ($result['errors']) {
            // JS'siz xatolar alohida sahifada chiqadi, qaysi maydonniki ekani ko'rinsin
            $labels = array_column($form->fields(), 'label', 'key');
            $errors = $request->expectsJson() ? $result['errors'] : array_map(fn (array $list, string $key) => FormSchema::say($labels[$key] ?? [], $locale).': '.$list[0], $result['errors'], array_keys($result['errors']));

            return $this->reply($request, $locale, false, __('site.form.error'), $errors, ['step' => $result['step']]);
        }
        $success = FormSchema::say($form->settings['success'] ?? [], $locale) ?: __('site.form.success');
        $redirect = FormSchema::say($form->settings['redirect'] ?? [], $locale);
        // Robotga ham "yuborildi" deyiladi, lekin hech narsa saqlanmaydi. Juda eski sahifadan yuborgan odamga esa xato aytiladi.
        $age = $this->formAge($request);
        if ($age > self::MAX_AGE) {
            return $this->reply($request, $locale, false, __('site.form.expired'));
        }
        if ($age >= 2 && ! Captcha::passes($request->all())) {
            return $this->reply($request, $locale, false, __('site.form.captcha'));
        }
        if ($age >= 2) {
            FormSubmitter::store($form, $result['values'], $locale, $this->page($request));
        }
        if ($redirect !== '' && ! $request->expectsJson()) {
            return redirect()->away($redirect, 303);
        }

        return $this->reply($request, $locale, true, $success, [], ['redirect' => $redirect ?: null]);
    }

    /** Keyingi bosqichga o'tishdan oldingi tekshiruv, hech narsa saqlanmaydi. */
    public function step(Request $request, Form $form)
    {
        $locale = $this->locale($request);
        $result = FormSubmitter::check($form, $request->all(), $locale, max(0, (int) $request->input('step')));

        return response()->json(['ok' => ! $result['errors'], 'message' => $result['errors'] ? __('site.form.error') : '', 'errors' => (object) $result['errors']], $result['errors'] ? 422 : 200);
    }

    /** O'z aloqa formasi bor temalar uchun eski manzil: maydonlari doim ism, telefon, email va xabar. */
    public function __invoke(Request $request)
    {
        $locale = $this->locale($request);
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\-\s]{5,}$/'],
            'message' => ['required', 'string', 'max:5000'],
        ], ['required' => __('site.form.required'), 'required_without' => __('site.form.contact_required'), 'email' => __('site.form.bad_email'), 'regex' => __('site.form.bad_phone'), 'max' => __('site.form.too_long')]);

        if ($validator->fails()) {
            return $this->reply($request, $locale, false, __('site.form.error'), $validator->errors()->toArray());
        }
        $age = $this->formAge($request);
        if ($age > self::MAX_AGE) {
            return $this->reply($request, $locale, false, __('site.form.expired'));
        }
        if ($age >= 2 && ! Captcha::passes($request->all())) {
            return $this->reply($request, $locale, false, __('site.form.captcha'));
        }
        if ($age >= 2) {
            FormSubmitter::notify(FormSubmission::create([...$validator->validated(), 'form_id' => Form::pick(null)?->id, 'locale' => $locale, 'page_url' => $this->page($request)]));
        }

        return $this->reply($request, $locale, true, __('site.form.success'));
    }

    /**
     * Brauzer ariza qabul qilingach fonda chaqiradi: Telegram xabari shu yerda ketadi, odam uni kutmaydi.
     * Javobni ajrata oladigan serverda xabar allaqachon ketgan bo'ladi.
     */
    public function pulse()
    {
        TelegramDelivery::run();

        return response()->noContent();
    }

    private function locale(Request $request): string
    {
        $locale = in_array($request->input('locale'), Languages::codes(), true) ? $request->input('locale') : Languages::default();
        app()->setLocale($locale);

        return $locale;
    }

    private function page(Request $request): ?string
    {
        return is_string($page = $request->input('page')) && $page !== '' ? mb_substr($page, 0, 500) : null;
    }

    /** Forma necha soniya oldin ochilgan. Robot belgisi bo'lsa -1. */
    private function formAge(Request $request): int
    {
        if ($request->filled('website')) {
            return -1;
        }
        try {
            return time() - (int) Crypt::decryptString(is_string($token = $request->input('_t')) ? $token : '');
        } catch (Throwable) {
            return -1;
        }
    }

    private function reply(Request $request, string $locale, bool $ok, string $message, array $errors = [], array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message, 'errors' => $errors, ...$extra], $ok ? 200 : 422);
        }

        return response()->view('theme::form-result', [
            'site' => new Site($locale), 'ok' => $ok, 'message' => $message, 'errorList' => collect($errors)->flatten()->all(),
            'seo' => app(SeoResolver::class)->plain($message, $locale),
        ], $ok ? 200 : 422);
    }
}
