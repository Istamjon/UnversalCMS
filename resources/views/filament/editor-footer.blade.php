{{-- So'zlar soni va zaxira nusxa. Mantiq: public/cms/admin.js --}}
<div class="cms-editor-foot" wire:ignore x-data="cmsDraft">
    <span>{{ __('Vizual muharrir') }}</span>
    <span x-text="@js(__(':count ta so\'z')).replace(':count', words)">{{ __(':count ta so\'z', ['count' => 0]) }}</span>
    <span class="cms-editor-save" x-bind:class="failed && 'is-failed'" x-text="label()"></span>
</div>
