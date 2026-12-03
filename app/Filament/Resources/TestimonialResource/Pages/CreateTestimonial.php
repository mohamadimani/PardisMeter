<?php

namespace App\Filament\Resources\TestimonialResource\Pages;

use App\Filament\Resources\TestimonialResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class CreateTestimonial extends CreateRecord
{
    /*
     * $activeLocale is a nullable public property that Livewire keeps between
     * requests. If it ever arrives at save time as null — the locale switcher
     * sending a null, a stale component payload — the plugin passes it straight
     * to setTranslation(), which only accepts a string, and saving dies with
     * "Argument #2 ($locale) must be of type string, null given".
     *
     * Rather than chase every route that can null it, both save paths are
     * wrapped and the locale is settled just before it is used.
     */
    use Translatable {
        handleRecordCreation as protected pluginHandleRecordCreation;
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = TestimonialResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $this->activeLocale ??= static::getResource()::getDefaultTranslatableLocale();

        return $this->pluginHandleRecordCreation($data);
    }

    /** The plugin's hook is typed `string`, so a null from the switcher would TypeError. */
    public function updatedActiveLocale(?string $newActiveLocale = null): void
    {
        $this->activeLocale ??= static::getResource()::getDefaultTranslatableLocale();

        $this->pluginUpdatedActiveLocale($newActiveLocale ?? $this->activeLocale);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
        ];
    }
}
