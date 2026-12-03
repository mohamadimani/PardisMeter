<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditClient extends EditRecord
{
    use \App\Filament\Concerns\RedirectsToIndex;

    protected static string $resource = ClientResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}
