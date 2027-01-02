<?php

namespace App\Cms\Content;

use App\Cms\Languages;
use App\Cms\PageCache;
use App\Cms\Seo\RedirectService;
use App\Enums\EntryType;
use App\Enums\Status;
use App\Models\AuditLog;
use App\Models\Entry;
use App\Models\EntryTranslation;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kontentni saqlashning yagona yo'li. Ruxsat, slug, holat, versiya va redirect qoidalari shu yerda,
 * shuning uchun admin panel ham, kelajakdagi boshqa interfeys ham bir xil ishlaydi.
 */
class EntryService
{
    private const REVISIONED = ['title', 'slug', 'excerpt', 'blocks', 'status', 'published_at', 'seo', 'fields'];

    /**
     * @param  array<string, mixed>  $shared  parent_id, media_id, sort, meta, categories, user_id
     * @param  array<string, mixed>  $data  title, slug, excerpt, blocks, status, published_at, seo, fields, redirect
     */
    public function save(User $user, EntryType $type, ?Entry $entry, string $locale, array $shared, array $data): EntryTranslation
    {
        $type = $entry?->type ?? $type;
        $this->authorize($user, $type, $entry, $locale);

        return DB::transaction(function () use ($user, $type, $entry, $locale, $shared, $data) {
            $seoOnly = ! $this->canWrite($user, $type, $entry);
            $translation = $entry ? EntryTranslation::where(['entry_id' => $entry->id, 'locale' => $locale])->first() : null;
            // Yangi tarjima ham ichki sahifalar manzilini o'zgartiradi: ota sahifa slug'i ularning yo'liga qo'shiladi
            $before = $entry ? $this->livePaths($this->branch($entry)) : [];
            $snapshot = $translation ? $this->snapshot($translation) : null;

            if ($seoOnly) {
                if (! $translation) {
                    throw new AuthorizationException(__('SEO mutaxassisi yangi kontent yarata olmaydi.'));
                }
                $translation->seo = $this->cleanSeo($data['seo'] ?? []);
            } else {
                $entry = $this->saveShared($user, $type, $entry, $shared);
                $translation ??= new EntryTranslation(['entry_id' => $entry->id, 'locale' => $locale, 'type' => $type->value]);
                $this->fill($user, $translation, $data);
            }

            $translation->setRelation('entry', $entry);
            $translation->save();

            if ($this->snapshot($translation) !== $snapshot) {
                $this->storeRevision($translation, $user);
            }

            $this->handleMoves($this->branch($entry), $before, (bool) ($data['redirect'] ?? true));
            AuditLog::record($snapshot ? 'entry.updated' : 'entry.created', "{$type->label('uz')} [{$locale}]: {$translation->title}");
            DB::afterCommit(fn () => PageCache::flush(array_values(array_unique([...array_values($before), Urls::path($translation)]))));

            return $translation;
        });
    }

    public function restore(User $user, Revision $revision): EntryTranslation
    {
        $translation = $revision->translation;
        $entry = $translation->entry;
        $this->authorize($user, $entry->type, $entry, $translation->locale);
        if (! $this->canWrite($user, $entry->type, $entry)) {
            throw new AuthorizationException;
        }

        // Versiya kontentni qaytaradi, lekin hozirgi nashr holatini o'zgartirmaydi.
        $data = Arr::except($revision->data, ['status', 'published_at']);
        $data['status'] = $translation->status->value;
        $data['published_at'] = $translation->published_at;

        return $this->save($user, $entry->type, $entry, $translation->locale, [], $data);
    }

    public function delete(User $user, Entry $entry): void
    {
        Gate::forUser($user)->authorize('delete', $entry->load('translations'));
        $label = $entry->label();
        $paths = array_values($this->livePaths([$entry->id]));
        $entry->delete();
        AuditLog::record('entry.deleted', $label);
        DB::afterCommit(fn () => PageCache::flush($paths));
    }

    /** Savatdan qaytarish. Manzilini egallagan redirect olib tashlanadi, aks holda sahifa ochilmaydi. */
    public function untrash(User $user, Entry $entry): void
    {
        Gate::forUser($user)->authorize('restore', $entry->load('translations'));
        DB::transaction(function () use ($entry) {
            $entry->restore();
            $this->handleMoves([$entry->id], [], false);
            AuditLog::record('entry.restored', $entry->label());
        });
        DB::afterCommit(fn () => PageCache::flush(array_values($this->livePaths([$entry->id]))));
    }

