{{-- Menyu bandlari istalgan chuqurlikda. $items, $here (joriy manzil, ixtiyoriy) --}}
@foreach ($items as $item)
    <li @if($item['children']) class="has-sub" @endif>
        <a href="{{ $item['url'] }}" @if($item['url'] === ($here ?? null)) aria-current="page" @endif @if($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
        @if ($item['children'])
            <ul>@include('theme::partials.menu', ['items' => $item['children']])</ul>
        @endif
    </li>
@endforeach
