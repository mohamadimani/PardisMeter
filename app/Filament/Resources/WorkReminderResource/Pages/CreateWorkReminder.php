<?php

namespace App\Filament\Resources\WorkReminderResource\Pages;

use App\Filament\Resources\WorkReminderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkReminder extends CreateRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    use \App\Filament\Concerns\ConvertsTehranDateTimes;

    /** Typed in Tehran time, stored in UTC (see the trait). */
    protected array $tehranDateTimeFields = ['remind_at'];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data = $this->convertTehranDateTimesForStorage($data);

        return $data;
    }

    protected static string $resource = WorkReminderResource::class;
}
