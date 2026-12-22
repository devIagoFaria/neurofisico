<x-filament-panels::page>
    <style>
        html[lang="ar"] .custom-time-slot-repeater table thead th {
            text-align: right !important;
        }

        html:not([lang="ar"]) .custom-time-slot-repeater table thead th {
            text-align: left !important;
        }
    </style>
    <x-filament::input.wrapper>
        <x-filament::input.select wire:model.live="selectedSessionId">
            <option value="">Selecione o serviço</option>

            @foreach ($this->getScheduleOptions() as $id => $name)
                <option value="{{ $id }}">
                    {{ $name }}
                </option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>
    {{ $this->form }}
    <x-filament::actions :actions="$this->getFormActions()" />

</x-filament-panels::page>
