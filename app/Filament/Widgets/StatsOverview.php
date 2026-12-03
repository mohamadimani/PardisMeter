<?php

namespace App\Filament\Widgets;

use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\GalleryImage;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Service;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The numbers the office should see before anything else.
 *
 * Ordered by urgency, not importance: work left undone comes first, content
 * counts last. A red stat means something needs doing today.
 */
class StatsOverview extends BaseWidget
{
    protected static ?int $sort = -5;

    /** Each card needs its own section; a colleague with none of them sees no row. */
    protected const CARD_PERMISSIONS = [
        'unreadMessages' => 'contact_messages',
        'openQuotes' => 'quote_requests',
        'publishedArticles' => 'articles',
        'catalogue' => 'projects',
    ];

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && collect(self::CARD_PERMISSIONS)->contains(fn ($key) => $user->hasPermission($key));
    }

    protected function getStats(): array
    {
        $user = auth()->user();

        return collect(self::CARD_PERMISSIONS)
            ->filter(fn (string $key) => $user?->hasPermission($key))
            ->keys()
            ->map(fn (string $method) => $this->{$method}())
            ->values()
            ->all();
    }

    private function unreadMessages(): Stat
    {
        $unread = ContactMessage::where('is_read', false)->count();

        return Stat::make('پیام‌های خوانده‌نشده', $unread)
            ->description($unread === 0
                ? 'صندوق خالی است'
                : 'از مجموع ' . ContactMessage::count() . ' پیام')
            ->descriptionIcon($unread === 0 ? 'heroicon-m-check-circle' : 'heroicon-m-inbox-arrow-down')
            ->icon('heroicon-o-inbox')
            ->color($unread === 0 ? 'success' : 'danger');
    }

    private function openQuotes(): Stat
    {
        $open = QuoteRequest::where('is_read', false)->count();

        return Stat::make('استعلام‌های بی‌پاسخ', $open)
            ->description($open === 0 ? 'همه رسیدگی شده‌اند' : 'در انتظار رسیدگی')
            ->descriptionIcon($open === 0 ? 'heroicon-m-check-circle' : 'heroicon-m-clock')
            ->icon('heroicon-o-clipboard-document-list')
            ->color($open === 0 ? 'success' : 'warning');
    }

    private function publishedArticles(): Stat
    {
        $published = Article::published()->count();
        $total = Article::count();
        $drafts = $total - $published;

        return Stat::make('مقالات منتشرشده', $published)
            ->description($drafts > 0 ? $drafts . ' پیش‌نویس در انتظار' : 'پیش‌نویسی باقی نمانده')
            ->descriptionIcon($drafts > 0 ? 'heroicon-m-pencil-square' : 'heroicon-m-check-circle')
            ->icon('heroicon-o-newspaper')
            ->color('primary');
    }

    /** Everything the public site shows off: services, projects, gallery. */
    private function catalogue(): Stat
    {
        return Stat::make('خدمات و نمونه‌کارها', Service::count() . ' / ' . Project::count())
            ->description(GalleryImage::count() . ' تصویر در گالری')
            ->descriptionIcon('heroicon-m-photo')
            ->icon('heroicon-o-briefcase')
            ->color('gray');
    }
}
