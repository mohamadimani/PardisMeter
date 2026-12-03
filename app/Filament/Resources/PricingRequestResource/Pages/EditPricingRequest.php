<?php

namespace App\Filament\Resources\PricingRequestResource\Pages;

use App\Filament\Resources\PricingRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPricingRequest extends EditRecord
{
    protected static string $resource = PricingRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Opening a request marks it read — same as QuoteRequest.
        if (! ($data['is_read'] ?? false)) {
            $this->record->markAsRead();
            $data['is_read'] = true;

            // A new request deserves a little celebration (public/js/admin-confetti.js).
            $this->js('window.bambooConfetti?.()');
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // total_price is derived, never typed. The admin edits the base price
        // and the per-module figures; if the sum were not recomputed here the
        // stored total would keep the original number and the list column, the
        // printed sheet and the rows on screen would all disagree.
        $data['total_price'] = \App\Support\Money::toInt($data['base_price'] ?? 0)
            + collect($data['selected_features'] ?? [])
                ->sum(fn ($row) => \App\Support\Money::toInt($row['price'] ?? 0));

        return $data;
    }
}
