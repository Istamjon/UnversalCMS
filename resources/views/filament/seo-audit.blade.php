<div class="cms-audit">
    <div class="cms-snippet"><span>{{ $seo['url'] }}</span><strong>{{ $seo['title'] }}</strong><p>{{ $seo['description'] ?: 'Meta description yo\'q' }}</p></div>
    @forelse ($issues as $issue)
        <p class="cms-issue cms-issue-{{ $issue['level'] }}"><b>{{ ['error' => 'Xato', 'warning' => 'Diqqat', 'info' => 'Ma\'lumot'][$issue['level']] }}</b> {{ $issue['message'] }}</p>
    @empty
        <p class="cms-issue cms-issue-ok"><b>Hammasi joyida</b> Kamchilik topilmadi.</p>
    @endforelse
</div>
