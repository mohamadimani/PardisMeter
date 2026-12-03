<?php

namespace App\Filament\Concerns;

use App\Support\LocalizedDate;
use Illuminate\Support\Carbon;

/**
 * Jalali "date time" fields typed in Tehran time, stored as UTC.
 *
 * The conversion lives on the page, not on the field: the form is filled from
 * the raw database string (always UTC "Y-m-d H:i:s") and the typed value is
 * converted once, right before saving. Relying on the field's
 * formatStateUsing/dehydrateStateUsing let the live edit form show the stored
 * UTC clock (3.5 hours early) after saving and reloading a reminder.
 *
 * The page lists its fields in $tehranDateTimeFields.
 */
trait ConvertsTehranDateTimes
{
    /** Raw stored UTC value → "۱۴۰۵/۰۸/۲۰ ۱۲:۲۰" in Tehran time. */
    public static function utcToTehranJalali(?string $raw): ?string
    {
        if (blank($raw)) {
            return null;
        }

        $instant = Carbon::createFromFormat('Y-m-d H:i:s', substr($raw, 0, 19), 'UTC');

        return $instant ? LocalizedDate::toJalaliDateTime($instant) : null;
    }

    /** Typed Jalali Tehran value → UTC "Y-m-d H:i:s" for the database. */
    public static function tehranJalaliToUtc(?string $value): ?string
    {
        return filled($value) ? LocalizedDate::fromJalaliDateTime($value) : null;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ($this->tehranDateTimeFields as $field) {
            $data[$field] = static::utcToTehranJalali($this->getRecord()->getRawOriginal($field));
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->convertTehranDateTimesForStorage($data);
    }

    protected function convertTehranDateTimesForStorage(array $data): array
    {
        foreach ($this->tehranDateTimeFields as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = static::tehranJalaliToUtc($data[$field]);
            }
        }

        return $data;
    }

    /** After saving, show the stored value again in Tehran time. */
    protected function afterSave(): void
    {
        $record = $this->getRecord()->fresh();

        foreach ($this->tehranDateTimeFields as $field) {
            data_set($this->data, $field, static::utcToTehranJalali($record?->getRawOriginal($field)));
        }
    }
}
