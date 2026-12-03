<?php

namespace App\Filament\Resources\CampaignLinkResource\Pages;

use App\Filament\Resources\CampaignLinkResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCampaignLink extends EditRecord
{
    protected static string $resource = CampaignLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
