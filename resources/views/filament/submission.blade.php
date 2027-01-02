<dl class="cms-facts">
    @foreach (['Telefon' => $s->phone ? new \Illuminate\Support\HtmlString('<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $s->phone)).'">'.e($s->phone).'</a>') : null, 'Email' => $s->email ? new \Illuminate\Support\HtmlString('<a href="mailto:'.e($s->email).'">'.e($s->email).'</a>') : null, 'Til' => $s->locale ? \App\Cms\Languages::mark($s->locale) : null, 'Sahifa' => $s->page_url, 'Vaqti' => $s->created_at->inSiteTime()->format('d.m.Y H:i')] as $k => $v)
        @if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif
    @endforeach
</dl>
<p class="cms-message">{{ $s->message }}</p>
