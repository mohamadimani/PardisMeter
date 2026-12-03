<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditProject extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = ProjectResource::class;

    public function updatedActiveLocale(?string $newActiveLocale = null): void
    {
        $this->pluginUpdatedActiveLocale($newActiveLocale ?? $this->activeLocale);

        $this->dispatch("translatable-editors-refresh", state: $this->data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
