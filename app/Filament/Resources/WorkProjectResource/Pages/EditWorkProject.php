<?php

namespace App\Filament\Resources\WorkProjectResource\Pages;

use App\Filament\Resources\WorkProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWorkProject extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    protected static string $resource = WorkProjectResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
