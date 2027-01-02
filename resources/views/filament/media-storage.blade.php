<x-filament::section compact :heading="__('Saqlash joyi')">
    <dl class="cms-facts">
        @foreach ($this->mediaStats() as $name => $value)
            <div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    @if (\App\Cms\Settings::get('media.optimize', true))
        <div class="cms-rebuild" wire:ignore x-data="{
            busy: false, text: '', failed: false,
            async run() {
                this.busy = true; this.failed = false; this.text = @js(__('Ishlanmoqda...'));
                try {
                    let last = 0, done = 0, step;
                    do {
                        step = await this.$wire.rebuildImages(last);
                        last = step.last; done += step.done;
                        this.text = (step.left ? @js(__(':done ta tayyor, :left ta qoldi')) : @js(__(':done ta rasm tayyor'))).replace(':done', done).replace(':left', step.left);
                    } while (step.left);
                } catch { this.failed = true; this.text = @js(__('Uzilib qoldi. Qayta bosing.')); }
                this.busy = false;
            },
        }">
            <x-filament::button color="gray" icon="heroicon-o-arrow-path" x-on:click="run()" x-bind:disabled="busy">{{ __('Eski rasmlarni qayta ishlash') }}</x-filament::button>
            <span role="status" x-text="text || @js(__('Saqlangan sozlamalar ishlatiladi.'))" x-bind:class="failed && 'cms-state-bad'"></span>
        </div>
    @endif
</x-filament::section>
