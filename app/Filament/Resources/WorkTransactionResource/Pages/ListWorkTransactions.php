<?php

namespace App\Filament\Resources\WorkTransactionResource\Pages;

use App\Filament\Resources\WorkTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWorkTransactions extends ListRecords
{
    protected static string $resource = WorkTransactionResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
