<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Messages nobody has answered yet.
 *
 * The first thing the office should see on opening the panel: people are
 * waiting. The table is deliberately short — the full list has its own page.
 */
class PendingMessages extends TableWidget
{
    protected static ?int $sort = -10;

    /** Customer messages: only for someone who may open them. */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasPermission('contact_messages');
    }

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    public function table(Table $table): Table
    {
        return $table
            ->heading('پیام‌های در انتظار رسیدگی')
            ->description('تازه‌ترین پیام‌هایی که هنوز خوانده نشده‌اند.')
            ->emptyStateHeading('صندوق خالی است')
            ->emptyStateDescription('هر پیام تازه‌ای که از فرم تماس سایت بیاید، همین‌جا نمایش داده می‌شود.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->query(
                ContactMessage::query()
                    ->where('is_read', false)
                    ->latest()
                    ->limit(5)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('فرستنده')
                    ->description(fn (ContactMessage $record) => $record->phone ?: $record->email),

                TextColumn::make('subject')
                    ->label('موضوع')
                    ->placeholder('بدون موضوع')
                    ->wrap()
                    ->limit(60),

                TextColumn::make('locale')
                    ->label('زبان')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('created_at')
                    ->label('زمان دریافت')
                    ->dateTime('Y/m/d H:i')
                    ->description(fn (ContactMessage $record) => $record->created_at?->diffForHumans()),
            ])
            ->actions([
                Action::make('open')
                    ->label('رسیدگی')
                    ->icon('heroicon-m-arrow-left-circle')
                    ->url(fn (ContactMessage $record) => ContactMessageResource::getUrl('edit', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('همه‌ی پیام‌ها')
                    ->link()
                    ->url(ContactMessageResource::getUrl('index')),
            ]);
    }
}
