<?php

namespace App\Filament\Widgets;

use App\Support\LocalizedDate;
use Filament\Widgets\Widget;

/** A calm, personal entry point for the admin dashboard. */
class DashboardWelcome extends Widget
{
    protected static ?int $sort = -20;

    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.dashboard-welcome';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'name' => auth()->user()?->name,
            'date' => LocalizedDate::format(now(LocalizedDate::displayTimezone()), app()->getLocale(), 'EEEE، d MMMM y'),
        ];
    }
}
