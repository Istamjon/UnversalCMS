<div class="cms-audit">
    <div class="cms-snippet"><span>{{ $seo['url'] }}</span><strong>{{ $seo['title'] }}</strong><p>{{ $seo['description'] ?: __('Meta description yo\'q') }}</p></div>
    @forelse ($issues as $issue)
        <p class="cms-issue cms-issue-{{ $issue['level'] }}"><b>{{ ['error' => __('Xato'), 'warning' => __('Diqqat'), 'info' => __('Ma\'lumot')][$issue['level']] }}</b> {{ $issue['message'] }}</p>
    @empty
        <p class="cms-issue cms-issue-ok"><b>{{ __('Xato yo\'q') }}</b></p>
    @endforelse
</div>
