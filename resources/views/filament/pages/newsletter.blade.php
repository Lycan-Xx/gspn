<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-500">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedEnvelope" class="size-6" />
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold text-gray-950">Email newsletter</h2>
                    <x-filament::badge color="gray" icon="heroicon-m-wrench-screwdriver">
                        {{ \App\Filament\Pages\Newsletter::BADGE }}
                    </x-filament::badge>
                </div>
                <p class="mt-1 text-sm text-gray-600">
                    Not available yet. When it is ready, this is where you will write newsletters and send them to members who agreed to receive them.
                </p>
            </div>
        </div>
    </x-filament::section>

    <div aria-disabled="true" class="pointer-events-none grid select-none gap-4 opacity-60 sm:grid-cols-2">
        @foreach ($this->plannedFeatures() as $feature)
            <x-filament::section compact>
                <div class="flex gap-3">
                    <x-filament::icon :icon="$feature['icon']" class="mt-0.5 size-5 shrink-0 text-gray-400" />
                    <div>
                        <h3 class="text-sm font-medium text-gray-950">{{ $feature['title'] }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ $feature['body'] }}</p>
                    </div>
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
