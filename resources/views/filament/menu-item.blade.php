{{-- Bitta menyu bandi. $v: Alpine o'zgaruvchisining nomi (node1, node2...), $level: daraja --}}
@php
    use App\Cms\Languages;
    use function Filament\Support\generate_icon_html;
@endphp
<div class="cms-node" x-bind:class="{ 'is-open': open === {{ $v }}.id, 'is-bad': errors[{{ $v }}.id] || {{ $v }}.info.gone }">
    <button type="button" class="cms-node-grip" x-bind:data-grip="{{ $v }}.id" x-bind:aria-label="@js(__('Ko\'chirish')) + ': ' + title({{ $v }})" title="{{ __('Suring yoki strelka tugmalarini bosing') }}" aria-describedby="cms-menu-keys" x-on:keydown="key($event, {{ $v }}.id)">
        <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M5 2h2v2H5zm4 0h2v2H9zM5 7h2v2H5zm4 0h2v2H9zm-4 5h2v2H5zm4 0h2v2H9z"/></svg>
    </button>
    <button type="button" class="cms-node-head" x-on:click="open = open === {{ $v }}.id ? null : {{ $v }}.id" x-bind:aria-expanded="(open === {{ $v }}.id).toString()">
        <span class="cms-node-title" x-text="title({{ $v }})"></span>
        <span class="cms-node-meta">
            <template x-if="{{ $v }}.info.gone"><span class="cms-chip cms-chip-gone">{{ __('O\'chirilgan') }}</span></template>
            <template x-if="! {{ $v }}.info.gone && {{ $v }}.kind !== 'url' && ! {{ $v }}.info.live.length"><span class="cms-chip">{{ __('Nashr qilinmagan') }}</span></template>
            @foreach ($languages as $code => $name)
                <template x-if="missing({{ $v }}, @js($code))"><span class="cms-node-miss" x-bind:title="{{ $v }}.kind === 'url' ? @js(__(':value: matni yozilmagan', ['value' => $name])) : @js(__(':value: saytda chiqmaydi', ['value' => $name]))">{{ Languages::mark($code) }}</span></template>
            @endforeach
            <span x-text="{{ $v }}.info.type"></span>
        </span>
        {{ generate_icon_html('heroicon-m-chevron-down') }}
    </button>
    <template x-if="open === {{ $v }}.id">
        <div class="cms-node-body">
            <p class="cms-node-error" role="alert" x-show="errors[{{ $v }}.id]" x-text="errors[{{ $v }}.id]"></p>
            <p class="cms-node-error" x-show="{{ $v }}.info.gone">{{ __('Bu band saytda chiqmaydi. Olib tashlang yoki savatdan tiklang.') }}</p>
            <template x-if="{{ $v }}.kind === 'url'">
                <label class="cms-field"><span>{{ __('Havola') }}</span><input type="text" inputmode="url" x-model="{{ $v }}.url" maxlength="500" x-on:input="delete errors[{{ $v }}.id]"></label>
            </template>
            <template x-if="{{ $v }}.info.path"><p class="cms-node-path"><a x-bind:href="{{ $v }}.info.path" target="_blank" rel="noopener" x-text="{{ $v }}.info.path"></a></p></template>
            <div class="cms-node-labels">
                @foreach ($languages as $code => $name)
                    <label class="cms-field cms-field-lang"><span class="fi-sr-only">{{ $name }}</span>{{ Languages::mark($code) }}<input type="text" maxlength="120" x-model="{{ $v }}.label[@js($code)]" x-bind:placeholder="hint({{ $v }}, @js($code))" x-on:input="delete errors[{{ $v }}.id]"></label>
                @endforeach
            </div>
            <label class="cms-check"><input type="checkbox" class="fi-checkbox-input" x-model="{{ $v }}.new_tab"><span>{{ __('Yangi oynada ochilsin') }}</span></label>
            <div class="cms-node-actions">
                @foreach (['up' => __('Yuqoriga'), 'down' => __('Pastga'), ...($level > 1 ? ['out' => __('Tashqariga')] : []), ...($level < \App\Cms\Menus::DEPTH ? ['in' => __('Ichkariga')] : [])] as $way => $text)
                    <button type="button" x-on:click="move({{ $v }}.id, @js($way))" x-bind:disabled="! can({{ $v }}.id, @js($way))">{{ $text }}</button>
                @endforeach
                <button type="button" class="is-danger" x-on:click="remove({{ $v }}.id)">{{ __('Olib tashlash') }}</button>
            </div>
        </div>
    </template>
</div>
