{{-- Formalar bo'limida tuzilgan forma. JS'siz ham ishlaydi: bosqichlar ketma-ket ko'rinadi. Mantiq: public/cms/form.js --}}
@php
    $t = fn (string $key, array $with = []) => __('site.form.'.$key, $with, $site->locale);
    $many = count($steps) > 1;
    $asset = fn (string $file) => '/cms/'.$file.'?v='.config('cms.version').'-'.@filemtime(public_path('cms/'.$file));
    $hinted = false;
@endphp
@once
    <link rel="stylesheet" href="{{ $asset('form.css') }}">
    <script src="{{ $asset('form.js') }}" defer></script>
@endonce
<div @class(['cf-scope', 'cf-own' => $code !== ''])>
@if ($code)<style>{!! $code !!}</style>@endif
<form @class(['cms-form', 'cf-'.$style['fields'], 'cf-size-'.$style['size'], 'cf-gap-'.$style['gap'], 'cf-pad-'.$style['padding'], 'cf-labels-'.$style['labels'], 'cf-align-'.$style['align'], 'cf-wide-button' => $style['button'] === 'full', 'cf-own-bg' => $style['background'] !== '', 'cf-frame' => $style['frame'], 'cf-shadow' => $style['shadow']])
    id="form-{{ $form->key }}" method="post" @if ($files) enctype="multipart/form-data" data-total="{{ \App\Cms\Forms\FormFiles::postLimit() }}" @endif action="{{ route('forms.submit', ['form' => $form->key], false) }}" @if ($css) style="{{ $css }}" @endif
    data-step-url="{{ route('forms.step', ['form' => $form->key], false) }}" @if ($pulse) data-pulse="{{ route('forms.pulse', [], false) }}" @endif data-sending="{{ $t('sending') }}" data-network="{{ $t('network') }}" data-busy="{{ $t('busy') }}" data-check="{{ $t('error') }}" @if ($preview) data-preview="{{ $t('success') }}" @endif>
    <input type="hidden" name="locale" value="{{ $site->locale }}">
    <input type="hidden" name="page" value="{{ $page }}">
    <input type="hidden" name="_t" value="{{ $token }}">
    <p class="cf-trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></p>
    <div class="cf-body">
        @if ($many)
            <div class="cf-progress cf-progress-{{ $style['progress'] }}" hidden>
                @if ($style['progress'] === 'numbers')
                    <ol>@foreach ($steps as $step)<li><i aria-hidden="true">{{ $loop->iteration }}</i><span>{{ $step['title'] ?: $t('step', ['n' => $loop->iteration, 'total' => count($steps)]) }}</span></li>@endforeach</ol>
                @else
                    @foreach ($steps as $step)<p hidden>{{ $t('step', ['n' => $loop->iteration, 'total' => count($steps)]) }}</p>@endforeach
                    @if ($style['progress'] === 'bar')<div class="cf-bar" aria-hidden="true"><i></i></div>@endif
                @endif
            </div>
        @endif
        @foreach ($steps as $step)
            <div class="cf-step" @if ($many) role="group" aria-label="{{ $step['title'] ?: $t('step', ['n' => $loop->iteration, 'total' => count($steps)]) }}" tabindex="-1" @endif>
                @if ($many && $step['title'])<p class="cf-title">{{ $step['title'] }}</p>@endif
                <div class="cf-grid">
                    @foreach ($step['fields'] as $f)
                        @php
                            $id = $form->key.'-'.$f['key'];
                            $group = in_array($f['type'], ['radio', 'checks'], true);
                            $isContact = $hint && in_array($f['type'], ['tel', 'email'], true);
                            $help = $f['help'] ?: ($isContact && ! $hinted ? $hint : '');
                            if ($f['type'] === 'file') {
                                $size = \App\Cms\Forms\FormFiles::megabytes($f['max_size']);
                                $help = trim($help.' '.$t('file_hint', ['types' => \App\Cms\Forms\FormFiles::brief($f['accept']), 'value' => $size]));
                                $say = ['required' => $t('file_required'), 'type' => $t('file_type', ['value' => implode(', ', $f['accept'])]), 'size' => $t('file_size', ['value' => $size]), 'count' => $t('file_count', ['value' => $f['count']])];
                            }
                            $hinted = $hinted || $isContact;
                            $attrs = 'id="'.e($id).'" name="'.e($f['key']).'"'.($f['required'] ? ' required' : '').($help ? ' aria-describedby="'.e($id).'-help"' : '').($f['placeholder'] ? ' placeholder="'.e($f['placeholder']).'"' : '');
                        @endphp
                        @if ($f['type'] === 'note')
                            <p class="cf-field cf-note cf-span-{{ $f['span'] }}" data-field="{{ $f['key'] }}">{!! nl2br(e($f['label'])) !!}</p>
                            @continue
                        @endif
                        <div class="cf-field cf-span-{{ $f['span'] }}" data-field="{{ $f['key'] }}" @if ($group) role="{{ $f['type'] === 'radio' ? 'radiogroup' : 'group' }}" aria-labelledby="{{ $id }}-label" @if ($f['type'] === 'radio' && $f['required']) aria-required="true" @endif @if ($help) aria-describedby="{{ $id }}-help" @endif @endif>
                            @if ($group)
                                <span class="cf-label" id="{{ $id }}-label">{{ $f['label'] }}@if ($f['required'])<i aria-hidden="true">*</i>@endif</span>
                            @elseif ($f['type'] !== 'consent')
                                <label class="cf-label" for="{{ $id }}">{{ $f['label'] }}@if ($f['required'])<i aria-hidden="true">*</i>@endif</label>
                            @endif
                            <div class="cf-control">
                                @switch ($f['type'])
                                    @case ('textarea')
                                        <textarea {!! $attrs !!} rows="5" maxlength="5000"></textarea>
                                        @break
                                    @case ('select')
                                        <select {!! $attrs !!}><option value="">{{ $f['placeholder'] ?: $t('pick') }}</option>@foreach ($f['options'] as $o)<option value="{{ $o['value'] }}">{{ $o['label'] }}</option>@endforeach</select>
                                        @break
                                    @case ('radio')
                                    @case ('checks')
                                        @foreach ($f['options'] as $o)<label class="cf-choice"><input type="{{ $f['type'] === 'radio' ? 'radio' : 'checkbox' }}" name="{{ $f['key'] }}{{ $f['type'] === 'checks' ? '[]' : '' }}" value="{{ $o['value'] }}" @required($f['type'] === 'radio' && $f['required'])><span>{{ $o['label'] }}</span></label>@endforeach
                                        @break
                                    @case ('file')
                                        <input type="file" {!! str_replace(' name="'.$f['key'].'"', ' name="'.$f['key'].'[]"', $attrs) !!} accept=".{{ implode(',.', $f['accept']) }}" @if ($f['count'] > 1) multiple @endif data-size="{{ $f['max_size'] }}" data-count="{{ $f['count'] }}" data-say="{{ json_encode($say, JSON_UNESCAPED_UNICODE) }}">
                                        @break
                                    @case ('consent')
                                        <label class="cf-choice"><input type="checkbox" value="1" {!! $attrs !!}><span>{{ $f['label'] }}@if ($f['required'])<i aria-hidden="true">*</i>@endif @if ($f['link'])<a href="{{ $f['link'] }}" target="_blank" rel="noopener">{{ __('site.read_more', [], $site->locale) }}</a>@endif</span></label>
                                        @break
                                    @default
                                        <input {!! $attrs !!} @switch ($f['type'])
                                            @case ('name') maxlength="150" autocomplete="name" @break
                                            @case ('email') type="email" maxlength="190" autocomplete="email" @break
                                            @case ('tel') type="tel" maxlength="50" autocomplete="tel" @break
                                            @case ('number') type="number" step="any" inputmode="decimal" @if ($f['min'] !== null) min="{{ $f['min'] }}" @endif @if ($f['max'] !== null) max="{{ $f['max'] }}" @endif @break
                                            @case ('date') type="date" @break
                                            @default maxlength="500"
                                        @endswitch>
                                @endswitch
                                @if ($help)<small class="cf-help" id="{{ $id }}-help">{{ $help }}</small>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        @if ($captcha)<div class="cf-captcha" data-key="{{ $captcha['key'] }}" data-script="{{ $captcha['script'] }}" data-object="{{ $captcha['object'] }}" data-lang="{{ $site->locale }}" data-say="{{ $t('captcha') }}"></div>@endif
        <div class="cf-actions">
            @if ($many)<button type="button" class="cf-button cf-back" hidden>{{ $t('back') }}</button><button type="submit" class="cf-button cf-next" hidden>{{ $t('next') }}</button>@endif
            <button type="submit" class="cf-button cf-send">{{ $button }}</button>
        </div>
    </div>
    <p class="cf-status" role="status" tabindex="-1"></p>
</form>
</div>
