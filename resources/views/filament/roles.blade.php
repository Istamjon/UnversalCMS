@php
    use App\Cms\Access\Roles;
    use App\Cms\Languages;
    use App\Enums\EntryType;
    use App\Filament\Pages\EditRole;
    use App\Filament\Resources\Users\UserResource;
@endphp
<x-filament-panels::page>
    <div class="cms-roles">
        @foreach ($roles as $slug => $role)
            @php
                $has = fn (string $ability) => in_array($ability, $role['abilities'], true);
                $lines = [];
                foreach (EntryType::active() as $type) {
                    $t = ':'.$type->value;
                    $lines[$type->plural()] = match (true) {
                        $has('content.edit'.$t) && $has('content.publish'.$t) => __('Yozadi va nashr qiladi'),
                        $has('content.edit'.$t) => __('Hammasini tahrirlaydi'),
                        $has('content.own'.$t) && $has('content.publish'.$t) => __('O\'zinikini nashr qiladi'),
                        $has('content.own'.$t) => __('O\'zinikini yozadi'),
                        $has('seo.edit'.$t) => __('Faqat SEO'),
                        $has('content.view'.$t) => __('Faqat ko\'radi'),
                        default => null,
                    };
                }
                $rest = array_filter([
                    __('Media') => $has('media.upload'), __('Menyu, vidjet va kategoriyalar') => $has('structure.manage'), __('Formalar') => $has('forms.manage'), __('Arizalar') => $has('submissions.manage'), __('Redirectlar') => $has('seo.manage'),
                    __('Foydalanuvchilar') => $has('users.manage'), __('Sozlamalar') => $has('settings.manage'), __('Tizim') => $has('system.manage'),
                ]);
                $n = (int) ($counts[$slug] ?? 0);
                $locked = Roles::locked(auth()->user(), $slug);
            @endphp
            <section class="cms-role" aria-labelledby="role-{{ $slug }}">
                <div class="cms-role-head">
                    <h2 id="role-{{ $slug }}"><a href="{{ EditRole::getUrl(['role' => $slug]) }}">{{ $role['name'] }}</a></h2>
                    @if ($role['changed'])<span class="cms-chip">{{ __('O\'zgartirilgan') }}</span>@endif
                    <a class="cms-role-users" href="{{ UserResource::getUrl('index', ['filters' => ['role' => ['value' => $slug]]]) }}">{{ __(':value ta foydalanuvchi', ['value' => $n]) }}</a>
                </div>
                <dl>
                    @foreach (array_filter($lines) as $label => $text)<div><dt>{{ $label }}</dt><dd>{{ $text }}</dd></div>@endforeach
                    @if ($rest)<div><dt>{{ __('Bo\'limlar') }}</dt><dd>{{ implode(', ', array_keys($rest)) }}</dd></div>@endif
                    <div><dt>{{ __('Tillar') }}</dt><dd>@if (count($open = Roles::localesOf($slug, [])) < Languages::all()->count()){{ Languages::marks($open) }}@else {{ __('Hammasi') }} @endif</dd></div>
                </dl>
                <div class="cms-role-actions">
                    <x-filament::link size="sm" :icon="$locked ? 'heroicon-m-eye' : 'heroicon-m-pencil-square'" :href="EditRole::getUrl(['role' => $slug])">{{ $locked ? __('Ko\'rish') : __('Tahrirlash') }}<span class="fi-sr-only">: {{ $role['name'] }}</span></x-filament::link>
                    <x-filament::link size="sm" color="gray" icon="heroicon-m-document-duplicate" :href="EditRole::getUrl(['role' => 'new', 'from' => $slug])">{{ __('Nusxa olish') }}<span class="fi-sr-only">: {{ $role['name'] }}</span></x-filament::link>
                    @if (! $locked && ($role['builtin'] ? $role['changed'] : ! $n)){{ ($this->removeAction)(['role' => $slug]) }}@endif
                </div>
            </section>
        @endforeach
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
