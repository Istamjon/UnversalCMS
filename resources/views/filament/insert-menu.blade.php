{{-- Bo'sh satr yonidagi "+" va blok tanlash menyusi, rang oynasi. Mantiq: public/cms/admin.js --}}
<div>
    <div class="cms-insert" wire:ignore x-data="cmsInsert" x-show="visible" x-cloak x-bind:style="{ top: top + 'px', left: left + 'px' }" x-on:keydown.escape.prevent.stop="close(true)" x-on:click.outside="close()">
        <button type="button" class="cms-insert-btn" x-show="! tool" x-on:mousedown.prevent x-on:click="toggle()" x-bind:aria-expanded="open" aria-haspopup="menu" aria-label="{{ __('Shu satrga blok qo\'shish') }}" title="{{ __('Shu satrga blok qo\'shish') }}">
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

    <div class="cms-color" wire:ignore x-data="cmsColor(@js(array_map(fn ($name, $c) => ['code' => $name, 'label' => __($c[0]), 'light' => $c[1], 'dark' => $c[2]], array_keys(\App\Cms\Content\StyleSanitizer::COLORS), \App\Cms\Content\StyleSanitizer::COLORS)))"
        x-show="open" x-cloak x-bind:style="{ top: top + 'px', left: left + 'px' }" role="dialog" x-bind:aria-label="title()" x-on:keydown.escape.prevent.stop="close(true)" x-on:click.outside="close()">
        <strong x-text="title()"></strong>
        <div class="cms-color-list">
            <template x-for="c in presets()" :key="c.code">
                <button type="button" x-on:click="pick(c.code)" x-bind:style="{ '--light': c.light, '--dark': c.dark }" x-bind:aria-label="c.label" x-bind:title="c.label" x-bind:aria-pressed="value === c.code"></button>
            </template>
        </div>
        <div class="cms-color-own">
            <input type="color" x-bind:value="solid()" x-on:input="pick($event.target.value)" aria-label="{{ __('Istalgan rang') }}" title="{{ __('Istalgan rang') }}">
            <input type="text" x-ref="code" x-model="typed" x-on:input="type()" x-on:keydown.enter.prevent="close(true)" placeholder="#1f5fbf" maxlength="40" spellcheck="false" autocomplete="off" aria-label="{{ __('Rang kodi') }}" x-bind:aria-invalid="wrong">
            <button type="button" x-on:click="clear()" x-bind:disabled="! value">{{ __('Olib tashlash') }}</button>
        </div>
        <p role="status" x-show="note()" x-text="note()"></p>
    </div>
</div>