    /** Butunlay o'chirish. Ichki sahifalar yuqoriga ko'tariladi va manzili o'zgaradi. */
    public function purge(User $user, Entry $entry): void
    {
        Gate::forUser($user)->authorize('forceDelete', $entry->load('translations'));
        $before = DB::transaction(function () use ($entry) {
            $children = array_values(array_diff($this->branch($entry), [$entry->id]));
            $before = $this->livePaths($children);
            $label = $entry->label();
            $entry->forceDelete();
            $this->handleMoves($children, $before, true);
            AuditLog::record('entry.purged', $label);

            return $before;
        });
        DB::afterCommit(fn () => PageCache::flush(array_values($before)));
    }

    public function hasPublished(Entry $entry): bool
    {
        return $entry->translations()->where('status', Status::Published->value)->exists();
    }

    private function authorize(User $user, EntryType $type, ?Entry $entry, string $locale): void
    {
        if (! in_array($locale, Languages::codes(), true) || ! $user->canUseLocale($locale)) {
            throw new AuthorizationException(__('Bu tilda ishlashga ruxsat yo\'q.'));
        }
        if (! $this->canWrite($user, $type, $entry) && ! ($entry && $user->allows('seo.edit', $type))) {
            throw new AuthorizationException;
        }
    }

    /** Matnning o'ziga tegish huquqi: hammaniki yoki faqat o'ziniki. */
    private function canWrite(User $user, EntryType $type, ?Entry $entry): bool
    {
        return $user->allows('content.edit', $type) || ($user->allows('content.own', $type) && (! $entry || $entry->user_id === $user->id));
    }

    /** @param array<string, mixed> $shared */
    private function saveShared(User $user, EntryType $type, ?Entry $entry, array $shared): Entry
    {
        $entry ??= new Entry(['type' => $type->value, 'user_id' => $user->id]);

        // Nashrdagi yozuvning umumiy maydonlarini (ota sahifa, rasm) muallif o'zgartira olmaydi.
        if ($entry->exists && ! $user->allows('content.publish', $type) && $this->hasPublished($entry)) {
            return $entry;
        }

        $entry->fill(Arr::only($shared, ['parent_id', 'media_id', 'sort']));
        $entry->sort ??= 0;
        if (array_key_exists('meta', $shared)) {
            $entry->meta = Fields::merge($type, $entry->meta, $shared['meta'] ?? [], false);
        }
        if ($user->allows('content.edit', $type) && ! empty($shared['user_id'])) {
            $entry->user_id = $shared['user_id'];
        }
        if ($entry->exists && $entry->parent_id && in_array((int) $entry->parent_id, [$entry->id, ...Urls::descendantIds($entry)], true)) {
            throw ValidationException::withMessages(['data.parent_id' => __('Sahifa o\'ziga yoki ichki sahifasiga bo\'ysuna olmaydi.')]);
        }
        $entry->save();
        if (array_key_exists('categories', $shared)) {
            $entry->categories()->sync($shared['categories'] ?? []);
        }

        return $entry->unsetRelation('parent');
    }

    /** @param array<string, mixed> $data */
    private function fill(User $user, EntryTranslation $t, array $data): void
    {
        $canPublish = $user->allows('content.publish', $t->type);
        $status = Status::from($data['status'] instanceof Status ? $data['status']->value : ($data['status'] ?? 'draft'));

        if (! $canPublish && ($status === Status::Published || $t->status === Status::Published)) {
            throw new AuthorizationException(__('Nashr qilish va nashrdagi matnni o\'zgartirish muharrir ishi. Matnni tekshiruvga yuboring.'));
        }

        $t->title = trim((string) $data['title']);
        $t->slug = $this->uniqueSlug($t, (string) ($data['slug'] ?? ''), $t->title);
        $t->excerpt = $data['excerpt'] ?? null;
        $t->blocks = array_values(array_filter(Sanitizer::blocks($data['blocks'] ?? []), fn (array $block) => ($block['type'] ?? '') !== 'text'
            || preg_match('~<(?:img|hr|table|iframe)\b~i', (string) ($block['data']['html'] ?? '')) || ContentText::strip((string) ($block['data']['html'] ?? '')) !== ''));
        $t->seo = $this->cleanSeo($data['seo'] ?? []);
        if (array_key_exists('fields', $data)) {
            $t->fields = Fields::merge($t->type, $t->fields, $data['fields'] ?? [], true);
        }
        $t->status = $status;
        $published = $data['published_at'] ?? null;
        $t->published_at = $published ? Carbon::parse($published) : ($status === Status::Published ? ($t->published_at ?? now()) : null);
    }

