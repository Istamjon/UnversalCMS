{{-- Blokning muharrir ichidagi ixcham ko'rinishi. Saytdagi ko'rinishi temaga bog'liq, uni "Ko'rib chiqish" ochadi. --}}
@php
    $text = fn ($value) => is_array($value) ? \App\Cms\Content\ContentText::strip(\App\Cms\Content\EditorRenderer::make($value)->toUnsafeHtml()) : (is_scalar($value) ? trim(strip_tags((string) $value)) : '');
    $items = array_values(array_filter((array) ($data['items'] ?? []), is_array(...)));
    $images = collect([$data['media_id'] ?? null, ...(array) ($data['media_ids'] ?? [])])->filter(fn ($id) => is_numeric($id))->map(fn ($id) => $media->get((int) $id))->filter(fn ($m) => $m?->isImage());
    $form = $type === 'contact_form' ? \App\Models\Form::pick($data['form_id'] ?? null) : null;
    $link = in_array($type, ['video', 'map'], true) ? $text($data['url'] ?? '') : '';
    $buttons = array_filter([$text($data['button_label'] ?? ''), $text($data['second_label'] ?? '')]);
    $lead = $text($data['title'] ?? '');
    $body = $text($data['text'] ?? '') ?: $text($data['caption'] ?? '');
    $author = implode(', ', array_filter([$text($data['author'] ?? ''), $text($data['role'] ?? '')]));
@endphp
<div class="cms-bp cms-bp-{{ preg_replace('/[^a-z_]/', '', $type) }}">
    @if ($images->isNotEmpty())
        <div class="cms-bp-images">
            @foreach ($images->take(8) as $image)<img src="{{ $image->thumb() }}" alt="" draggable="false">@endforeach
            @if ($images->count() > 8)<span>+{{ $images->count() - 8 }}</span>@endif
        </div>
    @endif
    @if ($lead !== '')<strong>{{ $lead }}</strong>@endif
    @if ($body !== '')<p>{{ mb_strimwidth($body, 0, 260, '...') }}</p>@endif
    @if ($author !== '')<small>{{ $author }}</small>@endif
    @if ($items)
        <ul>
            @foreach (array_slice($items, 0, 6) as $item)
                <li><b>{{ $text($item['value'] ?? '') ?: ($text($item['title'] ?? '') ?: $text($item['question'] ?? '')) }}</b> {{ mb_strimwidth($text($item['label'] ?? '') ?: ($text($item['text'] ?? '') ?: $text($item['html'] ?? '')), 0, 90, '...') }}</li>
            @endforeach
            @if (count($items) > 6)<li>+{{ count($items) - 6 }}</li>@endif
        </ul>
    @endif
    @if ($buttons)<div class="cms-bp-buttons">@foreach ($buttons as $button)<span>{{ $button }}</span>@endforeach</div>@endif
    @if ($link !== '')<small>{{ mb_strimwidth($link, 0, 90, '...') }}</small>@endif
    @if ($type === 'entries')<small>{{ __('Oxirgi postlar') }}: {{ (int) ($data['limit'] ?? 3) }}</small>@endif
    @if ($form)<small>{{ __('Forma') }}: {{ $form->name }}</small>@endif
    @if (! \App\Filament\Support\BlockForms::has($type))<small>{{ __('Bu blok shu yerda tahrirlanmaydi, lekin saqlanib qoladi.') }}</small>@endif
</div>
