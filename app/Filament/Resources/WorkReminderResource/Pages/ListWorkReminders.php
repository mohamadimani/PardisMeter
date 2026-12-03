<?php

namespace App\Filament\Resources\WorkReminderResource\Pages;

use App\Filament\Resources\WorkReminderResource;
use App\Models\WorkReminder;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWorkReminders extends ListRecords
{
    protected static string $resource = WorkReminderResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }

    /**
     * Opens on what is still ahead; once the bell has rung a reminder moves to
     * «اعلان‌شده», and to «انجام‌شده» when marked done.
     */
    public function getTabs(): array
    {
        $pending = fn (Builder $query) => $query->whereNull('completed_at')->whereNull('notified_at');
        $notified = fn (Builder $query) => $query->whereNull('completed_at')->whereNotNull('notified_at');
        $done = fn (Builder $query) => $query->whereNotNull('completed_at');

        return [
            'pending' => Tab::make('در انتظار')->icon('heroicon-o-clock')
                ->modifyQueryUsing($pending)->badge($pending(WorkReminder::query())->count())->badgeColor('warning'),
            'notified' => Tab::make('اعلان‌شده')->icon('heroicon-o-bell-alert')
                ->modifyQueryUsing($notified)->badge($notified(WorkReminder::query())->count())->badgeColor('info'),
            'done' => Tab::make('انجام‌شده')->icon('heroicon-o-check-circle')
                ->modifyQueryUsing($done)->badge($done(WorkReminder::query())->count())->badgeColor('success'),
            'all' => Tab::make('همه')->badge(WorkReminder::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'pending';
    }
}
