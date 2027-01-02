<div class="cms-audit" role="status" @if (! $warnings) hidden @endif>
    @foreach ($warnings as $text)<p class="cms-issue cms-issue-warning"><b>{{ __('Diqqat') }}:</b>{{ $text }}</p>@endforeach
</div>
