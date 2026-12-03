<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\QuoteRequestResource;
use App\Models\QuoteRequest;
use App\Support\LocalizedDate;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Recent quote requests that still need a response. */
class PendingQuotes extends TableWidget
{
    protected static ?int $sort = -9;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasPermission('quote_requests');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('استعلام‌های در انتظار رسیدگی')
            ->description('درخواست‌هایی که هنوز نهایی نشده‌اند.')
            ->emptyStateHeading('درخواست بازی وجود ندارد')
            ->emptyStateDescription('استعلام تازه از فرم سایت، اینجا نمایش داده می‌شود.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->query(QuoteRequest::query()->where('status', '!=', 'closed')->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('درخواست‌دهنده')->description(fn (QuoteRequest $record) => $record->phone),
                TextColumn::make('product')->label('محصول')->placeholder('—')->wrap()->limit(50),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn (QuoteRequest $record) => QuoteRequest::STATUSES[$record->status] ?? $record->status)->color(fn (QuoteRequest $record) => $record->status === 'new' ? 'warning' : 'info'),
                TextColumn::make('created_at')->label('زمان دریافت')->formatStateUsing(fn (QuoteRequest $record) => LocalizedDate::toJalaliDateTime($record->created_at, 'yyyy/MM/dd HH:mm'))->description(fn (QuoteRequest $record) => $record->created_at?->diffForHumans()),
            ])
            ->actions([
                Action::make('open')->label('رسیدگی')->icon('heroicon-m-arrow-left-circle')->url(fn (QuoteRequest $record) => QuoteRequestResource::getUrl('edit', ['record' => $record])),
            ])
            ->headerActions([
                Action::make('all')->label('همه‌ی استعلام‌ها')->link()->url(QuoteRequestResource::getUrl('index')),
            ]);
    }
}
