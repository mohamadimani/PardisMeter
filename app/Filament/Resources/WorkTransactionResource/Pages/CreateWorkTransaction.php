<?php

namespace App\Filament\Resources\WorkTransactionResource\Pages;

use App\Filament\Resources\WorkTransactionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkTransaction extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected static string $resource = WorkTransactionResource::class;
}
