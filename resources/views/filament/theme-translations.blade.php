@php use App\Cms\Languages; @endphp
<x-filament-panels::page>
    <form class="cms-texts" wire:submit="save" x-data="{
            search: '', only: false, dirty: false,
            match(row) { return (! this.only || row.dataset.missing === '1') && (row.dataset.text + ' ' + row.querySelector('textarea').value).toLowerCase().includes(this.search.trim().toLowerCase()) },
            reset(row, text) { const field = row.querySelector('textarea'); field.value = text; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus() },
        }" x-on:input="if ($event.target.matches('textarea')) dirty = true" x-on:texts-saved.window="dirty = false" x-on:beforeunload.window="if (dirty) $event.preventDefault()"
        x-on:keydown.ctrl.s.prevent="$wire.save()" x-on:keydown.meta.s.prevent="$wire.save()">
        <div class="cms-texts-bar">
            <nav class="cms-menu-tabs" aria-label="{{ __('Tillar') }}">
                @foreach ($languages as $code => $name)<a href="{{ static::getUrl(['lang' => $code]) }}" @if ($code === $lang) aria-current="page" @endif>{{ Languages::mark($code) }}{{ $name }}</a>@endforeach
            </nav>
            <input type="search" class="cms-menu-search" aria-label="{{ __('Qidirish') }}" placeholder="{{ __('Qidirish') }}" x-model="search">
        </div>
        @if ($missing)<label class="cms-check"><input type="checkbox" class="fi-checkbox-input" x-model="only">{{ __('Faqat tarjimasizlari (:count)', ['count' => $missing]) }}</label>@endif
        @foreach ($groups as $title => $rows)
            <section class="cms-texts-group" aria-labelledby="texts-{{ $loop->index }}">
                <h2 id="texts-{{ $loop->index }}">{{ $title }}</h2>
                @foreach ($rows as $row)
                    @php $path = 'texts.'.$row['key']; $id = 'text-'.str_replace('.', '-', $row['key']); $now = data_get($texts, $row['key']); @endphp
                    <div class="cms-text-row" wire:key="{{ $lang.$row['key'] }}" data-text="{{ $row['source'].' '.$row['key'] }}" data-missing="{{ $row['builtin'] === '' && ! $row['changed'] ? 1 : 0 }}" x-show="match($el)">
                        <label for="{{ $id }}">{{ $row['source'] }}<small>{{ $row['key'] }}</small></label>
                        <div>
                            <textarea id="{{ $id }}" rows="{{ mb_strlen($row['source']) > 60 ? 2 : 1 }}" maxlength="{{ \App\Cms\Theme\SiteTexts::MAX }}" lang="{{ Languages::hreflang($lang) }}" wire:model="{{ $path }}" placeholder="{{ $row['builtin'] ?: __('Tarjima yo\'q') }}"
                                @error($path) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror></textarea>
                            @error($path)<p class="cms-node-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>@enderror
                            @if ($row['changed'] && $row['builtin'] !== '')<button type="button" class="cms-text-reset" x-on:click="reset($el.closest('.cms-text-row'), @js($row['builtin']))">{{ __('Asliga qaytarish') }}<span class="fi-sr-only">: {{ $row['source'] }}</span></button>@endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endforeach
        <div class="cms-menu-save">
            <x-filament::button type="submit">{{ __('Saqlash') }}</x-filament::button>
            <span class="cms-note" x-show="dirty" x-cloak>{{ __('Saqlanmagan o\'zgarish bor') }}</span>
        </div>
    </form>
</x-filament-panels::page>
