<?php

namespace App\Filament\Resources\QuoteRequestResource\Pages;

use App\Filament\Resources\QuoteRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuoteRequest extends EditRecord
{
    protected static string $resource = QuoteRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Opening a request marks it read.
        if (! ($data['is_read'] ?? false)) {
            $this->record->markAsRead();
            $data['is_read'] = true;

            // A new request deserves a little celebration (public/js/admin-confetti.js).
            $this->js('window.bambooConfetti?.()');
        }

        return $data;
    }
}
