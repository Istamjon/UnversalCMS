{{-- Har tilga bittadan qator, bayroq maydon bilan bir qatorda. $model: Alpine ifodasi, $label, $max, $area, $hint (matn yoki sayt tarjimasi kaliti), $error --}}
<fieldset class="cms-langs">
    <legend>{{ $label }}</legend>
    @foreach ($languages as $code => $name)
        @php $sample = str_starts_with($hint ?? '', 'site.') ? __($hint, [], $code) : ($hint ?? ''); @endphp
        <label class="cms-field cms-field-lang"><span class="fi-sr-only">{{ $name }}</span>{{ \App\Cms\Languages::mark($code) }}
            @if ($area ?? false)<textarea rows="2" @if ($sample) placeholder="{{ $sample }}" @endif maxlength="{{ $max }}" x-model="{{ $model }}[@js($code)]" @isset ($error) x-on:input="delete errors[{{ $error }}]" @endisset></textarea>
            @else<input type="text" autocomplete="off" maxlength="{{ $max }}" x-model="{{ $model }}[@js($code)]" @if ($sample) placeholder="{{ $sample }}" @endif @isset ($error) x-on:input="delete errors[{{ $error }}]" @endisset>@endif
        </label>
    @endforeach
</fieldset>
