@php $translation = method_exists($this, 'translation') ? $this->translation() : null; @endphp
<div class="cms-editor-state">
    <b>{{ $translation ? $type->label() : __('Yangi :value', ['value' => mb_strtolower($type->label())]) }}</b>
    <span class="cms-chip cms-chip-{{ $translation ? ($translation->isScheduled() ? 'scheduled' : $translation->status->value) : 'none' }}">{{ $translation ? ($translation->isScheduled() ? __('Rejada') : $translation->status->getLabel()) : __('Saqlanmagan') }}</span>
</div>
