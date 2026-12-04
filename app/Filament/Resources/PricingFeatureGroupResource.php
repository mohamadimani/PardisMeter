<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingFeatureGroupResource\Pages;
use App\Models\PricingFeatureGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PricingFeatureGroupResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = PricingFeatureGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'قیمت‌گذاری';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'دسته‌ی امکانات';
    }

    public static function getPluralModelLabel(): string
    {
        return 'دسته‌بندی امکانات';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('دسته')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('عنوان')
                            ->required()
                            ->maxLength(255)
                            ->helperText('مثلا: هسته و زیرساخت'),

                        Forms\Components\Select::make('icon')
                            ->label('آیکون')
                            ->options(collect(config('pricing-icons'))->map(fn ($i) => $i['label'])->all())
                            ->searchable()
                            ->native(false),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->numeric()
                            ->default(0)
                            ->helperText('دسته‌ها به همین ترتیب زیر هم می‌آیند.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->weight('bold')
                    ->formatStateUsing(fn (PricingFeatureGroup $record) => $record->displayTitle()),

                Tables\Columns\TextColumn::make('features_count')
                    ->counts('features')
                    ->label('تعداد امکانات')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز دسته‌ای ساخته نشده است')
            ->emptyStateDescription('امکانات بدون دسته زیر عنوان «سایر امکانات» نمایش داده می‌شوند.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingFeatureGroups::route('/'),
            'create' => Pages\CreatePricingFeatureGroup::route('/create'),
            'edit' => Pages\EditPricingFeatureGroup::route('/{record}/edit'),
        ];
    }
}
