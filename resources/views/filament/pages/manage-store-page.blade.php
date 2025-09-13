<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        {{-- <div class="flex justify-end space-x-2">
            <x-filament::button type="button" color="secondary" wire:click="cancel">
                Cancel
            </x-filament::button>

            <x-filament::button type="submit" color="primary">
                Save Changes
            </x-filament::button>
        </div> --}}
    </form>
</x-filament-panels::page>
