<?php

namespace App\Filament\Resources\FestivalOrderResource\Pages;

use App\Filament\Resources\FestivalOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewFestivalOrder extends ViewRecord
{
    protected static string $resource = FestivalOrderResource::class;
    protected function getHeaderActions(): array { return []; }
}
