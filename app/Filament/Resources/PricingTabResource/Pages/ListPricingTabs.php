<?php

namespace App\Filament\Resources\PricingTabResource\Pages;

use App\Filament\Resources\PricingTabResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListPricingTabs extends ListRecords
{
    use Translatable;

    protected static string $resource = PricingTabResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
