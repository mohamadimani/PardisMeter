<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ArticleResource;
use App\Models\Article;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The newest articles, with a shortcut straight to editing them.
 *
 * Drafts and scheduled posts are included on purpose: what is not yet live is
 * exactly what someone still has to finish.
 */
class RecentArticles extends TableWidget
{
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasPermission('articles');
    }

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('تازه‌ترین مقالات')
            ->emptyStateHeading('هنوز مقاله‌ای ثبت نشده است')
            ->emptyStateDescription('از منوی «محتوا» مقاله‌ی تازه‌ای بسازید.')
            ->emptyStateIcon('heroicon-o-document-plus')
            ->query(
                Article::query()
                    ->with('category')
                    ->latest('created_at')
                    ->limit(6)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('title')
                    ->label('عنوان')
                    ->wrap()
                    ->limit(70),

                TextColumn::make('category.name')
                    ->label('دسته')
                    ->placeholder('بدون دسته')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('is_published')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (Article $record) => match (true) {
                        ! $record->is_published => 'پیش‌نویس',
                        (bool) $record->published_at?->isFuture() => 'زمان‌بندی‌شده',
                        default => 'منتشر شده',
                    })
                    ->color(fn (Article $record) => match (true) {
                        ! $record->is_published => 'gray',
                        (bool) $record->published_at?->isFuture() => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('views')
                    ->label('بازدید')
                    ->alignEnd(),

                TextColumn::make('created_at')
                    ->label('ساخته شده')
                    ->dateTime('Y/m/d')
                    ->description(fn (Article $record) => $record->created_at?->diffForHumans()),
            ])
            ->actions([
                Action::make('edit')
                    ->label('ویرایش')
                    ->icon('heroicon-m-pencil-square')
                    ->url(fn (Article $record) => ArticleResource::getUrl('edit', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('همه‌ی مقالات')
                    ->link()
                    ->url(ArticleResource::getUrl('index')),
            ]);
    }
}
