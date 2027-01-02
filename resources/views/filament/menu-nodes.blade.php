{{-- Bitta daraja, o'zini Menus::DEPTH gacha chaqiradi. $level: daraja, $list: bandlar ifodasi, $parent: ota bandning o'zgaruvchisi yoki null --}}
@php $v = 'node'.$level; @endphp
<ul @class(['cms-nodes', 'cms-subnodes' => $parent]) @if ($parent) x-bind:data-parent="{{ $parent }}.id" x-bind:class="dragging && ! fits(dragging, {{ $parent }}.id) && 'is-full'" data-hint="{{ __('Ichiga qo\'yish') }}" @else data-parent="" @endif x-init="sortable($el)">
    <template x-for="{{ $v }} in {{ $list }}" x-bind:key="{{ $v }}.id">
        <li x-bind:data-id="{{ $v }}.id">
            @include('filament.menu-item', ['v' => $v, 'level' => $level])
            @if ($level < \App\Cms\Menus::DEPTH)
                @include('filament.menu-nodes', ['level' => $level + 1, 'list' => $v.'.children', 'parent' => $v])
            @endif
        </li>
    </template>
</ul>
