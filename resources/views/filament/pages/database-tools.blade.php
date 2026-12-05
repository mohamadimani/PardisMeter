<x-filament-panels::page>
    {{-- Migrations --}}
    <x-filament::section icon="heroicon-o-table-cells">
        <x-slot name="heading">Migrationها</x-slot>
        <x-slot name="description">تغییرات ساختار دیتابیس که همراه کد جدید آمده‌اند (مثلاً جدول یک بخش تازه).</x-slot>

        @if (count($pending) === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">همه‌ی Migrationها اجرا شده‌اند. کاری لازم نیست.</p>
        @else
            <p class="mb-3 text-sm font-medium text-warning-600 dark:text-warning-400">
                {{ count($pending) }} Migration منتظر اجراست:
            </p>
            <ul class="mb-4 space-y-1 text-sm text-gray-700 dark:text-gray-300" dir="ltr">
                @foreach ($pending as $migration)
                    <li class="font-mono text-xs">{{ $migration }}</li>
                @endforeach
            </ul>
        @endif

        {{ $this->migrateAction }}
    </x-filament::section>

    {{-- Caches --}}
    <x-filament::section icon="heroicon-o-arrow-path">
        <x-slot name="heading">کش‌ها</x-slot>
        <x-slot name="description">اگر بعد از یک به‌روزرسانی، تغییری روی سایت یا پنل دیده نمی‌شود، کش‌ها را پاک کنید (optimize:clear و کش کدهای PHP).</x-slot>

        {{ $this->clearCacheAction }}
    </x-filament::section>

    {{-- Seeders --}}
    <x-filament::section icon="heroicon-o-document-plus">
        <x-slot name="heading">Seederهای محتوا</x-slot>
        <x-slot name="description">پروژه‌های ملکی نمایشی، واحدها و تصاویر اسلایدر صفحه اصلی. برای آماده‌سازی یک‌جای ویترین، Seeder «راه‌اندازی ویترین صفحه اصلی» را اجرا کنید. اجرای دوباره همان رکوردها را به‌روزرسانی می‌کند و تصویر یا محتوای واقعی موجود را جایگزین نمی‌کند.</x-slot>

        @unless ($historyReady)
            <div class="mb-4 rounded-lg bg-warning-50 p-3 text-sm text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
                برای ثبت تاریخچه‌ی اجراها، اول Migrationها را اجرا کنید.
            </div>
        @endunless

        @if (count($seeders) === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">Seederی پیدا نشد.</p>
        @else
            {{-- Status is shown with Filament's own badge component: the panel
                 ships only Filament's compiled CSS, so ad-hoc colour classes
                 such as text-success-600 never reached the page. --}}
            @php $waiting = collect($seeders)->reject(fn ($s) => $s['succeeded'])->count(); @endphp
            <div class="mb-2 flex flex-wrap items-center gap-2 text-sm">
                @if ($waiting > 0)
                    <x-filament::badge color="warning" icon="heroicon-m-clock">{{ $waiting }} Seeder منتظر اجراست</x-filament::badge>
                @else
                    <x-filament::badge color="success" icon="heroicon-m-check-circle">همه‌ی Seederها اجرا شده‌اند</x-filament::badge>
                @endif
            </div>

            <div class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($seeders as $seeder)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3" wire:key="seeder-{{ $seeder['name'] }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-gray-950 dark:text-white">{{ $seeder['label'] }}</p>

                                @if ($seeder['ran_at'] === null)
                                    <x-filament::badge color="warning" icon="heroicon-m-sparkles">جدید — اجرا نشده</x-filament::badge>
                                @elseif ($seeder['succeeded'])
                                    <x-filament::badge color="success" icon="heroicon-m-check-circle">اجرا شده</x-filament::badge>
                                @else
                                    <x-filament::badge color="danger" icon="heroicon-m-x-circle">ناموفق</x-filament::badge>
                                @endif
                            </div>
                            <p class="font-mono text-xs text-gray-400" dir="ltr">{{ $seeder['name'] }}</p>
                            @if ($seeder['ran_at'] !== null)
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $seeder['succeeded'] ? 'آخرین اجرا' : 'آخرین اجرای ناموفق' }}: {{ $seeder['ran_at'] }}@if ($seeder['ran_by']) · {{ $seeder['ran_by'] }}@endif
                                    @if ($seeder['runs'] > 1) ({{ $seeder['runs'] }} بار)@endif
                                </p>
                            @endif
                        </div>

                        {{ ($this->seedAction)(['seeder' => $seeder['name'], 'ran' => (bool) $seeder['succeeded']]) }}
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    {{-- Output of the last run --}}
    @if ($lastOutput !== null)
        <x-filament::section icon="heroicon-o-command-line" :icon-color="$lastOutputFailed ? 'danger' : 'success'">
            <x-slot name="heading">خروجی: {{ $lastOutputTitle }}</x-slot>

            <pre dir="ltr" class="max-h-80 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-950 p-4 text-left font-mono text-xs leading-6 text-gray-100">{{ $lastOutput }}</pre>
        </x-filament::section>
    @endif
</x-filament-panels::page>
