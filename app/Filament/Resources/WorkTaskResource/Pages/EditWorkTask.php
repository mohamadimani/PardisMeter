<?php

namespace App\Filament\Resources\WorkTaskResource\Pages;

use App\Filament\Resources\WorkTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWorkTask extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    use \App\Filament\Concerns\ConvertsTehranDateTimes;

    /** Typed in Tehran time, stored in UTC (see the trait). */
    protected array $tehranDateTimeFields = ['due_at'];

    protected static string $resource = WorkTaskResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
