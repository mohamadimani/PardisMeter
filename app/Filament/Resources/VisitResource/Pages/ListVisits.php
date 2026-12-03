<?php

namespace App\Filament\Resources\VisitResource\Pages;

use App\Filament\Resources\VisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVisits extends ListRecords
{
    protected static string $resource = VisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('dashboard')
                ->label('داشبورد آمار')
                ->icon('heroicon-o-chart-bar-square')
                ->color('gray')
                ->url(fn (): string => \App\Filament\Pages\Analytics::getUrl()),
        ];
    }
}
