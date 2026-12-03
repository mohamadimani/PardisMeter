<?php

namespace App\Filament\Resources\WorkProjectResource\Pages;

use App\Filament\Resources\WorkProjectResource;
use App\Models\WorkProject;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWorkProjects extends ListRecords
{
    protected static string $resource = WorkProjectResource::class;

    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }

    /**
     * The list opens on the projects still being worked on; finished ones
     * move to «انجام‌شده» instead of piling up at the top.
     */
    public function getTabs(): array
    {
        $count = fn (array $statuses, bool $in = true) => WorkProject::query()
            ->{$in ? 'whereIn' : 'whereNotIn'}('status', $statuses)->count();

        return [
            'open' => Tab::make('در حال انجام')->icon('heroicon-o-play')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('status', ['completed', 'cancelled']))
                ->badge($count(['completed', 'cancelled'], false))->badgeColor('info'),
            'completed' => Tab::make('انجام‌شده')->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge($count(['completed']))->badgeColor('success'),
            'cancelled' => Tab::make('لغوشده')->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($count(['cancelled']))->badgeColor('gray'),
            'all' => Tab::make('همه')->badge(WorkProject::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'all';
    }
}
