<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuoteRequestResource\Pages;
use App\Models\QuoteRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuoteRequestResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = QuoteRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'ارتباطات';

    protected static ?int $navigationSort = 0;

    public static function getModelLabel(): string
    {
        return 'درخواست استعلام';
    }

    public static function getPluralModelLabel(): string
    {
        return 'استعلام‌ها و سفارش‌ها';
    }

    public static function canCreate(): bool
    {
        return false; // created from the public quote form only
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::query()->where('is_read', false)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('مشتری')
                    ->schema([
                        Forms\Components\TextInput::make('name')->label('نام')->disabled(),
                        Forms\Components\TextInput::make('company')->label('شرکت')->disabled(),
                        Forms\Components\TextInput::make('phone')->label('تلفن')->disabled(),
                        Forms\Components\TextInput::make('email')->label('ایمیل')->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('درخواست')
                    ->schema([
                        Forms\Components\TextInput::make('product')->label('محصول')->disabled(),
                        Forms\Components\TextInput::make('grade')->label('گرید')->disabled(),
                        Forms\Components\TextInput::make('quantity')
                            ->label('مقدار')
                            ->disabled()
                            ->formatStateUsing(fn (?string $state, QuoteRequest $record) => trim($state . ' ' . (QuoteRequest::UNITS[$record->unit] ?? ''))),
                        Forms\Components\TextInput::make('packaging')
                            ->label('بسته‌بندی')
                            ->disabled()
                            ->formatStateUsing(fn (?string $state) => QuoteRequest::PACKAGING[$state] ?? $state),
                        Forms\Components\Textarea::make('message')->label('توضیحات مشتری')->disabled()->rows(4)->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('پیگیری')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('وضعیت')
                            ->options(QuoteRequest::STATUSES)
                            ->default('new'),
                        Forms\Components\Toggle::make('is_read')->label('خوانده شده'),
                        Forms\Components\Textarea::make('admin_notes')->label('یادداشت داخلی')->rows(3)->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('اطلاعات فنی')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('locale')->label('زبان بازدیدکننده')->disabled(),
                        Forms\Components\TextInput::make('ip_address')->label('آدرس IP')->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_read')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-check-circle')
                    ->falseIcon('heroicon-s-clock')
                    ->trueColor('gray')
                    ->falseColor('warning'),

                Tables\Columns\TextColumn::make('name')
                    ->label('مشتری')
                    ->description(fn (QuoteRequest $r) => $r->company)
                    ->searchable()
                    ->weight(fn (QuoteRequest $r) => $r->is_read ? null : 'bold'),

                Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable(),

                Tables\Columns\TextColumn::make('product')->label('محصول')->limit(30)->searchable()->toggleable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('مقدار')
                    ->formatStateUsing(fn (?string $state, QuoteRequest $r) => trim($state . ' ' . (QuoteRequest::UNITS[$r->unit] ?? ''))),

                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => QuoteRequest::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'quoted' => 'primary',
                        'closed' => 'gray',
                        default => 'gray',
                    }),

                // Where the sender came from that day (App\Support\Analytics\Attribution).
                Tables\Columns\TextColumn::make('source')
                    ->label('منبع')
                    ->formatStateUsing(fn ($state, $record) => $record->sourceLabel())
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(QuoteRequest::STATUSES),
                Tables\Filters\TernaryFilter::make('is_read')->label('وضعیت خواندن'),
            ])
            ->actions([
                Tables\Actions\Action::make('markRead')
                    ->label('خواندم')
                    ->icon('heroicon-o-check')
                    ->visible(fn (QuoteRequest $record) => ! $record->is_read)
                    ->action(fn (QuoteRequest $record) => $record->markAsRead()),

                Tables\Actions\EditAction::make()->label('مشاهده'),

                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuoteRequests::route('/'),
            'edit' => Pages\EditQuoteRequest::route('/{record}/edit'),
        ];
    }
}
