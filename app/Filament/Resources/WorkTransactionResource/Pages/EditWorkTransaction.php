<?php

namespace App\Filament\Resources\WorkTransactionResource\Pages;

use App\Filament\Resources\WorkTransactionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWorkTransaction extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    protected static string $resource = WorkTransactionResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
