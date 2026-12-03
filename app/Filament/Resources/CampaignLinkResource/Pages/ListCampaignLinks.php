<?php

namespace App\Filament\Resources\CampaignLinkResource\Pages;

use App\Filament\Resources\CampaignLinkResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCampaignLinks extends ListRecords
{
    protected static string $resource = CampaignLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
