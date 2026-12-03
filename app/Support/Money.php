<?php

namespace App\Support;

use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Toman amounts in the panel.
 *
 * Amount fields show thousands separators while typing ("12,500,000") and
 * the amount in Persian words underneath (public/js/toman-words.js). The
 * separators are stripped before validation and saving, but a raw $get()
 * inside a form still sees them — read such values with Money::toInt().
 */
class Money
{
    /** "12,500,000", "۱۲٬۵۰۰٬۰۰۰", 12500000 → 12500000. */
    public static function toInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        $digits = preg_replace('/\D/u', '', strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));

        return $digits === '' ? 0 : (int) $digits;
    }

    /** Applies the amount input behaviour to a TextInput. */
    public static function input(TextInput $input): TextInput
    {
        return $input
            ->numeric()
            // numeric() makes it type="number", which cannot hold separators.
            ->type('text')
            ->inputMode('numeric')
            ->mask(RawJs::make('$money($input)'))
            ->stripCharacters(',')
            ->extraInputAttributes(['data-toman' => 'true', 'dir' => 'ltr']);
    }
}
