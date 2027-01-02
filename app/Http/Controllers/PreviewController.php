<?php

namespace App\Http\Controllers;

use App\Cms\Content\Autosave;
use App\Cms\Content\ContentText;
use App\Cms\Content\EntryService;
use App\Cms\Content\Fields;
use App\Cms\Content\Sanitizer;
use App\Cms\Forms\FormPresenter;
use App\Cms\Languages;
use App\Cms\Seo\SeoResolver;
use App\Cms\Theme\Site;
use App\Enums\EntryType;
use App\Models\Category;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class PreviewController extends Controller
{
    public function __invoke(Request $request, EntryTranslation $translation)
    {
        $user = $request->user();
        abort_unless($user->allows('content.view', $translation->type), 403);

        return $this->page($translation);
    }

    /** Hali saqlanmagan matn: foydalanuvchining o'z zaxira nusxasidan yig'iladi, bazaga hech narsa yozilmaydi. */
    public function draft(Request $request, EntryType $type, string $locale, ?Entry $entry = null)
    {
        $user = $request->user();
        abort_unless($user->allows('content.view', $type) && in_array($locale, Languages::codes(), true), 403);
        abort_if($entry && $entry->type !== $type, 404);
        $draft = Autosave::get($user->id, $type, $entry?->id, $locale);
        abort_unless((bool) $draft, 404);
        $data = $draft['data'];

        $entry ??= new Entry(['type' => $type->value, 'user_id' => $user->id]);
        $entry->media_id = ($data['media_id'] ?? null) ?: null;
        $entry->parent_id = ($data['parent_id'] ?? null) ?: null;
        $entry->meta = Fields::merge($type, $entry->meta, (array) ($data['meta'] ?? []), false);
        $entry->setRelation('categories', Category::with('translations')->whereKey((array) ($data['categories'] ?? []))->get());
        $translation = new EntryTranslation([
            'locale' => $locale, 'type' => $type->value, 'status' => 'draft', 'published_at' => $data['published_at'] ?? now(),
            'title' => trim((string) ($data['title'] ?? '')) ?: __('Sarlavhasiz'), 'excerpt' => $data['excerpt'] ?? null,
            'slug' => EntryService::slugify((string) (($data['slug'] ?? '') ?: ($data['title'] ?? ''))) ?: 'qoralama',
            'blocks' => array_values(Sanitizer::blocks(ContentText::of($data['blocks'] ?? [])->blocks())),
            'fields' => Fields::merge($type, null, (array) ($data['fields'] ?? []), true),
            'seo' => array_filter(Arr::except((array) ($data['seo'] ?? []), 'canonical')),
        ]);

        return $this->page($translation->setRelation('entry', $entry));
    }

    /** Forma uslubi muharriridagi ko'rinish uchun sahifa. */
    public function form(Request $request, Form $form, string $locale): Response
    {
        abort_unless($request->user()->can('update', $form) && in_array($locale, Languages::codes(), true), 403);
        app()->setLocale($locale);
        $site = new Site($locale);

        return response()->view('forms.preview', ['site' => $site, 'html' => FormPresenter::html($form, $site, preview: true), 'seo' => app(SeoResolver::class)->plain($form->name, $locale)])
            ->withHeaders(['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    }

    private function page(EntryTranslation $translation): Response
    {
        return response(SiteController::render($translation, preview: true), 200, ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    }
}
