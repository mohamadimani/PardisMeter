<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyUnitResource\Pages;
use App\Filament\Support\Upload;
use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PropertyUnitResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;
    use Translatable;

    protected static ?string $model = PropertyUnit::class;
    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static ?string $navigationGroup = 'املاک';
    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'واحد ملکی';
    }

    public static function getPluralModelLabel(): string
    {
        return 'واحدهای ملکی';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('شناسه و مشخصات واحد')
                ->schema([
                    Forms\Components\Select::make('real_estate_project_id')
                        ->label('پروژه ملکی')
                        ->options(fn () => RealEstateProject::query()->orderBy('id')->get()
                            ->mapWithKeys(fn (RealEstateProject $project) => [
                                $project->id => $project->getTranslation('title', app()->getLocale()),
                            ])->all())
                        ->searchable()->required()->native(false),
                    Forms\Components\TextInput::make('unit_number')->label('شماره واحد / کد داخلی')->required()->maxLength(80),
                    Forms\Components\Select::make('unit_type')->label('نوع واحد')->options([
                        'apartment' => 'آپارتمان',
                        'commercial' => 'واحد تجاری',
                        'office' => 'واحد اداری',
                        'parking' => 'پارکینگ',
                        'storage' => 'انباری',
                    ])->required()->default('apartment')->native(false),
                    Forms\Components\TextInput::make('floor')->label('طبقه')->numeric()->integer(),
                    Forms\Components\TextInput::make('area')->label('متراژ')->numeric()->minValue(0)->suffix('مترمربع'),
                    Forms\Components\TextInput::make('bedrooms')->label('تعداد اتاق خواب')->numeric()->integer()->minValue(0),
                    Forms\Components\TextInput::make('bathrooms')->label('تعداد سرویس بهداشتی')->numeric()->integer()->minValue(0),
                    Forms\Components\TextInput::make('parking_count')->label('تعداد پارکینگ')->numeric()->integer()->minValue(0)->default(0),
                    Forms\Components\Select::make('orientation')->label('جهت واحد')->options([
                        'north' => 'شمالی', 'south' => 'جنوبی', 'east' => 'شرقی', 'west' => 'غربی',
                        'northeast' => 'شمال شرقی', 'northwest' => 'شمال غربی',
                        'southeast' => 'جنوب شرقی', 'southwest' => 'جنوب غربی',
                    ])->native(false),
                    Forms\Components\Toggle::make('has_storage')->label('دارای انباری')->default(false),
                    Forms\Components\Toggle::make('has_balcony')->label('دارای بالکن')->default(false),
                ])->columns(2),

            Forms\Components\Section::make('توضیحات و امکانات')
                ->schema([
                    Forms\Components\RichEditor::make('description')->label('توضیحات واحد')->columnSpanFull(),
                    Forms\Components\TagsInput::make('features')->label('امکانات اختصاصی واحد')->columnSpanFull(),
                ]),

            Forms\Components\Section::make('نقشه و تصاویر')
                ->schema([
                    Forms\Components\FileUpload::make('plan_image')->label('تصویر نقشه واحد')->image()
                        ->disk('public')->visibility('public')
                        ->directory('real-estate/units/plans')
                        ->getUploadedFileNameForStorageUsing(Upload::normalizedName()),
                    Forms\Components\FileUpload::make('images')->label('تصاویر واحد')->image()->multiple()->reorderable()
                        ->disk('public')->visibility('public')
                        ->directory('real-estate/units/gallery')
                        ->getUploadedFileNameForStorageUsing(Upload::normalizedName()),
                ])->columns(2),

            Forms\Components\Section::make('وضعیت نمایش')
                ->schema([
                    Forms\Components\Select::make('status')->label('وضعیت واحد')->options([
                        'available' => 'قابل ارائه',
                        'reserved' => 'رزروشده',
                        'sold' => 'واگذارشده',
                        'unavailable' => 'فعلاً غیرقابل ارائه',
                    ])->required()->default('available')->native(false),
                    Forms\Components\Toggle::make('is_listed')->label('نمایش در صفحه عمومی پروژه')->default(false)
                        ->helperText('فقط واحدهای انتخاب‌شده و متعلق به پروژه منتشرشده در سایت نمایش داده می‌شوند.'),
                    Forms\Components\TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->integer()->default(0),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('unit_number')->label('شماره واحد')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('realEstateProject.title')->label('پروژه ملکی')
                    ->formatStateUsing(fn ($state, PropertyUnit $record) => $record->realEstateProject?->getTranslation('title', app()->getLocale())),
                Tables\Columns\TextColumn::make('unit_type')->label('نوع')->badge()->formatStateUsing(fn ($state) => [
                    'apartment' => 'آپارتمان', 'commercial' => 'تجاری',
                    'office' => 'اداری', 'parking' => 'پارکینگ', 'storage' => 'انباری',
                ][$state] ?? $state),
                Tables\Columns\TextColumn::make('area')->label('متراژ')->suffix(' مترمربع')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => [
                    'available' => 'قابل ارائه', 'reserved' => 'رزروشده',
                    'sold' => 'واگذارشده', 'unavailable' => 'غیرقابل ارائه',
                ][$state] ?? $state),
                Tables\Columns\IconColumn::make('is_listed')->label('نمایش عمومی')->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_listed')->label('نمایش عمومی'),
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options([
                    'available' => 'قابل ارائه', 'reserved' => 'رزروشده',
                    'sold' => 'واگذارشده', 'unavailable' => 'غیرقابل ارائه',
                ]),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])])
            ->defaultSort('real_estate_project_id')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPropertyUnits::route('/'),
            'create' => Pages\CreatePropertyUnit::route('/create'),
            'edit' => Pages\EditPropertyUnit::route('/{record}/edit'),
        ];
    }
}
