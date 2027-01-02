@php
    use function Filament\Support\generate_icon_html;
    $tabs = ['page' => __('Sahifalar'), 'post' => __('Postlar'), 'category' => __('Kategoriyalar'), 'url' => __('Havola')];
@endphp
<x-filament-panels::page>
    {{-- Mantiq: public/cms/admin.js, cmsMenu --}}
    <div class="cms-menu" wire:ignore x-data="cmsMenu(@js(['items' => $items, 'main' => $default, 'type' => __('Havola')]))" x-on:keydown.ctrl.s.prevent="save()" x-on:keydown.meta.s.prevent="save()" x-bind:class="dragging && 'is-dragging'">
        <section class="cms-menu-add" x-bind:class="adding && 'is-open'" aria-labelledby="cms-menu-add">
            <h2 id="cms-menu-add"><button type="button" x-on:click="adding = ! adding" x-bind:aria-expanded="adding.toString()" aria-controls="cms-menu-catalog">{{ __('Band qo\'shish') }}{{ generate_icon_html('heroicon-m-chevron-down') }}</button><span>{{ __('Band qo\'shish') }}</span></h2>
            <div id="cms-menu-catalog">
                <div class="cms-menu-tabs" role="group" aria-label="{{ __('Turi') }}">
                    @foreach ($tabs as $key => $text)<button type="button" x-on:click="show(@js($key))" x-bind:aria-pressed="(tab === @js($key)).toString()">{{ $text }}</button>@endforeach
                </div>
                <div x-show="tab !== 'url'">
                    <input type="search" class="cms-menu-search" aria-label="{{ __('Qidirish') }}" placeholder="{{ __('Qidirish') }}" x-model="search" x-on:input.debounce.350ms="load()">
                    <ul class="cms-menu-list" x-bind:aria-busy="loading.toString()">
                        <template x-for="row in list" x-bind:key="code(row)">
                            <li><label><input type="checkbox" class="fi-checkbox-input" x-bind:value="code(row)" x-model="picked"><span x-text="row.info.title"></span>
                                <small x-show="! row.info.live.length">{{ __('Nashr qilinmagan') }}</small><small x-show="row.info.live.length && used(row)">{{ __('Menyuda bor') }}</small></label></li>
                        </template>
                    </ul>
                    <p class="cms-note" x-show="! loading && ! list.length">{{ __('Hech narsa topilmadi') }}</p>
                    <x-filament::button color="gray" x-on:click="add()" x-bind:disabled="! picked.length"><span x-text="picked.length ? @js(__('Menyuga qo\'shish (:count)')).replace(':count', picked.length) : @js(__('Menyuga qo\'shish'))">{{ __('Menyuga qo\'shish') }}</span></x-filament::button>
                </div>
                <form x-show="tab === 'url'" x-cloak x-on:submit.prevent="addLink()" novalidate>
                    <label class="cms-field"><span>{{ __('Havola') }}</span><input type="text" inputmode="url" x-model="link.url" maxlength="500" placeholder="{{ __('/sahifa yoki https://...') }}" x-bind:aria-invalid="(!! link.error).toString()"></label>
                    <label class="cms-field"><span>{{ __('Matni') }}</span><input type="text" x-model="link.label" maxlength="120"></label>
                    <p class="cms-node-error" role="alert" x-show="link.error" x-text="link.error"></p>
                    <x-filament::button type="submit" color="gray">{{ __('Menyuga qo\'shish') }}</x-filament::button>
                </form>
            </div>
        </section>
        <section class="cms-menu-tree" aria-label="{{ __('Bandlar') }}">
            <p id="cms-menu-keys" class="cms-note" x-show="items.length">{{ __('Suring yoki tutqichni tanlab, strelkalarni bosing. O\'ng strelka bandni ichkariga kiritadi.') }}</p>
            <p class="cms-empty" x-show="! items.length" x-cloak><b>{{ __('Menyu bo\'sh') }}</b>{{ __('Ro\'yxatdan sahifalarni belgilab qo\'shing.') }}</p>
            <ul class="cms-nodes" data-parent="" x-init="sortable($el)">
                <template x-for="item in items" x-bind:key="item.id">
                    <li x-bind:data-id="item.id">
                        @include('filament.menu-item', ['v' => 'item', 'nested' => false])
                        <ul class="cms-nodes cms-subnodes" x-bind:data-parent="item.id" x-init="sortable($el)" data-hint="{{ __('Ichiga qo\'yish') }}">
                            <template x-for="child in item.children" x-bind:key="child.id">
                                <li x-bind:data-id="child.id">@include('filament.menu-item', ['v' => 'child', 'nested' => true])</li>
                            </template>
                        </ul>
                    </li>
                </template>
            </ul>
            <p class="fi-sr-only" role="status" x-text="said"></p>
        </section>
        <div class="cms-menu-save">
            <x-filament::button x-on:click="save()" x-bind:disabled="saving || ! dirty">{{ __('Saqlash') }}</x-filament::button>
            <x-filament::button color="gray" x-on:click="reset()" x-show="dirty" x-cloak>{{ __('Bekor qilish') }}</x-filament::button>
            <span class="cms-note" x-show="dirty" x-cloak>{{ __('Saqlanmagan o\'zgarish bor') }}</span>
        </div>
    </div>
</x-filament-panels::page>
