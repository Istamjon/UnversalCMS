@php
    use App\Enums\EntryType;
    $path = $getStatePath();
    $columns = [
        'content.view' => __('Ko\'rish'), 'content.own' => __('O\'zinikini yozish'), 'content.edit' => __('Hammasini tahrirlash'),
        'seo.edit' => __('SEO'), 'content.publish' => __('Nashr qilish'), 'content.delete' => __('O\'chirish'),
    ];
    $groups = [
        __('Media va sayt') => [
            'media.upload' => [__('Fayl yuklash'), __('Media kutubxonasiga qo\'shadi va o\'z fayllarini tahrirlaydi')],
            'media.manage' => [__('Medianing hammasi'), __('Papkalar, boshqalarning fayllari va o\'chirish')],
            'structure.manage' => [__('Menyu, vidjet va kategoriyalar'), ''],
            'forms.manage' => [__('Formalar'), __('Formalarni tuzadi va ko\'rinishini sozlaydi')],
            'submissions.manage' => [__('Arizalar'), __('Mijozlarning ism va aloqa ma\'lumotini ko\'radi')],
            'seo.manage' => [__('Redirectlar'), ''],
        ],
        __('Boshqaruv') => [
            'users.manage' => [__('Foydalanuvchilar va rollar'), __('Faqat o\'zidagi ruxsatlarni bera oladi')],
            'settings.manage' => [__('Sozlamalar'), __('Sayt, pochta, tillar, temalar, API kalitlari va jurnal')],
            'system.manage' => [__('Zaxira, yangilash, tema o\'rnatish va HTML kodi'), __('Saytning hamma ma\'lumotiga kirish beradi')],
        ],
    ];
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    {{-- Kattasi belgilansa, kichigi ham belgilanadi. Kichigi olib tashlansa, kattasi ham. --}}
    <div class="cms-perms" x-data="{
        needs: @js(['content.own' => ['content.view'], 'content.edit' => ['content.view', 'content.own'], 'seo.edit' => ['content.view'], 'content.publish' => ['content.view'], 'content.delete' => ['content.view'], 'media.manage' => ['media.upload']]),
        sync(e) {
            const [name, type] = e.target.value.split(':'), full = (n) => type ? n + ':' + type : n;
            const list = new Set($wire.$get(@js($path)) ?? []), on = e.target.checked;
            const related = on ? (this.needs[name] ?? []) : Object.keys(this.needs).filter((n) => this.needs[n].includes(name));
            [name, ...related].forEach((n) => on ? list.add(full(n)) : list.delete(full(n)));
            $wire.$set(@js($path), [...list], false);
        },
    }">
        <div class="cms-perm-scroll">
            <table class="cms-perm-table">
                <thead><tr><th scope="col">{{ __('Kontent') }}</th>@foreach ($columns as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach (EntryType::active() as $type)
                        <tr><th scope="row">{{ $type->plural() }}</th>
                            @foreach ($columns as $ability => $label)
                                @php $key = $ability.':'.$type->value; @endphp
                                <td><label><input type="checkbox" class="fi-checkbox-input" value="{{ $key }}" aria-label="{{ $type->plural() }}: {{ $label }}" x-bind:checked="($wire.$get(@js($path)) ?? []).includes(@js($key))" x-on:change="sync($event)" @disabled($locked || ! in_array($key, $reach, true))><span aria-hidden="true">{{ $label }}</span></label></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="cms-perm-groups">
            @foreach ($groups as $title => $items)
                <fieldset><legend>{{ $title }}</legend>
                    @foreach ($items as $key => [$label, $help])
                        <label><input type="checkbox" class="fi-checkbox-input" value="{{ $key }}" x-bind:checked="($wire.$get(@js($path)) ?? []).includes(@js($key))" x-on:change="sync($event)" @disabled($locked || ! in_array($key, $reach, true))>
                            <span><b>{{ $label }}</b>@if ($help)<small>{{ $help }}</small>@endif</span></label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
    </div>
</x-dynamic-component>
