<x-filament::section compact heading="Saqlash joyi">
    <dl class="cms-facts">
        @foreach ($this->mediaStats() as $name => $value)
            <div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    @if (\App\Cms\Settings::get('media.optimize', true))
        <div class="cms-rebuild" wire:ignore x-data="{
            busy: false, text: '', failed: false,
            async run() {
                this.busy = true; this.failed = false; this.text = 'Ishlanmoqda...';
                try {
                    let last = 0, done = 0, step;
                    do {
                        step = await this.$wire.rebuildImages(last);
                        last = step.last; done += step.done;
                        this.text = step.left ? done + ' ta tayyor, ' + step.left + ' ta qoldi' : done + ' ta rasm tayyor';
                    } while (step.left);
                } catch { this.failed = true; this.text = 'Uzilib qoldi. Qayta bosing.'; }
                this.busy = false;
            },
        }">
            <x-filament::button color="gray" icon="heroicon-o-arrow-path" x-on:click="run()" x-bind:disabled="busy">Eski rasmlarni qayta ishlash</x-filament::button>
            <span role="status" x-text="text || 'Saqlangan sozlamalar ishlatiladi.'" x-bind:class="failed && 'cms-state-bad'"></span>
        </div>
    @endif
</x-filament::section>
