<?php

namespace App\Filament\Resources\FestivalOrderResource\Pages;

use App\Filament\Resources\FestivalOrderResource;
use App\Models\FestivalOrder;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListFestivalOrders extends ListRecords
{
    protected static string $resource = FestivalOrderResource::class;

    public function getTabs(): array
    {
        $unreviewed = fn (Builder $query) => $query->where('is_reviewed', false);
        $reviewed = fn (Builder $query) => $query->where('is_reviewed', true);

        return [
            'unreviewed' => Tab::make('بررسی‌نشده')->icon('heroicon-o-eye')->modifyQueryUsing($unreviewed)
                ->badge($unreviewed(FestivalOrder::query())->count())->badgeColor('warning'),
            'reviewed' => Tab::make('بررسی‌شده')->icon('heroicon-o-check-circle')->modifyQueryUsing($reviewed)
                ->badge($reviewed(FestivalOrder::query())->count())->badgeColor('success'),
            'all' => Tab::make('همه')->icon('heroicon-o-queue-list')->badge(FestivalOrder::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'unreviewed';
    }
}
