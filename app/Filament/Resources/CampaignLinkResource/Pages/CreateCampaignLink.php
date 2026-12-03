<?php

namespace App\Filament\Resources\CampaignLinkResource\Pages;

use App\Filament\Resources\CampaignLinkResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCampaignLink extends CreateRecord
{
    protected static string $resource = CampaignLinkResource::class;

    /** Back to the list, where the new short link can be copied straight away. */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
