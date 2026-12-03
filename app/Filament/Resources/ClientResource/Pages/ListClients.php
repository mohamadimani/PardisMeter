<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }

    /**
     * Opens on real clients; leads, clients with a project in progress and
     * inactive ones each have their own tab, so the status column is not
     * needed to tell them apart.
     */
    public function getTabs(): array
    {
        $status = fn (string $s) => fn (Builder $query) => $query->where('status', $s);
        $withOpenProject = fn (Builder $query) => $query->whereHas('projects', fn ($q) => $q->whereNotIn('status', ['completed', 'cancelled']));

        return [
            'active' => Tab::make('مشتریان')->icon('heroicon-o-user-group')
                ->modifyQueryUsing($status('active'))->badge(Client::query()->where('status', 'active')->count())->badgeColor('success'),
            'lead' => Tab::make('سرنخ‌ها')->icon('heroicon-o-sparkles')
                ->modifyQueryUsing($status('lead'))->badge(Client::query()->where('status', 'lead')->count())->badgeColor('warning'),
            'with_project' => Tab::make('دارای پروژه‌ی فعال')->icon('heroicon-o-briefcase')
                ->modifyQueryUsing($withOpenProject)->badge($withOpenProject(Client::query())->count())->badgeColor('info'),
            'inactive' => Tab::make('غیرفعال')->icon('heroicon-o-archive-box')
                ->modifyQueryUsing($status('inactive'))->badge(Client::query()->where('status', 'inactive')->count())->badgeColor('gray'),
            'all' => Tab::make('همه')->badge(Client::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'active';
    }
}
