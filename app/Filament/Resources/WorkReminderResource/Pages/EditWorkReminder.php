<?php

namespace App\Filament\Resources\WorkReminderResource\Pages;

use App\Filament\Resources\WorkReminderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWorkReminder extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    use \App\Filament\Concerns\ConvertsTehranDateTimes;

    /** Typed in Tehran time, stored in UTC (see the trait). */
    protected array $tehranDateTimeFields = ['remind_at'];

    protected static string $resource = WorkReminderResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
