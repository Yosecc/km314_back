<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Guardar preferencias
            </x-filament::button>
        </div>
    </form>

    <x-filament::section
        heading="Dispositivos registrados"
        description="Las notificaciones push se envían a todos los dispositivos que aparecen en esta lista."
        icon="heroicon-o-device-phone-mobile"
    >
        @if (count($registeredDevices))
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($registeredDevices as $device)
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $device['platform'] }}</p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $device['name'] }}</p>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Último registro: {{ $device['last_seen'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-warning-200 bg-warning-50 p-4 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200">
                No hay dispositivos registrados. Abrí la aplicación o aceptá las notificaciones desde cada celular que quieras vincular.
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
