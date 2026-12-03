<?php

namespace App\Filament\Resources\PricingFeatureResource\Pages;

use App\Filament\Resources\PricingFeatureResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListPricingFeatures extends ListRecords
{
    use Translatable;

    protected static string $resource = PricingFeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
