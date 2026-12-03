<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AssistantChat;
use App\Filament\Pages\MorningReport;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\WorkProjectResource;
use App\Filament\Resources\WorkTaskResource;
use Filament\Widgets\Widget;

/**
 * Quick links at the top of the dashboard to the pages used every day. Each
 * box shows only if the user may open that page (these are super-admin
 * sections, see App\Support\AdminPermissions).
 */
class QuickLinks extends Widget
{
    protected static ?int $sort = -30;

    // Rendered with the page, not lazily: these are the first thing to click.
    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.quick-links';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return count(static::links()) > 0;
    }

    /** @return list<array{label: string, icon: string, url: string, tone: string}> */
    public static function links(): array
    {
        $items = [
            [MorningReport::class, 'گزارش صبحگاهی', 'heroicon-o-sun', 'warning', fn () => MorningReport::getUrl()],
            [AssistantChat::class, 'گفتگو با دستیار', 'heroicon-o-sparkles', 'primary', fn () => AssistantChat::getUrl()],
            [WorkTaskResource::class, 'وظایف', 'heroicon-o-clipboard-document-check', 'info', fn () => WorkTaskResource::getUrl()],
            [WorkProjectResource::class, 'پروژه‌ها', 'heroicon-o-briefcase', 'success', fn () => WorkProjectResource::getUrl()],
            [ClientResource::class, 'مشتریان', 'heroicon-o-user-group', 'danger', fn () => ClientResource::getUrl()],
        ];

        $links = [];
        foreach ($items as [$class, $label, $icon, $tone, $url]) {
            $allowed = method_exists($class, 'canAccess') ? $class::canAccess() : $class::canViewAny();
            if ($allowed) {
                $links[] = ['label' => $label, 'icon' => $icon, 'tone' => $tone, 'url' => $url()];
            }
        }

        return $links;
    }

    protected function getViewData(): array
    {
        return ['links' => static::links()];
    }
}
