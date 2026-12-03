<?php

namespace App\Filament\Resources\WorkTaskResource\Pages;

use App\Filament\Resources\WorkTaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkTask extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    use \App\Filament\Concerns\ConvertsTehranDateTimes;

    /** Typed in Tehran time, stored in UTC (see the trait). */
    protected array $tehranDateTimeFields = ['due_at'];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data = $this->convertTehranDateTimesForStorage($data);

        return $data;
    }

    protected static string $resource = WorkTaskResource::class;
}
