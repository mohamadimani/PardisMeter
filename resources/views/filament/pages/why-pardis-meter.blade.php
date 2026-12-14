<x-filament-panels::page>
    <div class="mb-4 text-sm leading-7 text-gray-600 dark:text-gray-300">
        تصویر بارگذاری‌شده در بخش «چرا پردیس متر؟» صفحه اصلی نمایش داده می‌شود.
        متن و آمار فعلی آن بخش از این صفحه قابل ویرایش نیستند و بدون تغییر باقی می‌مانند.
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex justify-start">
            <x-filament::button type="submit" icon="heroicon-o-check" size="lg">
                ذخیره تصویر
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
