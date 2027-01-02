@php
    use App\Cms\Forms\FormSchema;
    use App\Cms\Forms\FormStyle;
    use App\Cms\Languages;
    use function Filament\Support\generate_icon_html;
    $asset = fn (string $file) => '/cms/'.$file.'?v='.config('cms.version').'-'.@filemtime(public_path('cms/'.$file));
    $icons = ['name' => 'user', 'email' => 'envelope', 'tel' => 'phone', 'text' => 'pencil', 'textarea' => 'bars-3-bottom-left', 'number' => 'hashtag', 'date' => 'calendar-days', 'select' => 'chevron-up-down', 'radio' => 'check-circle', 'checks' => 'list-bullet', 'consent' => 'shield-check', 'note' => 'information-circle'];
    $spans = [12 => __('To\'liq'), 8 => '2/3', 6 => '1/2', 4 => '1/3', 3 => '1/4'];
    $grip = '<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M5 2h2v2H5zm4 0h2v2H9zM5 7h2v2H5zm4 0h2v2H9zm-4 5h2v2H5zm4 0h2v2H9z"/></svg>';
    $choices = [
        'fields' => [__('Turi'), ['outline' => __('Chiziq ichida'), 'filled' => __('To\'ldirilgan'), 'line' => __('Pastki chiziq')]],
        'labels' => [__('Maydon nomi'), ['top' => __('Ustida'), 'left' => __('Chapida')]],
        'size' => [__('O\'lcham'), ['s' => __('Kichik'), 'm' => __('O\'rta'), 'l' => __('Katta')]],
        'gap' => [__('Oraliq'), ['s' => __('Zich'), 'm' => __('O\'rta'), 'l' => __('Keng')]],
        'button' => [__('Tugma kengligi'), ['auto' => __('Matniga qarab'), 'full' => __('To\'liq')]],
        'align' => [__('Tugma joyi'), ['left' => __('Chapda'), 'center' => __('O\'rtada'), 'right' => __('O\'ngda')]],
        'padding' => [__('Ichki chet'), ['none' => __('Yo\'q'), 's' => __('Kichik'), 'm' => __('O\'rta'), 'l' => __('Katta')]],
        'progress' => [__('Bosqichlar ko\'rinishi'), ['numbers' => __('Raqamlar'), 'bar' => __('Chiziq'), 'text' => __('Matn')]],
    ];
    $pick = fn (string $key) => view('filament.form-choice', ['key' => $key, 'label' => $choices[$key][0], 'options' => $choices[$key][1]]);
