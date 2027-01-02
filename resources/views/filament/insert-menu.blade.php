{{-- Matndagi bo'sh satr yonidagi "+" va blok tanlash menyusi. Mantiq: public/cms/admin.js --}}
<div class="cms-insert" wire:ignore x-data="cmsInsert" x-show="visible" x-cloak x-bind:style="{ top: top + 'px', left: left + 'px' }" x-on:keydown.escape.prevent.stop="close(true)" x-on:click.outside="close()">
    <button type="button" class="cms-insert-btn" x-on:mousedown.prevent x-on:click="toggle()" x-bind:aria-expanded="open" aria-haspopup="menu" aria-label="{{ __('Shu satrga blok qo\'shish') }}" title="{{ __('Shu satrga blok qo\'shish') }}">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::Plus" />
    </button>
    <div class="cms-insert-menu" role="menu" aria-label="{{ __('Blok turi') }}" x-show="open" x-cloak x-ref="menu" x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)">
        @foreach (\App\Filament\Support\BlockForms::insertable() as $block)
            <button type="button" role="menuitem" x-on:click="insert('{{ $block['name'] }}')">
                <x-filament::icon :icon="$block['icon']" />{{ $block['label'] }}
            </button>
        @endforeach
    </div>
</div>
