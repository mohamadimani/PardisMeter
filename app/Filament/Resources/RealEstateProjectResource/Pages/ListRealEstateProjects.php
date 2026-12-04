<?php

namespace App\Filament\Resources\RealEstateProjectResource\Pages;

use App\Filament\Resources\RealEstateProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Concerns\Translatable;

class ListRealEstateProjects extends ListRecords
{
    use Translatable;

    protected static string $resource = RealEstateProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\CreateAction::make(),
        ];
    }
}
