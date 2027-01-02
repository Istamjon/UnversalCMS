<?php

namespace App\Http\Controllers;

use App\Cms\Content\Autosave;
use App\Cms\Content\ContentText;
use App\Cms\Content\EntryService;
use App\Cms\Content\Sanitizer;
use App\Cms\Languages;
use App\Enums\EntryType;
use App\Models\Category;
use App\Models\Entry;
use App\Models\EntryTranslation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class PreviewController extends Controller
{
    public function __invoke(Request $request, EntryTranslation $translation)
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->allows('content.view'), 403);

        return $this->page($translation);
    }

    /** Hali saqlanmagan matn: foydalanuvchining o'z zaxira nusxasidan yig'iladi, bazaga hech narsa yozilmaydi. */
    public function draft(Request $request, EntryType $type, string $locale, ?Entry $entry = null)
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->allows('content.view') && in_array($locale, Languages::codes(), true), 403);
        abort_if($entry && $entry->type !== $type, 404);
        $draft = Autosave::get($user->id, $type, $entry?->id, $locale);
        abort_unless((bool) $draft, 404);
        $data = $draft['data'];

        $entry ??= new Entry(['type' => $type->value, 'user_id' => $user->id]);
        $entry->media_id = ($data['media_id'] ?? null) ?: null;
        $entry->parent_id = ($data['parent_id'] ?? null) ?: null;
        $entry->setRelation('categories', Category::with('translations')->whereKey((array) ($data['categories'] ?? []))->get());
        $translation = new EntryTranslation([
            'locale' => $locale, 'type' => $type->value, 'status' => 'draft', 'published_at' => $data['published_at'] ?? now(),
            'title' => trim((string) ($data['title'] ?? '')) ?: 'Sarlavhasiz', 'excerpt' => $data['excerpt'] ?? null,
            'slug' => EntryService::slugify((string) (($data['slug'] ?? '') ?: ($data['title'] ?? ''))) ?: 'qoralama',
            'blocks' => array_values(Sanitizer::blocks(ContentText::of($data['blocks'] ?? [])->blocks())),
            'seo' => array_filter(Arr::except((array) ($data['seo'] ?? []), 'canonical')),
        ]);

        return $this->page($translation->setRelation('entry', $entry));
    }

    private function page(EntryTranslation $translation): Response
    {
        return response(SiteController::render($translation, preview: true), 200, ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    }
}
