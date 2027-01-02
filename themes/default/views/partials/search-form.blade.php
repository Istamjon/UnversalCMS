<form class="find-form" action="{{ $action }}" method="get" role="search">
    <input type="search" name="q" value="{{ $query }}" maxlength="100" required aria-label="{{ __('site.search') }}" placeholder="{{ __('site.search_hint') }}" @if($focus ?? false) autofocus @endif>
    <button class="btn" type="submit">{{ __('site.search_do') }}</button>
</form>
