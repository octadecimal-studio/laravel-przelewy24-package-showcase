<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex gap-2">
            <x-filament::button type="submit">
                Zapisz
            </x-filament::button>

            <x-filament::button
                type="button"
                color="warning"
                icon="heroicon-o-bolt"
                wire:click="testApi"
                wire:loading.attr="disabled"
            >
                Test Przelewy24 API
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
