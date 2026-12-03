<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VisitResource\Pages;
use App\Models\Visit;
use App\Support\Analytics\GeoIp;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The raw log behind the analytics dashboard.
 *
 * Read-only by design: these rows are a record of what happened, and an
 * editable audit log is not an audit log. Deletion is allowed in bulk so a
 * burst of junk traffic can be cleared out by hand.
 */
class VisitResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = Visit::class;

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationGroup = 'آمار و تحلیل';

    // After the dashboard: the summary is what you open, the raw log is where
    // you go when the summary raised a question.
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'بازدید';
    }

    public static function getPluralModelLabel(): string
    {
        return 'گزارش خام بازدیدها';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('زمان')
                    ->state(fn (Visit $r): ?string => \App\Support\LocalizedDate::toJalaliDateTime($r->created_at))
                    ->description(fn (Visit $r): string => $r->created_at?->diffForHumans() ?? '')
                    ->sortable(),

                Tables\Columns\TextColumn::make('path')
                    ->label('صفحه')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn (Visit $r): string => $r->fullPath()),

                Tables\Columns\TextColumn::make('country')
                    ->label('کشور')
                    ->state(fn (Visit $r): string => $r->country
                        ? $r->countryFlag() . ' ' . $r->countryName()
                        : '—')
                    ->searchable(),

                Tables\Columns\TextColumn::make('device_type')
                    ->label('دستگاه')
                    ->badge()
                    ->state(fn (Visit $r): string => $r->deviceLabel())
                    ->color(fn (Visit $r): string => match ($r->device_type) {
                        'mobile' => 'success',
                        'tablet' => 'info',
                        'desktop' => 'gray',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('browser')
                    ->label('مرورگر')
                    ->state(fn (Visit $r): string => $r->browserLabel())
                    ->description(fn (Visit $r): ?string => $r->platform),

                Tables\Columns\TextColumn::make('referer_type')
                    ->label('منبع')
                    ->badge()
                    ->color('gray')
                    ->state(fn (Visit $r): string => $r->sourceLabel())
                    ->description(fn (Visit $r): ?string => $r->search_engine ?: $r->referer_host),

                Tables\Columns\TextColumn::make('is_human_verified')
                    ->label('نوع')
                    ->badge()
                    ->state(fn (Visit $r): string => match (true) {
                        $r->is_bot => 'ربات',
                        $r->is_human_verified => 'انسان',
                        default => 'نامعلوم',
                    })
                    ->color(fn (Visit $r): string => match (true) {
                        $r->is_bot => 'warning',
                        $r->is_human_verified => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('time_on_page')
                    ->label('ماندن')
                    ->state(fn (Visit $r): string => $r->time_on_page ? $r->time_on_page . ' ثانیه' : '—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('user_agent')
                    ->label('User-Agent')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('duration_ms')
                    ->label('زمان پاسخ')
                    ->state(fn (Visit $r): string => $r->duration_ms ? $r->duration_ms . 'ms' : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_bot')
                    ->label('ربات')
                    ->placeholder('همه')
                    ->trueLabel('فقط ربات‌ها')
                    ->falseLabel('بدون ربات'),

                Tables\Filters\TernaryFilter::make('is_human_verified')
                    ->label('انسان تأییدشده')
                    ->placeholder('همه')
                    ->trueLabel('فقط تأییدشده‌ها')
                    ->falseLabel('تأییدنشده'),

                Tables\Filters\SelectFilter::make('device_type')
                    ->label('دستگاه')
                    ->options(Visit::DEVICE_LABELS),

                Tables\Filters\SelectFilter::make('referer_type')
                    ->label('منبع')
                    ->options(Visit::SOURCE_LABELS),

                Tables\Filters\SelectFilter::make('country')
                    ->label('کشور')
                    ->options(fn (): array => Visit::query()
                        ->whereNotNull('country')
                        ->distinct()
                        ->orderBy('country')
                        ->pluck('country')
                        ->mapWithKeys(fn ($c) => [$c => GeoIp::flag($c) . ' ' . GeoIp::name($c)])
                        ->all())
                    ->searchable(),

                Tables\Filters\Filter::make('today')
                    ->label('فقط امروز')
                    ->query(fn (Builder $q) => $q->whereDate('created_at', today())),
            ])
            ->actions([])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز بازدیدی ثبت نشده است')
            ->emptyStateDescription('به‌محض اینکه کسی صفحه‌ای از سایت را باز کند، اینجا می‌آید.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisits::route('/'),
        ];
    }
}
