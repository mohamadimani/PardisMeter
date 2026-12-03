<?php

namespace App\Filament\Resources\PricingFeatureGroupResource\Pages;

use App\Filament\Resources\PricingFeatureGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;

class EditPricingFeatureGroup extends EditRecord
{
    /* Same null-locale guard as CreateTestimonial — see the note there. */
    use Translatable {
        handleRecordUpdate as protected pluginHandleRecordUpdate;
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = PricingFeatureGroupResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $this->activeLocale ??= static::getResource()::getDefaultTranslatableLocale();

        return $this->pluginHandleRecordUpdate($record, $data);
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
            Actions\DeleteAction::make(),
        ];
    }
}
