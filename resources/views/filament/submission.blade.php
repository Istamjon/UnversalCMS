<dl class="cms-facts">
    @foreach (['Telefon' => $s->phone, 'Email' => $s->email, 'Til' => $s->locale ? \App\Cms\Languages::mark($s->locale) : null, 'Sahifa' => $s->page_url, 'Vaqti' => $s->created_at->inSiteTime()->format('d.m.Y H:i')] as $k => $v)
        @if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif
    @endforeach
</dl>
<p class="cms-message">{{ $s->message }}</p>
