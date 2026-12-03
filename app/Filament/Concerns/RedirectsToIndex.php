<?php

namespace App\Filament\Concerns;

/**
 * After «ایجاد» or «ذخیره», go back to the resource's list so the new or
 * edited record is visible there (Filament's default stays on the form).
 */
trait RedirectsToIndex
{
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
