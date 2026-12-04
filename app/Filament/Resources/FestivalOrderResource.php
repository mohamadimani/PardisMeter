<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FestivalOrderResource\Pages;
use App\Models\FestivalOrder;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema;

class FestivalOrderResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = FestivalOrder::class;
    protected static ?string $slug = 'festival-orders';
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'جشنواره';
    protected static ?int $navigationSort = 9;

    public static function getModelLabel(): string { return 'سفارش جشنواره'; }
    public static function getPluralModelLabel(): string { return 'سفارش‌های جشنواره'; }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        if (! Schema::hasTable('festival_orders') || ! Schema::hasColumn('festival_orders', 'is_reviewed')) {
            return null;
        }

        return (string) (static::getModel()::query()->where('is_reviewed', false)->count() ?: '') ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('سفارش')->columns(2)->schema([
                Forms\Components\TextInput::make('code')->label('کد سفارش')->disabled(),
                Forms\Components\TextInput::make('status')->label('وضعیت')->formatStateUsing(fn ($state) => FestivalOrder::STATUSES[$state] ?? $state)->disabled(),
                Forms\Components\TextInput::make('festival.title')->label('جشنواره')->disabled(),
                Forms\Components\TextInput::make('package_title')->label('پکیج')->disabled(),
                Forms\Components\TextInput::make('amount')->label('مبلغ')->suffix('تومان')->numeric()->disabled(),
                Forms\Components\TextInput::make('name')->label('نام مشتری')->disabled(),
                Forms\Components\TextInput::make('phone')->label('موبایل')->disabled(),
                Forms\Components\TextInput::make('business_name')->label('کسب‌وکار')->disabled(),
                Forms\Components\TextInput::make('domain')->label('دامنه')->disabled(),
                Forms\Components\TextInput::make('ref_id')->label('کد رهگیری درگاه')->disabled(),
                Forms\Components\Textarea::make('notes')->label('توضیحات مشتری')->disabled()->columnSpanFull(),
                Forms\Components\TextInput::make('created_at')->label('زمان ثبت')->formatStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::toJalaliDateTime(Carbon::parse($state, config('app.timezone'))) : null)->disabled(),
                Forms\Components\TextInput::make('paid_at')->label('زمان پرداخت')->formatStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::toJalaliDateTime(Carbon::parse($state, config('app.timezone'))) : null)->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('code')->label('کد')->copyable()->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('festival.title')->label('جشنواره')->searchable(),
            Tables\Columns\TextColumn::make('name')->label('مشتری')->searchable(),
            Tables\Columns\ToggleColumn::make('is_reviewed')->label('بررسی شد'),
            Tables\Columns\TextColumn::make('phone')->label('موبایل')->searchable(),
            Tables\Columns\TextColumn::make('package_title')->label('پکیج'),
            Tables\Columns\TextColumn::make('amount')->label('مبلغ')->numeric(locale: 'fa')->suffix(' تومان'),
            Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                ->formatStateUsing(fn (string $state) => FestivalOrder::STATUSES[$state] ?? $state)
                ->color(fn (string $state) => match ($state) { 'paid' => 'success', 'pending' => 'warning', 'request' => 'info', default => 'danger' }),
            Tables\Columns\TextColumn::make('created_at')->label('ثبت')->formatStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::toJalaliDateTime(Carbon::parse($state, config('app.timezone'))) : null)->sortable(),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(FestivalOrder::STATUSES),
            Tables\Filters\SelectFilter::make('festival_id')->label('جشنواره')->relationship('festival', 'title'),
        ])->actions([
            Tables\Actions\Action::make('view')->label('جزئیات')->icon('heroicon-o-eye')
                ->url(fn (FestivalOrder $record) => static::getUrl('view', ['record' => $record])),
        ])->recordClasses(fn (FestivalOrder $record) => $record->is_reviewed ? 'opacity-60' : 'bg-warning-50 dark:bg-warning-400/10')
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListFestivalOrders::route('/'), 'view' => Pages\ViewFestivalOrder::route('/{record}')];
    }
}
