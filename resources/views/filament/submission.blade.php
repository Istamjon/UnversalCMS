@php $telegram = \App\Cms\Forms\TelegramDelivery::status($s); @endphp
<dl class="cms-facts">
    @foreach ([__('Telefon') => $s->phone ? new \Illuminate\Support\HtmlString('<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $s->phone)).'">'.e($s->phone).'</a>') : null, __('Email') => $s->email ? new \Illuminate\Support\HtmlString('<a href="mailto:'.e($s->email).'">'.e($s->email).'</a>') : null, ...collect($s->extra())->reject(fn ($d) => ! empty($d['files']))->pluck('value', 'label')->all(), __('Forma') => $s->form?->name, __('Til') => $s->locale ? \App\Cms\Languages::mark($s->locale) : null, __('Sahifa') => $s->page_url, __('Vaqti') => $s->created_at->inSiteTime()->format('d.m.Y H:i'), __('Telegram') => $telegram ? trim($telegram['text'].'. '.$telegram['error']) : null] as $k => $v)
        @if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif
    @endforeach
</dl>
@if ($files = \App\Cms\Forms\FormFiles::of($s))
    <ul class="cms-files">@foreach ($files as $i => $file)<li><a href="{{ route('submission.file', ['submission' => $s, 'index' => $i], false) }}" download>{{ \Filament\Support\generate_icon_html('heroicon-o-paper-clip') }}<span>{{ \App\Cms\Forms\FormFiles::readable([$file]) }}</span></a></li>@endforeach</ul>
@endif
{{-- Xabar maydoni yo'q formada message javoblardan yig'iladi, ular yuqorida turibdi --}}
@if (! $s->data || collect($s->data)->contains(fn ($d) => $d['type'] === 'textarea' && ! empty($d['main'])))<p class="cms-message">{{ $s->message }}</p>@endif
