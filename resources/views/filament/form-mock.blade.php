{{-- Maydonning formadagi ko'rinishi, faqat ko'rish uchun. $field: Alpine o'zgaruvchisi --}}
<span class="cms-fb-mock" aria-hidden="true" x-bind:class="'is-' + field.type">
    <template x-if="['radio', 'checks'].includes(field.type)"><span><template x-for="option in field.options.slice(0, 4)" x-bind:key="option.key"><span><i></i><span x-text="say(option.label) || '...'"></span></span></template><span x-show="field.options.length > 4" x-text="'+' + (field.options.length - 4)"></span></span></template>
    <template x-if="! ['radio', 'checks', 'consent', 'note'].includes(field.type)"><span class="cms-fb-box"><span x-text="say(field.placeholder) || types[field.type]"></span><template x-if="field.type === 'select'"><span>{{ \Filament\Support\generate_icon_html('heroicon-m-chevron-down') }}</span></template><template x-if="field.type === 'date'"><span>{{ \Filament\Support\generate_icon_html('heroicon-m-calendar-days') }}</span></template></span></template>
    <template x-if="['consent', 'note'].includes(field.type)"><span><span><i x-show="field.type === 'consent'"></i><span x-text="types[field.type]"></span></span></span></template>
</span>