    public function uniqueSlug(EntryTranslation $t, string $wanted, string $title): string
    {
        $base = static::slugify($wanted !== '' ? $wanted : $title) ?: 'sahifa';
        $base = trim(Str::limit($base, 140, ''), '-');
        $blocked = $t->type === EntryType::Page
            ? [...config('cms.reserved'), ...array_filter(array_map(fn (EntryType $c) => $c->prefix(), EntryType::cases())), ...Languages::codes()]
            : [];
        // Shu manzilda oldindan turgan sahifa qayta saqlanganda ko'chib ketmaydi
        $slug = in_array($base, $blocked, true) && ! ($t->exists && $t->getOriginal('slug') === $base) ? $base.'-2' : $base;
        for ($i = 2; $taken = EntryTranslation::where(['type' => $t->type->value, 'locale' => $t->locale, 'slug' => $slug])
            ->when($t->exists, fn ($q) => $q->whereKeyNot($t->id))->with('entry')->first(); $i++) {
            if ($wanted !== '' && $wanted === $slug) {
                throw ValidationException::withMessages(['data.slug' => $taken->entry?->trashed()
                    ? __('Bu slug savatdagi yozuvda band: :title. Uni butunlay o\'chiring yoki boshqa slug yozing.', ['title' => $taken->title])
                    : __('Bu slug shu tilda band. Boshqasini yozing.')]);
            }
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** O'zbek apostroflari tushib qoladi: "O'zbekiston" => "ozbekiston". */
    public static function slugify(string $text): string
    {
        return Str::slug(str_replace(["'", '`', '’', '‘', 'ʻ', 'ʼ'], '', $text));
    }

    /** @param array<string, mixed> $seo @return array<string, mixed> */
    private function cleanSeo(array $seo): array
    {
        $seo = Arr::only($seo, ['title', 'description', 'keywords', 'robots', 'canonical', 'og_title', 'og_description', 'og_media_id', 'twitter_card']);
        if (isset($seo['keywords'])) {
            $seo['keywords'] = array_slice(array_values(array_unique(array_filter(array_map(fn ($k) => Str::limit(trim((string) $k), 60, ''), (array) $seo['keywords'])))), 0, 10);
        }
        if (! empty($seo['canonical']) && ! preg_match('~^https?://~i', $seo['canonical'])) {
            throw ValidationException::withMessages(['data.seo.canonical' => __('Canonical to\'liq manzil bo\'lishi kerak (https://...).')]);
        }

        return array_filter($seo, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /** @return array<string, mixed> */
    private function snapshot(EntryTranslation $t): array
    {
        return [
            ...Arr::only($t->attributesToArray(), ['title', 'slug', 'excerpt']),
            'blocks' => $t->blocks, 'status' => $t->status->value,
            'published_at' => $t->published_at?->toIso8601String(), 'seo' => $t->seo, 'fields' => $t->fields,
        ];
    }

    private function storeRevision(EntryTranslation $t, User $user): void
    {
        $t->revisions()->create(['user_id' => $user->id, 'data' => $this->snapshot($t)]);
        $keep = (int) config('cms.revisions_keep');
        $old = Revision::where('entry_translation_id', $t->id)->latest('id')->skip($keep)->take(100)->pluck('id');
        Revision::whereIn('id', $old)->delete();
    }

    /** @return list<int> yozuv va uning ichki sahifalari */
    private function branch(Entry $entry): array
    {
        return [$entry->id, ...($entry->type === EntryType::Page ? Urls::descendantIds($entry) : [])];
    }

    /** @param list<int> $ids @return array<int, string> nashrdagi tarjima id => yo'l */
    private function livePaths(array $ids): array
    {
        return EntryTranslation::live()->with('entry')->whereIn('entry_id', $ids)->get()
            ->mapWithKeys(fn (EntryTranslation $t) => [$t->id => Urls::path($t)])->all();
    }

    /** @param list<int> $ids @param array<int, string> $before */
    private function handleMoves(array $ids, array $before, bool $redirect): void
    {
        $after = $this->livePaths($ids);
        foreach ($after as $id => $path) {
            RedirectService::release($path);
            if ($redirect && isset($before[$id]) && $before[$id] !== $path) {
                RedirectService::moved($before[$id], $path);
            }
        }
    }
}
