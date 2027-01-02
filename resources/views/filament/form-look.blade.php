{{-- Tanlangan elementning uslubi: qiymatlar style.parts ichida, public/cms/form-builder.js dagi look() --}}
@php $groups = ['text' => __('Matn'), 'box' => __('Fon va chegara'), 'room' => __('Oraliq')]; $states = ['base' => __('Oddiy'), 'hover' => __('Ustida'), 'focus' => __('Tanlanganda'), 'phone' => __('Telefon'), 'dark' => __('Qorong\'i')]; @endphp
<div class="cms-look">
    <div class="cms-seg" role="group" aria-label="{{ __('Qayerga') }}" x-show="current?.field"><div>
        <button type="button" x-on:click="only = true" x-bind:aria-pressed="only.toString()">{{ __('Shu maydonga') }}</button><button type="button" x-on:click="only = false" x-bind:aria-pressed="(! only).toString()">{{ __('Hammasiga') }}</button>
    </div></div>
    <div class="cms-look-parts" role="group" aria-label="{{ __('Element') }}" x-show="choices.length > 1">
        <template x-for="name in choices" x-bind:key="name"><button type="button" x-on:click="pickPart(name)" x-bind:aria-pressed="(part === name).toString()" x-text="parts[name].text"></button></template>
    </div>
    <div class="cms-seg cms-look-when" role="group" aria-label="{{ __('Holati') }}"><div>
        @foreach ($states as $key => $text)<button type="button" x-show="parts[part].states.includes(@js($key))" x-on:click="pickWhen(@js($key))" x-bind:aria-pressed="(when === @js($key)).toString()">{{ $text }}<i x-show="Object.keys(look[@js($key)] ?? {}).length" aria-hidden="true"></i></button>@endforeach
    </div></div>
    @foreach ($groups as $group => $title)
        <details open x-show="parts[part].props.some((p) => @js(array_keys(array_filter($props, fn ($p) => $p['group'] === $group))).includes(p))">
            <summary>{{ $title }}</summary>
            @foreach ($props as $key => $p)
                @continue ($p['group'] !== $group)
                <div class="cms-look-row" x-show="parts[part].props.includes(@js($key))" x-bind:class="has(@js($key)) && 'is-set'">
                    <span id="look-{{ $key }}">{{ $p['text'] }}</span>
                    @if ($p['type'] === 'colour')
                        <div><input type="color" aria-labelledby="look-{{ $key }}" x-bind:value="solid(get(@js($key)) || seen[@js($key)])" x-on:input="set(@js($key), $event.target.value)">
                            <input type="text" maxlength="11" spellcheck="false" autocomplete="off" aria-labelledby="look-{{ $key }}" x-bind:value="get(@js($key))" x-bind:placeholder="seen[@js($key)] || ''" x-on:change="paintText(@js($key), $event.target)"></div>
                    @elseif ($p['type'] === 'px')
                        <div><input type="range" min="{{ $p['min'] }}" max="{{ $p['max'] }}" step="{{ $p['step'] }}" aria-labelledby="look-{{ $key }}" x-bind:value="get(@js($key)) === '' ? seen[@js($key)] ?? 0 : get(@js($key))" x-on:input="set(@js($key), + $event.target.value)">
                            <input type="number" min="{{ $p['min'] }}" max="{{ $p['max'] }}" step="{{ $p['step'] }}" aria-labelledby="look-{{ $key }}" x-bind:value="get(@js($key))" x-bind:placeholder="seen[@js($key)] ?? ''" x-on:change="set(@js($key), $event.target.value === '' ? '' : Math.min({{ $p['max'] }}, Math.max({{ $p['min'] }}, + $event.target.value)))"></div>
                    @else
                        <div><select aria-labelledby="look-{{ $key }}" x-bind:value="get(@js($key))" x-on:change="set(@js($key), $event.target.value)"><option value="">{{ __('O\'zgarmagan') }}</option>@foreach ($p['options'] as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach</select></div>
                    @endif
                    <button type="button" x-on:click="set(@js($key), '')" x-bind:disabled="! has(@js($key))" aria-label="{{ __('Tozalash') }}: {{ $p['text'] }}">{{ \Filament\Support\generate_icon_html('heroicon-m-x-mark') }}</button>
                </div>
            @endforeach
        </details>
    @endforeach
    <details class="cms-fb-code" open><summary>{{ __('CSS kodi') }}</summary>
        <p class="cms-node-error" role="alert" x-show="errors['part:' + target]" x-text="errors['part:' + target]"></p>
        <template x-for="name in [target]" x-bind:key="name">
            <div class="fi-fo-code-editor cms-fb-editor is-small" x-bind:class="errors['part:' + target] && 'is-bad'">
                <div x-load x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('code-editor', 'filament/forms') }}"
                    x-data="codeEditorFormComponent({ canWrap: true, isDisabled: false, isLive: false, isLiveDebounced: false, isLiveOnBlur: false, label: @js(__('CSS kodi')), liveDebounce: null, language: 'css', state: '' })"
                    x-modelable="state" x-model="codes[name]"><div x-ref="editor"></div></div>
            </div>
        </template>
        <p class="cms-note">{{ __('Masalan: :code', ['code' => 'opacity: .9;']) }} <code>&amp;:hover { opacity: 1; }</code></p>
    </details>
    <template x-for="text in dim" x-bind:key="text"><p class="cms-note cms-fb-dim" role="status" x-text="text"></p></template>
    <div class="cms-node-actions"><button type="button" class="is-danger" x-show="style.parts[target]" x-on:click="wipe()">{{ __('Shu elementni tozalash') }}</button></div>
</div>
