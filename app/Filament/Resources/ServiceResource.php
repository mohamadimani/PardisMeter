<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 0;

    public static function getModelLabel(): string
    {
        return 'خدمت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'خدمات';
    }

    /** A curated set of heroicons for the icon picker. */
    public const ICONS = [
        'heroicon-o-bolt' => 'صاعقه',
        'heroicon-o-rocket-launch' => 'موشک',
        'heroicon-o-shield-check' => 'سپر',
        'heroicon-o-cog-6-tooth' => 'چرخ‌دنده',
        'heroicon-o-chart-bar' => 'نمودار',
        'heroicon-o-cursor-arrow-rays' => 'اشاره‌گر',
        'heroicon-o-light-bulb' => 'ایده',
        'heroicon-o-cube' => 'مکعب',
        'heroicon-o-globe-alt' => 'کره زمین',
        'heroicon-o-device-phone-mobile' => 'موبایل',
        'heroicon-o-wrench-screwdriver' => 'ابزار',
        'heroicon-o-academic-cap' => 'آموزش',
        'heroicon-o-heart' => 'قلب',
        'heroicon-o-sparkles' => 'درخشش',
        'heroicon-o-user-group' => 'تیم',
    ];

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('اطلاعات خدمت')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('slug')
                                    ->label('نامک')
                                    ->helperText('خودکار ساخته می‌شود.')
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('short_description')
                                    ->label('توضیح کوتاه')
                                    ->rows(2)
                                    ->maxLength(300)
                                    ->helperText('در کارت خدمات نمایش داده می‌شود.')
                                    ->columnSpanFull(),

                                Forms\Components\RichEditor::make('description')
                                    ->label('توضیحات کامل')
                                    ->columnSpanFull()
                                    ->live(onBlur: true)
                                    ->fileAttachmentsDirectory('services/content'),
                            ]),

                        Forms\Components\Section::make('سئو')
                            ->collapsed()
                            ->schema([
                                Forms\Components\TextInput::make('meta_title')->label('عنوان متا')->maxLength(70),
                                Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(180),
                            ])->columns(2),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('نمایش')
                            ->schema([
                                Forms\Components\Select::make('icon')
                                    ->label('آیکون')
                                    ->options(self::ICONS)
                                    ->searchable()
                                    ->native(false)
                                    ->allowHtml(false),

                                Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
                                Forms\Components\Toggle::make('is_featured')->label('نمایش در صفحه اصلی')->default(true),
                                Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                            ]),

                        Forms\Components\Section::make('تصویر')
                            ->schema([
                                \App\Filament\Support\ImagePreview::make('image'),

                                Forms\Components\FileUpload::make('image')
                                    ->label('تصویر')
                                    ->image()
                                    ->directory('services')
                                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                                    ->imageEditor()
                                    ->live(),

                                Forms\Components\TextInput::make('image_alt')
                                    ->label('متن جایگزین (Alt)')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => filled($get('image'))),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('icon')
                    ->label('')
                    ->icon(fn (?string $state) => $state ?: 'heroicon-o-briefcase')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->getStateUsing(fn (Service $record, $livewire) => $record->getTranslation('title', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold'),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
                Tables\Columns\IconColumn::make('is_featured')->label('صفحه اصلی')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('وضعیت'),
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
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
