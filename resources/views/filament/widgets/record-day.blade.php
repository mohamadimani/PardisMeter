{{-- Neutral dashboard notice when today's human visits exceed the previous record. --}}
<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary-50 text-primary-700">
                <x-heroicon-o-chart-bar class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-950 dark:text-white">رکورد بازدید امروز</p>
                <p class="mt-1 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    تا این لحظه {{ $today }} بازدید انسانی ثبت شده است؛ بیشترین آمار روزهای قبلی {{ $best }} بازدید بوده است.
                </p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
