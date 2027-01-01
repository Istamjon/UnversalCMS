@foreach ($blocks as $i => $block)
    @includeIf('theme::blocks.'.preg_replace('/[^a-z_]/', '', $block['type'] ?? ''), ['b' => $block['data'] ?? [], 'first' => $loop->first])
@endforeach
