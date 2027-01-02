@php $telegram = \App\Cms\Forms\TelegramDelivery::status($s); @endphp
<dl class="cms-facts">
    @foreach ([__('Telefon') => $s->phone ? new \Illuminate\Support\HtmlString('<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $s->phone)).'">'.e($s->phone).'</a>') : null, __('Email') => $s->email ? new \Illuminate\Support\HtmlString('<a href="mailto:'.e($s->email).'">'.e($s->email).'</a>') : null, ...array_column($s->extra(), 'value', 'label'), __('Forma') => $s->form?->name, __('Til') => $s->locale ? \App\Cms\Languages::mark($s->locale) : null, __('Sahifa') => $s->page_url, __('Vaqti') => $s->created_at->inSiteTime()->format('d.m.Y H:i'), __('Telegram') => $telegram ? trim($telegram['text'].'. '.$telegram['error']) : null] as $k => $v)
        @if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif
    @endforeach
</dl>
{{-- Xabar maydoni yo'q formada message javoblardan yig'iladi, ular yuqorida turibdi --}}
@if (! $s->data || collect($s->data)->contains(fn ($d) => $d['type'] === 'textarea' && ! empty($d['main'])))<p class="cms-message">{{ $s->message }}</p>@endif
