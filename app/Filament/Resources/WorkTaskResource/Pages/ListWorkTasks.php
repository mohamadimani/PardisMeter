<?php

namespace App\Filament\Resources\WorkTaskResource\Pages;

use App\Filament\Resources\WorkTaskResource;
use App\Models\WorkTask;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWorkTasks extends ListRecords
{
    protected static string $resource = WorkTaskResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }

    /** Opens on the open work (todo + doing); finished tasks have their own tab. */
    public function getTabs(): array
    {
        $status = fn (array $statuses) => fn (Builder $query) => $query->whereIn('status', $statuses);
        $count = fn (array $statuses) => WorkTask::query()->whereIn('status', $statuses)->count();
        $tab = fn (string $label, string $icon, array $statuses, string $color) => Tab::make($label)->icon($icon)
            ->modifyQueryUsing($status($statuses))->badge($count($statuses))->badgeColor($color);

        return [
            'open' => $tab('باز', 'heroicon-o-inbox-stack', ['todo', 'doing'], 'primary'),
            'todo' => $tab('انجام‌نشده', 'heroicon-o-stop-circle', ['todo'], 'gray'),
            'doing' => $tab('در حال انجام', 'heroicon-o-play', ['doing'], 'info'),
            'done' => $tab('انجام‌شده', 'heroicon-o-check-circle', ['done'], 'success'),
            'cancelled' => $tab('لغوشده', 'heroicon-o-x-circle', ['cancelled'], 'gray'),
            'all' => Tab::make('همه')->badge(WorkTask::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'open';
    }
}
