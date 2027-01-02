{{-- So'zlar soni va zaxira nusxa. Mantiq: public/cms/admin.js --}}
<div class="cms-editor-foot" wire:ignore x-data="cmsDraft">
    <span>Vizual muharrir</span>
    <span x-text="words + ' ta so\'z'">0 ta so'z</span>
    <span class="cms-editor-save" x-bind:class="failed && 'is-failed'" x-text="label()"></span>
</div>
