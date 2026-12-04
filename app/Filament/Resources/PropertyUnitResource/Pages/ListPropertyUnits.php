<?php

namespace App\Filament\Resources\PropertyUnitResource\Pages;

use App\Filament\Resources\PropertyUnitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListPropertyUnits extends ListRecords
{
    use Translatable;

    protected static string $resource = PropertyUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