@endphp
<x-filament-panels::page>
    <link rel="stylesheet" href="{{ $asset('form-builder.css') }}">
    <script src="{{ $asset('form-builder.js') }}"></script>
    <div class="cms-fb" wire:ignore x-data="cmsFormBuilder(@js($config))" x-on:keydown.ctrl.s.prevent="save()" x-on:keydown.meta.s.prevent="save()" x-on:keydown.window="keys($event)" x-bind:class="dragging && 'is-dragging'">
        <div class="cms-menu-tabs cms-fb-tabs" role="group" aria-label="{{ __('Bo\'limlar') }}">
            @foreach (['fields' => __('Maydonlar'), 'style' => __('Uslub'), 'settings' => __('Yuborish')] as $key => $text)
                <button type="button" x-on:click="tab = @js($key)" x-bind:aria-pressed="(tab === @js($key)).toString()">{{ $text }}<b x-show="bad(@js($key))" x-cloak title="{{ __('Xato bor') }}">!</b></button>
            @endforeach
        </div>

        {{-- Maydonlar --}}
        <div class="cms-fb-work" x-show="tab === 'fields'">
            <section class="cms-fb-side" x-ref="side">
                <div x-show="! current">
                    <h2>{{ __('Maydon qo\'shish') }}</h2>
                    <div class="cms-seg cms-fb-aim" role="group" aria-label="{{ __('Qaysi bosqichga') }}" x-show="steps.length > 1"><span>{{ __('Qaysi bosqichga') }}</span><div>
                        <template x-for="(step, s) in steps" x-bind:key="step.id"><button type="button" x-on:click="aim = step.id" x-bind:aria-label="stepName(s)" x-bind:aria-pressed="(target === step).toString()" x-text="s + 1"></button></template>
                    </div></div>
                    <div class="cms-fb-palette" x-init="palette($el)">
                        @foreach ($types as $type => $text)
                            <button type="button" data-type="{{ $type }}" x-on:click="add(@js($type))" x-bind:disabled="full">{{ generate_icon_html('heroicon-o-'.$icons[$type]) }}<span>{{ $text }}</span></button>
                        @endforeach
                    </div>
                    <p class="cms-note">{{ __('Bosing yoki formaga suring.') }}</p>
                </div>
                <template x-if="current?.field">
                    <div class="cms-fb-edit" x-bind:key="current.field.id" x-on:keydown.escape="close()">
                        <h2><button type="button" x-on:click="close()" aria-label="{{ __('Orqaga') }}">{{ generate_icon_html('heroicon-m-chevron-left') }}</button><span tabindex="-1" data-focus x-text="types[current.field.type]"></span></h2>
                        <p class="cms-node-error" role="alert" x-show="errors[current.field.id]" x-text="errors[current.field.id]"></p>
                        <template x-if="current.field.type !== 'note'"><div>@include('filament.form-langs', ['model' => 'current.field.label', 'label' => __('Maydon nomi'), 'max' => 300, 'error' => 'current.field.id'])</div></template>
                        <template x-if="current.field.type === 'note'"><div>@include('filament.form-langs', ['model' => 'current.field.label', 'label' => __('Matn'), 'max' => 1000, 'area' => true, 'error' => 'current.field.id'])</div></template>
                        <label class="cms-check" x-show="current.field.type !== 'note'"><input type="checkbox" class="fi-checkbox-input" x-model="current.field.required"><span>{{ __('To\'ldirish shart') }}</span></label>
                        <div class="cms-seg" role="group" aria-label="{{ __('Kengligi') }}"><span>{{ __('Kengligi') }}</span><div>
                            @foreach ($spans as $span => $text)<button type="button" x-on:click="current.field.span = {{ $span }}" x-bind:aria-pressed="(current.field.span === {{ $span }}).toString()">{{ $text }}</button>@endforeach
                        </div></div>
                        <template x-if="isChoice(current.field)">
                            <div class="cms-fb-options">
                                <h3>{{ __('Variantlar') }}</h3>
                                <template x-for="(option, i) in current.field.options" x-bind:key="option.key">
                                    <div class="cms-fb-option">
                                        <div>
                                            @foreach ($languages as $code => $name)
                                                <label class="cms-field cms-field-lang"><span class="fi-sr-only" x-text="(i + 1) + ', ' + @js($name)"></span>{{ Languages::mark($code) }}<input type="text" autocomplete="off" maxlength="200" x-model="option.label[@js($code)]" x-on:input="delete errors[current.field.id]" x-on:keydown.enter.prevent="addOption()"></label>
                                            @endforeach
                                        </div>
                                        <div>
                                            <button type="button" x-on:click="swap(current.field.options, i, -1)" x-bind:disabled="i === 0" aria-label="{{ __('Yuqoriga') }}">{{ generate_icon_html('heroicon-m-chevron-up') }}</button>
                                            <button type="button" x-on:click="swap(current.field.options, i, 1)" x-bind:disabled="i === current.field.options.length - 1" aria-label="{{ __('Pastga') }}">{{ generate_icon_html('heroicon-m-chevron-down') }}</button>
                                            <button type="button" class="is-danger" x-on:click="current.field.options.splice(i, 1)" x-bind:disabled="current.field.options.length === 1" aria-label="{{ __('Olib tashlash') }}">{{ generate_icon_html('heroicon-m-x-mark') }}</button>
                                        </div>
                                    </div>
                                </template>
                                <x-filament::button size="sm" color="gray" x-on:click="addOption()" x-bind:disabled="current.field.options.length >= limits.options">{{ __('Variant qo\'shish') }}</x-filament::button>
                            </div>
                        </template>
                        <template x-if="current.field.type === 'number'">
                            <div class="cms-fb-pair">
                                <label class="cms-field"><span>{{ __('Eng kichik') }}</span><input type="number" step="any" x-model="current.field.min" x-on:input="delete errors[current.field.id]"></label>
                                <label class="cms-field"><span>{{ __('Eng katta') }}</span><input type="number" step="any" x-model="current.field.max" x-on:input="delete errors[current.field.id]"></label>
                            </div>
                        </template>
                        <template x-if="current.field.type === 'consent'"><div>@include('filament.form-langs', ['model' => 'current.field.link', 'label' => __('Shartlar sahifasi havolasi'), 'max' => 500, 'hint' => __('/sahifa yoki https://...'), 'error' => 'current.field.id'])</div></template>
                        <template x-if="current.field.type !== 'note'">
                            <details class="cms-fb-more"><summary>{{ __('Qo\'shimcha') }}</summary>
                                <template x-if="! ['radio', 'checks', 'consent', 'date'].includes(current.field.type)"><div>@include('filament.form-langs', ['model' => 'current.field.placeholder', 'label' => __('Maydon ichidagi namuna'), 'max' => 200])</div></template>
                                @include('filament.form-langs', ['model' => 'current.field.help', 'label' => __('Maydon ostidagi izoh'), 'max' => 300])
                                <p class="cms-note">{{ __('API kodi') }}: <code x-text="current.field.key"></code></p>
                            </details>
                        </template>
                        <div class="cms-node-actions">
                            <button type="button" x-on:click="move(current.field.id, -1)" x-bind:disabled="! can(current.field.id, -1)">{{ __('Oldinga') }}</button>
                            <button type="button" x-on:click="move(current.field.id, 1)" x-bind:disabled="! can(current.field.id, 1)">{{ __('Keyinga') }}</button>
                            <button type="button" x-on:click="copy(current.field.id)" x-bind:disabled="full">{{ __('Nusxa') }}</button>
                            <button type="button" class="is-danger" x-on:click="remove(current.field.id)">{{ __('O\'chirish') }}</button>
                        </div>
                    </div>
                </template>
                <template x-if="current && ! current.field">
                    <div class="cms-fb-edit" x-on:keydown.escape="close()">
                        <h2><button type="button" x-on:click="close()" aria-label="{{ __('Orqaga') }}">{{ generate_icon_html('heroicon-m-chevron-left') }}</button><span tabindex="-1" data-focus x-text="stepName(current.index)"></span></h2>
                        @include('filament.form-langs', ['model' => 'current.step.title', 'label' => __('Bosqich nomi'), 'max' => 120])
                        <div class="cms-node-actions">
                            <button type="button" x-on:click="swap(steps, current.index, -1)" x-bind:disabled="current.index === 0">{{ __('Yuqoriga') }}</button>
                            <button type="button" x-on:click="swap(steps, current.index, 1)" x-bind:disabled="current.index === steps.length - 1">{{ __('Pastga') }}</button>
                            <button type="button" class="is-danger" x-on:click="removeStep(current.index)">{{ __('Bosqichni olib tashlash') }}</button>
                        </div>
                        <p class="cms-note">{{ __('Maydonlari qo\'shni bosqichga o\'tadi.') }}</p>
                    </div>
                </template>
            </section>

            <section class="cms-fb-canvas" aria-label="{{ __('Forma') }}">
                <p class="fi-sr-only" id="cms-fb-keys">{{ __('Tutqichni tanlab, strelkalar bilan ko\'chiring.') }}</p>
                <template x-for="(step, s) in steps" x-bind:key="step.id">
                    <div class="cms-fb-step" x-bind:class="errors[step.id] && 'is-bad'">
                        <div class="cms-fb-step-head">
                            <button type="button" x-show="steps.length > 1" x-on:click="select(step.id)" x-bind:aria-pressed="(picked === step.id).toString()"><small x-text="texts.step.replace(':value', s + 1)"></small><b x-text="say(step.title) || @js(__('Nom berish'))"></b></button>
                            <div class="cms-seg" role="group" aria-label="{{ __('Ustunlar') }}" x-show="step.fields.length"><span>{{ __('Ustunlar') }}</span><div>
                                @foreach ([1 => 12, 2 => 6, 3 => 4, 4 => 3] as $n => $span)<button type="button" x-on:click="columns(step, {{ $span }})" x-bind:aria-pressed="(columnsOf(step) === {{ $span }}).toString()">{{ $n }}</button>@endforeach
                            </div></div>
                        </div>
                        <p class="cms-node-error" role="alert" x-show="errors[step.id]" x-text="errors[step.id]"></p>
                        <ul class="cms-fb-grid" x-bind:data-step="step.id" data-hint="{{ __('Maydonni shu yerga suring yoki ro\'yxatdan bosing') }}" x-init="sortable($el)">
                            <template x-for="field in step.fields" x-bind:key="field.id">
                                <li x-bind:data-id="field.id" x-bind:style="`--span:${field.span}`" x-bind:class="{ 'is-picked': picked === field.id, 'is-bad': errors[field.id] }">
                                    <button type="button" class="cms-node-grip" x-bind:data-grip="field.id" x-bind:aria-label="@js(__('Ko\'chirish')) + ': ' + (say(field.label) || types[field.type])" aria-describedby="cms-fb-keys" x-on:keydown="key($event, field.id)">{!! $grip !!}</button>
                                    <button type="button" class="cms-fb-field" x-on:click="select(field.id)" x-bind:aria-pressed="(picked === field.id).toString()">
                                        <span><span x-text="say(field.label) || '...'"></span><i x-show="field.required" title="{{ __('To\'ldirish shart') }}">*</i></span>
                                        <small class="fi-sr-only" x-text="types[field.type]"></small>
                                        @include('filament.form-mock')
                                        <small class="cms-fb-miss">@foreach ($languages as $code => $name)<template x-if="! field.label[@js($code)]?.trim()"><span class="cms-node-miss" title="{{ __(':value: matni yozilmagan', ['value' => $name]) }}">{{ Languages::mark($code) }}</span></template>@endforeach</small>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <button type="button" class="cms-fb-send" x-on:click="tab = 'settings'" title="{{ __('Yuborish sozlamalari') }}" x-text="say(settings.button) || @js(__('site.form.send', [], $default))"></button>
                <x-filament::button color="gray" x-on:click="addStep()" x-bind:disabled="steps.length >= limits.steps">{{ __('Bosqich qo\'shish') }}</x-filament::button>
                <p class="fi-sr-only" role="status" x-text="said"></p>
            </section>
        </div>

        {{-- Uslub --}}
        <div class="cms-fb-work" x-show="tab === 'style'" x-cloak x-bind:class="mode === 'code' && 'is-code'">
            <section class="cms-fb-side cms-fb-style">
                <div class="cms-seg cms-fb-mode" role="group" aria-label="{{ __('Uslub') }}"><div>
                    @foreach (['code' => __('CSS kodi'), 'ready' => __('Tayyor uslublar')] as $key => $text)<button type="button" x-on:click="mode = @js($key)" x-bind:aria-pressed="(mode === @js($key)).toString()">{{ $text }}</button>@endforeach
                </div></div>
                <div x-show="mode === 'code'" class="cms-fb-code">
                    <p class="cms-node-error" role="alert" x-show="errors.css" x-text="errors.css"></p>
                    <div class="fi-fo-code-editor cms-fb-editor" wire:ignore x-bind:class="errors.css && 'is-bad'">
                        <div x-load="visible" x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('code-editor', 'filament/forms') }}"
                            x-data="codeEditorFormComponent({ canWrap: true, isDisabled: false, isLive: false, isLiveDebounced: false, isLiveOnBlur: false, label: @js(__('CSS kodi')), liveDebounce: null, language: 'css', state: '' })"
                            x-modelable="state" x-model="style.css"><div x-ref="editor"></div></div>
                    </div>
                    <template x-for="text in dim" x-bind:key="text"><p class="cms-note cms-fb-dim" role="status" x-text="text"></p></template>
                    <h2>{{ __('Nomlar') }}</h2>
                    <p class="cms-note">{{ __('Bosing, namunasi kod oxiriga qo\'shiladi.') }}</p>
                    <ul class="cms-fb-hooks"><template x-for="hook in hooks" x-bind:key="hook.name"><li><button type="button" x-on:click="insert(hook.code)"><span x-text="hook.text"></span><code x-text="hook.name"></code></button></li></template></ul>
                    <p class="cms-note">{{ __('Bitta maydon uchun') }}: <code>[data-field="<span x-text="steps[0]?.fields[0]?.key ?? 'name'"></span>"]</code></p>
                    <p class="cms-note">{{ __('Kod faqat shu formaga ta\'sir qiladi va tayyor uslubdan ustun turadi. Yorug\' va qorong\'i mavzu uchun: light-dark(#fff, #111).') }}</p>
                </div>
                <div x-show="mode === 'ready'">
                <p class="cms-note cms-fb-over" x-show="style.css.trim()">{{ __('Bu formada CSS kodi bor. Ikkalasi bir joyni belgilasa, kod ustun turadi.') }}</p>
                <h2>{{ __('Tayyor uslublar') }}</h2>
                <div class="cms-fb-presets">
                    @foreach (FormStyle::presetNames() as $key => $text)
                        @php $p = FormStyle::clean(FormStyle::PRESETS[$key]); @endphp
                        <button type="button" x-on:click="style = { ...JSON.parse(JSON.stringify(presets[@js($key)])), css: style.css }" x-bind:aria-pressed="same(@js($key)).toString()">
                            <span @class(['cms-fb-mini', 'is-'.$p['fields'], 'is-frame' => $p['frame']]) style="--r:{{ min(6, (int) ($p['radius'] ?? 4) / 2) }}px;--b:{{ $p['background'] ?: 'var(--c-card)' }};--a:{{ $p['accent'] ?: 'var(--c-mute)' }};--l:{{ $key === 'dark' ? '#8fa6d6' : '#8f9dbb' }}" aria-hidden="true"><i></i><i></i><b></b></span>{{ $text }}
                        </button>
                    @endforeach
                </div>
                <h2>{{ __('Ranglar') }}</h2>
                @foreach (['accent' => __('Tugma va belgilar'), 'background' => __('Forma foni'), 'text' => __('Matn'), 'field' => __('Maydon foni'), 'border' => __('Maydon chizig\'i')] as $key => $text)
                    <div class="cms-fb-color" @if (! in_array($key, ['accent', 'background'], true)) x-show="style.background" @endif>
                        <label><input type="color" x-bind:value="style.{{ $key }} || fallback(@js($key))" x-on:input="style.{{ $key }} = $event.target.value"><span>{{ $text }}<small x-text="style.{{ $key }} || @js(in_array($key, ['accent', 'background'], true) ? __('Temadan olinadi') : __('Avtomatik'))"></small></span></label>
                        <button type="button" x-show="style.{{ $key }}" x-on:click="style.{{ $key }} = ''" aria-label="{{ __('Tozalash') }}: {{ $text }}">{{ generate_icon_html('heroicon-m-x-mark') }}</button>
                        <p class="cms-note" role="status" x-show="fixed.{{ $key }}">{{ __('Fonda yomon o\'qiladi. Saytda chiqadigani:') }} <b class="cms-fb-dot" x-bind:style="`background:${fixed.{{ $key }}}`"></b> <span x-text="fixed.{{ $key }}"></span></p>
                    </div>
                @endforeach
                <p class="cms-note" x-show="! style.background">{{ __('Matn va maydon rangini tanlash uchun forma fonini belgilang.') }}</p>
                <h2>{{ __('Maydonlar') }}</h2>
                {{ $pick('fields') }}{{ $pick('labels') }}{{ $pick('size') }}{{ $pick('gap') }}
                <div class="cms-fb-range"><label><span>{{ __('Burchaklar') }}</span><output x-text="style.radius === null ? @js(__('Temadan olinadi')) : style.radius + ' px'"></output><input type="range" min="0" max="28" x-bind:value="style.radius ?? 8" x-on:input="style.radius = + $event.target.value"></label>
                    <button type="button" x-show="style.radius !== null" x-on:click="style.radius = null" aria-label="{{ __('Tozalash') }}: {{ __('Burchaklar') }}">{{ generate_icon_html('heroicon-m-x-mark') }}</button></div>
                <h2>{{ __('Forma') }}</h2>
                {{ $pick('padding') }}
                <label class="cms-check"><input type="checkbox" class="fi-checkbox-input" x-model="style.frame"><span>{{ __('Hoshiya') }}</span></label>
                <label class="cms-check"><input type="checkbox" class="fi-checkbox-input" x-model="style.shadow"><span>{{ __('Soya') }}</span></label>
                <h2>{{ __('Tugma') }}</h2>
                {{ $pick('button') }}<div x-show="style.button !== 'full'">{{ $pick('align') }}</div>
                <div x-show="steps.length > 1"><h2>{{ __('Bosqichlar') }}</h2>{{ $pick('progress') }}</div>
                </div>
            </section>
            <section class="cms-fb-show" aria-label="{{ __('Ko\'rinishi') }}">
                <div class="cms-fb-show-bar">
                    <div class="cms-seg" role="group" aria-label="{{ __('Ekran') }}"><div>
                        @foreach (['desktop' => __('Kompyuter'), 'phone' => __('Telefon')] as $key => $text)<button type="button" x-on:click="screen = @js($key)" x-bind:aria-pressed="(screen === @js($key)).toString()">{{ $text }}</button>@endforeach
                    </div></div>
                    <div class="cms-seg" role="group" aria-label="{{ __('Mavzu') }}"><div>
                        @foreach (['light' => __('Yorug\''), 'dark' => __('Qorong\'i')] as $key => $text)<button type="button" x-on:click="scheme = @js($key)" x-bind:aria-pressed="(scheme === @js($key)).toString()">{{ $text }}</button>@endforeach
                    </div></div>
                    @if (count($languages) > 1)
                        <div class="cms-seg" role="group" aria-label="{{ __('Til') }}"><div>@foreach ($languages as $code => $name)<button type="button" x-on:click="locale = @js($code)" x-bind:aria-pressed="(locale === @js($code)).toString()">{{ Languages::mark($code) }}</button>@endforeach</div></div>
                    @endif
                </div>
                <div class="cms-fb-frame" x-bind:class="'is-' + screen"><iframe x-ref="frame" title="{{ __('Ko\'rinishi') }}" data-src="{{ route('preview.form', ['form' => $form->getKey(), 'locale' => $default], false) }}"></iframe></div>
                <p class="cms-note">{{ __('Bu yerda yuborilgan javob saqlanmaydi.') }}</p>
            </section>
        </div>

        {{-- Yuborish --}}
        <div class="cms-fb-settings" x-show="tab === 'settings'" x-cloak>
            <section>
                <h2>{{ __('Yuborilganda') }}</h2>
                @include('filament.form-langs', ['model' => 'settings.button', 'label' => __('Tugma matni'), 'max' => 60, 'hint' => 'site.form.send'])
                @include('filament.form-langs', ['model' => 'settings.success', 'label' => __('Rahmat xabari'), 'max' => 500, 'area' => true, 'hint' => 'site.form.success'])
                <p class="cms-node-error" role="alert" x-show="errors.redirect" x-text="errors.redirect"></p>
                @include('filament.form-langs', ['model' => 'settings.redirect', 'label' => __('Xabar o\'rniga sahifa ochish'), 'max' => 500, 'hint' => __('/sahifa yoki https://...'), 'error' => '\'redirect\''])
            </section>
            <section>
                <h2>{{ __('Qabul qilish') }}</h2>
                @if ($canRoute)
                    <label class="cms-field"><span>{{ __('Arizalar uchun email') }}</span><input type="text" inputmode="email" autocomplete="off" maxlength="500" x-model="settings.recipients" x-on:input="delete errors.recipients" x-bind:aria-invalid="(!! errors.recipients).toString()"></label>
                    <p class="cms-node-error" role="alert" x-show="errors.recipients" x-text="errors.recipients"></p>
                    <p class="cms-note">{{ __('Bir nechtasini vergul bilan ajrating. Bo\'sh bo\'lsa, sozlamalardagi email.') }}</p>
                @endif
                @if ($canRoute)
                    <h2>{{ __('Telegram') }}</h2>
                    <label class="cms-check"><input type="checkbox" class="fi-checkbox-input" x-model="settings.telegram.on"><span>{{ __('Arizani Telegramga yuborish') }}</span></label>
                    <div x-show="settings.telegram.on">
                        <p class="cms-note">{{ $bot ? __('Umumiy bot sozlangan. Boshqasi kerak bo\'lsa, quyida yozing.') : __('Umumiy bot sozlanmagan. Shu forma uchun bot yozing.') }}
                            @if (\App\Filament\Pages\SiteSettings::canAccess())<a class="cms-link" href="{{ \App\Filament\Pages\SiteSettings::getUrl(['tab' => 'telegram']) }}">{{ __('Umumiy bot') }}</a>@endif</p>
                        <label class="cms-field"><span>{{ __('Bot tokeni') }}</span><input type="password" autocomplete="new-password" maxlength="80" x-model="settings.telegram.token" x-bind:placeholder="settings.telegram.saved ? @js(__('Saqlangan')) : @js($bot ? __('Umumiy bot') : '123456789:AA...')" x-on:input="delete errors.token" x-bind:aria-invalid="(!! errors.token).toString()"></label>
                        <p class="cms-node-error" role="alert" x-show="errors.token" x-text="errors.token"></p>
                        <p class="cms-note" x-show="settings.telegram.saved"><button type="button" class="cms-link" x-on:click="settings.telegram.saved = false">{{ __('Saqlangan tokenni o\'chirish') }}</button></p>
                        <label class="cms-field"><span>{{ __('Chat ID') }}</span><input type="text" autocomplete="off" maxlength="300" x-model="settings.telegram.chats" placeholder="{{ $chats ?: '123456789, -1001234567890' }}" x-on:input="delete errors.chats" x-bind:aria-invalid="(!! errors.chats).toString()"></label>
                        <p class="cms-node-error" role="alert" x-show="errors.chats" x-text="errors.chats"></p>
                        <ul class="cms-fb-chats" x-show="chats.length"><template x-for="chat in chats" x-bind:key="chat.id"><li><button type="button" x-on:click="addChat(chat.id)"><span x-text="chat.name"></span> <code x-text="chat.id"></code></button></li></template></ul>
                        <label class="cms-field"><span>{{ __('Xabar matni') }}</span><textarea class="cms-mono cms-fb-plain" rows="6" maxlength="2000" x-model="settings.telegram.template" placeholder="{{ \App\Cms\Forms\TelegramDelivery::TEMPLATE }}"></textarea></label>
                        <div class="cms-fb-marks">
                            @foreach (['form' => __('Forma'), 'fields' => __('Hamma javoblar'), 'page' => __('Sahifa'), 'time' => __('Vaqti'), 'panel' => __('Panel havolasi')] as $key => $text)<button type="button" x-on:click="mark(@js($key))">{{ $text }}</button>@endforeach
                            <template x-for="field in steps.flatMap((s) => s.fields).filter((f) => f.type !== 'note')" x-bind:key="field.id"><button type="button" x-on:click="mark(field.key)" x-text="say(field.label) || field.key"></button></template>
                        </div>
                        <p class="cms-note">{{ __('Bo\'sh bo\'lsa, hamma javoblar yuboriladi. <b>, <i>, <a> teglari ishlaydi.') }}</p>
                        <div class="cms-fb-tries"><x-filament::button size="sm" color="gray" x-on:click="telegram(false)" x-bind:disabled="trying">{{ __('Sinov xabari') }}</x-filament::button>
                            <x-filament::button size="sm" color="gray" x-on:click="telegram(true)" x-bind:disabled="trying">{{ __('Chatlarni topish') }}</x-filament::button></div>
                        <p role="status" x-show="tried.text" x-bind:class="tried.ok ? 'cms-fb-ok' : 'cms-node-error'" x-text="tried.text"></p>
                    </div>
                    <h2 x-show="hasContacts">{{ __('Tekshiruv') }}</h2>
                @endif
                <label class="cms-check" x-show="hasContacts"><input type="checkbox" class="fi-checkbox-input" x-model="settings.contact_any"><span>{{ __('Telefon yoki emaildan biri yetarli') }}</span></label>
                <h2>{{ __('Saytga qo\'yish') }}</h2>
                <p>{{ __('Sahifa muharririda "Aloqa formasi" blokini qo\'shing va shu formani tanlang.') }}</p>
                <p class="cms-note">API: <code>/api/v1/forms/{{ $form->key }}</code></p>
            </section>
        </div>

        <div class="cms-menu-save">
            <x-filament::button x-on:click="save()" x-bind:disabled="saving || ! dirty">{{ __('Saqlash') }}</x-filament::button>
            <x-filament::button color="gray" x-on:click="reset()" x-show="dirty" x-cloak>{{ __('Hammasini bekor qilish') }}</x-filament::button>
            <div class="cms-fb-undo">
                <button type="button" x-on:click="travel(-1)" x-bind:disabled="! at" aria-label="{{ __('Ortga qaytarish') }}" title="{{ __('Ortga qaytarish') }} (Ctrl+Z)">{{ generate_icon_html('heroicon-m-arrow-uturn-left') }}</button>
                <button type="button" x-on:click="travel(1)" x-bind:disabled="at >= top" aria-label="{{ __('Takrorlash') }}" title="{{ __('Takrorlash') }} (Ctrl+Y)">{{ generate_icon_html('heroicon-m-arrow-uturn-right') }}</button>
            </div>
            <span class="cms-note" x-show="dirty" x-cloak>{{ __('Saqlanmagan o\'zgarish bor') }}</span>
        </div>
    </div>
</x-filament-panels::page>
