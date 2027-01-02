<?php

namespace App\Http\Controllers;

use App\Cms\Content\EntryPresenter;
use App\Cms\Content\PreviewToken;
use App\Cms\Content\Search;
use App\Cms\Content\Urls;
use App\Cms\Forms\FormPresenter;
use App\Cms\Forms\FormSchema;
use App\Cms\Forms\FormSubmitter;
use App\Cms\Languages;
use App\Cms\Seo\RedirectService;
use App\Cms\Theme\Site;
use App\Cms\Theme\Tracking;
use App\Cms\Theme\Widgets;
use App\Enums\EntryType;
use App\Models\EntryTranslation;
use App\Models\Form;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API: kontent faqat o'qiladi va live() orqali o'tadi, qoralama hech qachon chiqmaydi. Yozadigan yagona so'rov forma javobi. */
class ApiController extends Controller
{
    private function locale(Request $request): string
    {
        $request->validate(['locale' => ['nullable', Rule::in(Languages::codes())]]);

        return $request->query('locale', Languages::default());
    }

    public function site(Request $request)
    {
        $locale = $this->locale($request);
        $site = new Site($locale);

        return response()->json(['data' => [
            'title' => $site->title(),
            'description' => $site->description(),
            'locale' => $locale,
            'logo' => $site->logo() ? url($site->logo()) : null,
            'contacts' => $site->contacts(),
            'languages' => Languages::active()->map(fn ($l) => ['code' => $l['code'], 'name' => $l['name'], 'hreflang' => $l['hreflang'], 'default' => $l['is_default']])->all(),
            'menus' => Menu::pluck('location')->mapWithKeys(fn ($location) => [$location => $site->menu($location)])->all(),
            'widgets' => (object) Widgets::toApi($site),
            'tracking' => Tracking::config($locale),
        ]]);
    }

    public function entries(Request $request)
    {
        $locale = $this->locale($request);
        $data = $request->validate([
            'type' => ['nullable', Rule::enum(EntryType::class)],
            'category' => ['nullable', 'string', 'max:160'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $items = EntryTranslation::live()->with(['entry.media', 'entry.author', 'entry.categories.translations'])
            ->where('locale', $locale)
            ->when($data['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($data['category'] ?? null, fn ($q, $slug) => $q->whereHas('entry.categories.translations', fn ($c) => $c->where(['locale' => $locale, 'slug' => $slug])))
            ->latest('published_at')->latest('id')->paginate((int) ($data['per_page'] ?? 12));

        return response()->json([
            'data' => $items->getCollection()->map(fn ($t) => EntryPresenter::summary($t))->all(),
            'meta' => ['page' => $items->currentPage(), 'per_page' => $items->perPage(), 'total' => $items->total(), 'last_page' => $items->lastPage()],
        ]);
    }

    /** Sayt qidiruvi: /search?q=so'z. "snippet" ichida topilgan so'z <mark> bilan belgilangan, qolgani HTML'dan tozalangan. */
    public function search(Request $request)
    {
        $locale = $this->locale($request);
        $data = $request->validate(['q' => ['required', 'string', 'max:'.Search::MAX], 'per_page' => ['nullable', 'integer', 'between:1,50'], 'page' => ['nullable', 'integer', 'min:1']]);
        $items = Search::find($data['q'], $locale, (int) ($data['per_page'] ?? 10));

        return response()->json([
            'data' => collect($items?->items())->map(fn (EntryTranslation $t) => [...EntryPresenter::summary($t), 'snippet' => (string) Search::snippet($t, $data['q'])])->all(),
            'meta' => ['page' => $items?->currentPage() ?? 1, 'per_page' => $items?->perPage() ?? 10, 'total' => $items?->total() ?? 0, 'last_page' => $items?->lastPage() ?? 1],
        ]);
    }

    public function entry(Request $request, string $type, string $slug)
    {
        $locale = $this->locale($request);
        $t = EntryTranslation::live()->with('entry')->where(compact('type', 'locale', 'slug'))->firstOrFail();

        return response()->json(['data' => EntryPresenter::full($t)]);
    }

    /** Next.js uchun: yo'l bo'yicha sahifa yoki redirect. */
    public function resolve(Request $request)
    {
        $path = $request->validate(['path' => ['required', 'string', 'max:500']])['path'];
        if ($hit = RedirectService::match($path)) {
            return response()->json(['redirect' => ['to' => $hit['to'], 'code' => $hit['code']]]);
        }
        if (($canonical = Urls::canonicalPath(RedirectService::normalize($path))) !== null) {
            return response()->json(['redirect' => ['to' => $canonical, 'code' => 301]]);
        }
        $t = Urls::find($path);
        abort_unless((bool) $t, 404);

        return response()->json(['data' => EntryPresenter::full($t)]);
    }

    /** Qoralamani ko'rish: API kalitdan tashqari panel bergan qisqa muddatli token ham kerak. */
    public function preview(Request $request)
    {
        $t = PreviewToken::find((string) $request->query('token'));
        abort_unless((bool) $t, 404);

        return response()->json(['data' => EntryPresenter::full($t), 'preview' => true])->header('Cache-Control', 'no-store, private');
    }

    public function forms(Request $request)
    {
        $locale = $this->locale($request);

        return response()->json(['data' => Form::orderBy('id')->get()->map(fn (Form $f) => FormPresenter::toApi($f, $locale))->all()]);
    }

    public function form(Request $request, Form $form)
    {
        return response()->json(['data' => FormPresenter::toApi($form, $this->locale($request))]);
    }

    /**
     * Tashqi sayt serveri javoblarni shu yerga yuboradi: {locale, page, values: {...}, step?}.
     * step berilsa, faqat shu bosqich tekshiriladi va hech narsa saqlanmaydi. Robotlar uchun values.website bo'sh kelishi kerak.
     */
    public function submitForm(Request $request, Form $form)
    {
        $data = $request->validate(['locale' => ['nullable', Rule::in(Languages::codes())], 'page' => ['nullable', 'string', 'max:500'], 'step' => ['nullable', 'integer', 'min:0'], 'values' => ['present', 'array']]);
        $locale = $data['locale'] ?? Languages::default();
        $step = isset($data['step']) ? (int) $data['step'] : null;
        $result = FormSubmitter::check($form, $data['values'], $locale, $step);
        if ($result['errors']) {
            return response()->json(['ok' => false, 'message' => __('site.form.error', [], $locale), 'errors' => $result['errors'], 'step' => $result['step']], 422);
        }
        if ($step !== null) {
            return response()->json(['ok' => true]);
        }
        if (empty($data['values']['website'])) {
            FormSubmitter::store($form, $result['values'], $locale, $data['page'] ?? null);
        }

        return response()->json([
            'ok' => true, 'message' => FormSchema::say($form->settings['success'] ?? [], $locale) ?: __('site.form.success', [], $locale),
            'redirect' => FormSchema::say($form->settings['redirect'] ?? [], $locale) ?: null,
        ]);
    }

    public function redirects()
    {
        return response()->json(['data' => collect(RedirectService::map())->map(fn ($r, $from) => ['from' => $from, 'to' => $r['to'], 'code' => $r['code']])->values()->all()]);
    }
}
