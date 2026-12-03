<?php

namespace App\Filament\Resources\PricingFeatureGroupResource\Pages;

use App\Filament\Resources\PricingFeatureGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListPricingFeatureGroups extends ListRecords
{
    use Translatable;

    protected static string $resource = PricingFeatureGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
