<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InvestmentResource\Pages;
use App\Models\Investment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Investment requests. Statuses here are record-keeping only: no money moves
 * through the site, so marking an order "paid" is a manual back-office note.
 */
class InvestmentResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = Investment::class;
    protected static ?string $slug = 'investments';
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'املاک';
    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string { return 'درخواست سرمایه‌گذاری'; }
    public static function getPluralModelLabel(): string { return 'درخواست‌های سرمایه‌گذاری'; }
    public static function canCreate(): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $count = Investment::query()->where('status', Investment::STATUS_PENDING_PAYMENT)->count();

        return $count ? (string) $count : null;
    }

    public static function statuses(): array
    {
        return [
            Investment::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
            Investment::STATUS_PAID => 'پرداخت‌شده',
            Investment::STATUS_CANCELLED => 'لغوشده',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('درخواست')->columns(2)->schema([
                Forms\Components\TextInput::make('code')->label('کد پیگیری')->disabled(),
                Forms\Components\Select::make('status')->label('وضعیت')->options(static::statuses())->required()
                    ->helperText('پرداخت از طریق سایت انجام نمی‌شود؛ تغییر وضعیت فقط ثبت دستی است.'),
                Forms\Components\TextInput::make('investor.name')->label('سرمایه‌گذار')->disabled(),
                Forms\Components\TextInput::make('investor.phone')->label('موبایل')->disabled(),
                Forms\Components\TextInput::make('project.title')->label('پروژه')
                    ->formatStateUsing(fn ($record) => $record?->project?->getTranslation('title', 'fa'))->disabled(),
                Forms\Components\TextInput::make('unit.unit_number')->label('واحد')->disabled(),
                Forms\Components\TextInput::make('area')->label('متراژ')->suffix('متر مربع')->disabled(),
                Forms\Components\TextInput::make('price_per_meter')->label('قیمت هر متر')->suffix('تومان')->disabled(),
                Forms\Components\TextInput::make('amount')->label('مبلغ کل')->suffix('تومان')->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('code')->label('کد')->copyable()->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('investor.name')->label('سرمایه‌گذار')->searchable(),
            Tables\Columns\TextColumn::make('investor.phone')->label('موبایل')->searchable(),
            Tables\Columns\TextColumn::make('project.title')->label('پروژه')
                ->formatStateUsing(fn ($state, Investment $record) => $record->project?->getTranslation('title', 'fa')),
            Tables\Columns\TextColumn::make('area')->label('متراژ')->numeric(2)->suffix(' م²')->sortable(),
            Tables\Columns\TextColumn::make('amount')->label('مبلغ')->numeric(locale: 'fa')->suffix(' تومان')->sortable(),
            Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                ->formatStateUsing(fn (string $state) => static::statuses()[$state] ?? $state)
                ->color(fn (string $state) => match ($state) { 'paid' => 'success', 'pending_payment' => 'warning', default => 'gray' }),
            Tables\Columns\TextColumn::make('created_at')->label('ثبت')
                ->formatStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::toJalaliDateTime(\Carbon\Carbon::parse($state, config('app.timezone'))) : null)
                ->sortable(),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(static::statuses()),
            Tables\Filters\SelectFilter::make('real_estate_project_id')->label('پروژه')
                ->options(fn () => \App\Models\RealEstateProject::all()->mapWithKeys(fn ($p) => [$p->id => $p->getTranslation('title', 'fa')])),
        ])->actions([
            Tables\Actions\EditAction::make()->label('مشاهده و تغییر وضعیت'),
        ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvestments::route('/'),
            'edit' => Pages\EditInvestment::route('/{record}/edit'),
        ];
    }
}
