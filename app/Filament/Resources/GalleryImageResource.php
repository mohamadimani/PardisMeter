<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GalleryImageResource\Pages;
use App\Models\GalleryImage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GalleryImageResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = GalleryImage::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'تصویر گالری';
    }

    public static function getPluralModelLabel(): string
    {
        return 'گالری تصاویر';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('تصویر')
                    ->schema([
                        \App\Filament\Support\ImagePreview::make('path'),

                        Forms\Components\FileUpload::make('path')
                            ->label('فایل تصویر (۱۹۲۰ × ۸۰۰ پیکسل)')
                            ->helperText('ابعاد پیشنهادی برای تصویر افقی: ۱۹۲۰ × ۸۰۰ پیکسل. برای جلوگیری از برش سوژه در نمایشگرهای مختلف، سوژه اصلی را نزدیک مرکز تصویر قرار دهید.')
                            ->image()
                            ->required()
                            ->disk('public')
                            ->visibility('public')
                            ->directory('gallery')
                            ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                            ->imageEditor()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('collection')
                            ->label('محل نمایش تصویر')
                            ->helperText('تصاویر فعال این مجموعه در اسلایدر کنار آمار صفحه اصلی نمایش داده می‌شوند. اگر اسلایدر و گالری اصلی تصویری نداشته باشند، عکس شاخص پروژه‌های منتشرشده به‌صورت خودکار استفاده می‌شود.')
                            ->options([
                                'slider' => 'اسلایدر صفحه اصلی (کنار آمار)',
                                'gallery' => 'گالری اصلی',
                                'general' => 'عمومی',
                            ])
                            ->default('slider')
                            ->required(),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->helperText('عدد کمتر زودتر نمایش داده می‌شود؛ برای ترتیب خودکار می‌توانید از ۰، ۱، ۲ و ... استفاده کنید.')
                            ->numeric()
                            ->default(0),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('متن‌ها (برای هر زبان جداگانه)')
                    ->description('متن جایگزین (Alt) برای سئو و دسترس‌پذیری ضروری است.')
                    ->schema([
                        Forms\Components\TextInput::make('alt')
                            ->label('متن جایگزین (Alt) *')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('title')
                            ->label('عنوان تصویر')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('caption')
                            ->label('توضیح (Caption)')
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('path')
                    ->label('تصویر')
                    ->disk('public')
                    ->square()
                    ->size(70),

                Tables\Columns\TextColumn::make('alt')
                    ->label('متن جایگزین')
                    ->getStateUsing(fn (GalleryImage $record, $livewire) => $record->getTranslation('alt', ($livewire->activeLocale ?? app()->getLocale())))
                    ->limit(40),

                Tables\Columns\TextColumn::make('collection')
                    ->label('مجموعه')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'gallery' => 'گالری اصلی',
                        'slider' => 'اسلایدر',
                        'general' => 'عمومی',
                        default => $state,
                    }),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),

                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('collection')
                    ->label('مجموعه')
                    ->options([
                        'gallery' => 'گالری اصلی',
                        'slider' => 'اسلایدر',
                        'general' => 'عمومی',
                    ]),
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
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGalleryImages::route('/'),
            'create' => Pages\CreateGalleryImage::route('/create'),
            'edit' => Pages\EditGalleryImage::route('/{record}/edit'),
        ];
    }
}
