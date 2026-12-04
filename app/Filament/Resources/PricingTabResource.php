<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingTabResource\Pages;
use App\Models\PricingFeature;
use App\Models\PricingTab;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PricingTabResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = PricingTab::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'قیمت‌گذاری';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'تب قیمت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تب‌های قیمت';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معرفی تب')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('عنوان تب')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2)
                            ->helperText('همانی که روی دکمه‌ی تب دیده می‌شود. مثلا: سایت شرکتی'),

                        Forms\Components\TextInput::make('slug')
                            ->label('شناسه‌ی فنی')
                            ->required()
                            ->maxLength(60)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->helperText('فقط حروف انگلیسی. در آدرس ?tab=shop استفاده می‌شود.'),

                        Forms\Components\TextInput::make('tagline')
                            ->label('یک خط توضیح')
                            ->maxLength(255)
                            ->columnSpan(2)
                            ->helperText('زیر عنوان، داخل کادر قیمت پایه. مثلا: مناسب کسب‌وکارهایی که می‌خواهند رسمی دیده شوند.'),

                        Forms\Components\Select::make('icon')
                            ->label('آیکون')
                            ->options(collect(config('pricing-icons'))->map(fn ($i) => $i['label'])->all())
                            ->searchable()
                            ->native(false),

                        Forms\Components\Textarea::make('description')
                            ->label('توضیح کامل')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(1000)
                            ->helperText('پاراگرافی که بالای لیست امکانات می‌آید.'),
                    ]),

                Forms\Components\Section::make('قیمت پایه')
                    ->columns(3)
                    ->schema([
                        \App\Support\Money::input(Forms\Components\TextInput::make('base_price'))
                            ->label('قیمت پایه')
                            ->suffix('تومان')
                            ->default(0)
                            ->required()
                            ->minValue(0)
                            ->helperText('هزینه‌ی خود پکیج، بدون هیچ آپشنی.'),

                        Forms\Components\Toggle::make('is_popular')
                            ->label('نشان «محبوب»')
                            ->helperText('یک برچسب کوچک کنار نام تب می‌گذارد.'),

                        Forms\Components\Toggle::make('is_standalone')
                            ->label('صفحه‌ی اختصاصی دارد')
                            ->helperText('برای محصولی مثل «مطب یار» که صفحه‌ی خودش را دارد: در صفحه‌ی لیست قیمت نمی‌آید و ماژول‌های «در همه‌ی تب‌ها» به آن اضافه نمی‌شوند.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),

                        Forms\Components\Textarea::make('base_note')
                            ->label('یادداشت قیمت پایه')
                            ->rows(2)
                            ->columnSpanFull()
                            ->maxLength(500)
                            ->helperText('اختیاری. چه چیزهایی همین حالا داخل قیمت پایه هستند.'),
                    ]),

                Forms\Components\Section::make('امکانات این تب')
                    ->description('فقط امکانات اختصاصی اینجا انتخاب می‌شوند. امکاناتی که «در همه‌ی تب‌ها» علامت خورده‌اند خودبه‌خود نمایش داده می‌شوند و لازم نیست اینجا تیک بخورند.')
                    ->schema([
                        Forms\Components\CheckboxList::make('features')
                            ->label('')
                            ->relationship(
                                titleAttribute: 'title',
                                modifyQueryUsing: fn ($query) => $query->where('is_global', false)->orderBy('sort_order'),
                            )
                            // `title` is a translatable JSON column, so the raw value
                            // would render as [object Object] in the checkbox label.
                            ->getOptionLabelFromRecordUsing(fn (PricingFeature $record) => $record->displayTitle())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2),
                    ]),

                Forms\Components\TextInput::make('sort_order')
                    ->label('ترتیب نمایش')
                    ->numeric()
                    ->default(0),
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
                    ->formatStateUsing(fn (PricingTab $record) => $record->displayTitle())
                    ->description(fn (PricingTab $record) => $record->slug),

                Tables\Columns\TextColumn::make('base_price')
                    ->label('قیمت پایه')
                    ->numeric(locale: 'fa')
                    ->suffix(' تومان'),

                Tables\Columns\TextColumn::make('features_count')
                    ->counts('features')
                    ->label('امکانات اختصاصی')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_popular')->label('محبوب')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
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
            ->emptyStateHeading('هنوز تبی ساخته نشده است')
            ->emptyStateDescription('تا وقتی هیچ تب فعالی نباشد، صفحه‌ی قیمت خالی نمایش داده می‌شود.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingTabs::route('/'),
            'create' => Pages\CreatePricingTab::route('/create'),
            'edit' => Pages\EditPricingTab::route('/{record}/edit'),
        ];
    }
}
