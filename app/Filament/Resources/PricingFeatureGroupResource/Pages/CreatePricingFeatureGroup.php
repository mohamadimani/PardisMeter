<?php

namespace App\Filament\Resources\PricingFeatureGroupResource\Pages;

use App\Filament\Resources\PricingFeatureGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class CreatePricingFeatureGroup extends CreateRecord
{
    /* Same null-locale guard as CreateTestimonial — see the note there. */
    use Translatable {
        handleRecordCreation as protected pluginHandleRecordCreation;
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = PricingFeatureGroupResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $this->activeLocale ??= static::getResource()::getDefaultTranslatableLocale();

        return $this->pluginHandleRecordCreation($data);
    }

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
