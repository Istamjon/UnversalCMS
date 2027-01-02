{{-- $widgets: App\Cms\Theme\Widgets::resolve() natijasi. Tema o'z views/widgets/{tur}.blade.php faylini qo'yishi mumkin --}}
@foreach ($widgets as $w)
    <section class="widget widget-{{ $w['type'] }}">
        @if ($w['title'] !== '')<h2>{{ $w['title'] }}</h2>@endif
        @include('theme::widgets.'.$w['type'])
    </section>
@endforeach
