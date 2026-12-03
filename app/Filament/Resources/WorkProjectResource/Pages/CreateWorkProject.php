<?php

namespace App\Filament\Resources\WorkProjectResource\Pages;

use App\Filament\Resources\WorkProjectResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkProject extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected static string $resource = WorkProjectResource::class;
}
