<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingFeatureResource\Pages;
use App\Models\PricingFeature;
use App\Models\PricingFeatureGroup;
use App\Models\PricingTab;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PricingFeatureResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = PricingFeature::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';

    protected static ?string $navigationGroup = 'قیمت‌گذاری';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'امکان / ماژول';
    }

    public static function getPluralModelLabel(): string
    {
        return 'امکانات و ماژول‌ها';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معرفی')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('عنوان')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2)
                            ->helperText('مثلا: درگاه پرداخت بانکی'),

                        Forms\Components\Select::make('pricing_feature_group_id')
                            ->label('دسته')
                            ->relationship('group', 'title')
                            ->getOptionLabelFromRecordUsing(fn (PricingFeatureGroup $record) => $record->displayTitle())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->helperText('لیست امکانات زیر همین عنوان گروه می‌شود.'),

                        Forms\Components\Textarea::make('description')
                            ->label('توضیح کوتاه')
                            ->rows(2)
                            ->columnSpanFull()
                            ->maxLength(500)
                            ->helperText('یک خط خاکستری زیر عنوان. اگر خالی باشد چیزی نمایش داده نمی‌شود.'),
                    ]),

                Forms\Components\Section::make('قیمت')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('price_type')
                            ->label('نوع قیمت')
                            ->options(PricingFeature::PRICE_TYPES)
                            ->default('fixed')
                            ->required()
                            ->live()
                            ->native(false)
                            ->selectablePlaceholder(false),

                        \App\Support\Money::input(Forms\Components\TextInput::make('price'))
                            ->label('قیمت')
                            ->suffix('تومان')
                            ->default(0)
                            ->minValue(0)
                            ->columnSpan(2)
                            ->disabled(fn (Get $get) => $get('price_type') === 'free')
                            ->dehydrated()
                            ->helperText('برای «رایگان» این عدد نادیده گرفته می‌شود.'),
                    ]),

                Forms\Components\Section::make('نمایش و رفتار')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Toggle::make('is_included')
                            ->label('جزو پکیج پایه')
                            ->helperText('تیک‌خورده و قفل نمایش داده می‌شود و به جمع اضافه نمی‌شود — هزینه‌اش داخل قیمت پایه‌ی تب است.')
                            ->live(),

                        Forms\Components\Toggle::make('is_default_checked')
                            ->label('پیش‌فرض تیک‌خورده')
                            ->helperText('از ابتدا انتخاب شده، اما کاربر می‌تواند بردارد.')
                            ->disabled(fn (Get $get) => (bool) $get('is_included')),

                        Forms\Components\Select::make('package_tier')
                            ->label('در پکیج‌های آماده')
                            ->options(PricingFeature::PACKAGE_TIERS)
                            ->placeholder('در هیچ پکیجی نیست')
                            ->helperText('صفحه‌ی قیمت سه پکیج «شروع، استاندارد، حرفه‌ای» نشان می‌دهد و قیمت هر کدام را از همین ماژول‌ها حساب می‌کند. تا وقتی هیچ ماژولی پکیج نداشته باشد، پکیج‌ها نمایش داده نمی‌شوند.')
                            ->disabled(fn (Get $get) => (bool) $get('is_included')),

                        Forms\Components\Toggle::make('is_global')
                            ->label('در همه‌ی تب‌ها')
                            ->helperText('اگر روشن باشد زیر هر تبی می‌آید و لازم نیست تک‌تک به تب‌ها وصلش کنی.')
                            ->live(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),

                        Forms\Components\Select::make('icon')
                            ->label('آیکون (اختیاری)')
                            ->options(collect(config('pricing-icons'))->map(fn ($i) => $i['label'])->all())
                            ->searchable()
                            ->native(false),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->numeric()
                            ->default(0),

                        Forms\Components\CheckboxList::make('tabs')
                            ->label('در کدام تب‌ها نمایش داده شود')
                            ->relationship(titleAttribute: 'title')
                            ->getOptionLabelFromRecordUsing(fn (PricingTab $record) => $record->displayTitle())
                            ->columns(3)
                            ->bulkToggleable()
                            ->columnSpanFull()
                            // Hidden rather than disabled: a global feature ignores the
                            // pivot entirely, so showing stale ticks would be a lie.
                            ->hidden(fn (Get $get) => (bool) $get('is_global')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->groups([
                Tables\Grouping\Group::make('group.title')
                    ->label('دسته')
                    ->getTitleFromRecordUsing(fn (PricingFeature $record) => $record->group?->displayTitle() ?? 'بدون دسته'),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->weight('bold')
                    ->searchable()
                    ->formatStateUsing(fn (PricingFeature $record) => $record->displayTitle())
                    ->description(fn (PricingFeature $record) => $record->getTranslation('description', app()->getLocale(), false)),

                Tables\Columns\TextColumn::make('group.title')
                    ->label('دسته')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->formatStateUsing(fn (PricingFeature $record) => $record->group?->displayTitle() ?? '—'),

                Tables\Columns\TextColumn::make('price')
                    ->label('قیمت')
                    ->numeric(locale: 'fa')
                    ->suffix(' تومان')
                    ->description(fn (PricingFeature $record) => PricingFeature::PRICE_TYPES[$record->price_type] ?? ''),

                /*
                 * ToggleColumn, not IconColumn: this is the one flag an admin
                 * flips repeatedly while tuning which modules a visitor lands on
                 * pre-selected, and doing that through the edit form is four
                 * clicks and a page load per row. Saved the moment it is clicked.
                 *
                 * Disabled on base-package rows: those are locked on and already
                 * ticked in the calculator, so a toggle there would set a flag
                 * that changes nothing — see PricingController::serialiseTab(),
                 * where `checked` is is_included || is_default_checked.
                 */
                Tables\Columns\ToggleColumn::make('is_default_checked')
                    ->label('پیش‌فرض تیک‌خورده')
                    ->disabled(fn (PricingFeature $record): bool => $record->is_included)
                    ->tooltip(fn (PricingFeature $record): ?string => $record->is_included
                        ? 'جزو پکیج پایه است و همیشه تیک دارد'
                        : 'روشن که باشد، در صفحه‌ی قیمت از ابتدا تیک‌خورده است'),

                Tables\Columns\IconColumn::make('is_included')->label('پکیج پایه')->boolean(),

                Tables\Columns\SelectColumn::make('package_tier')
                    ->label('پکیج آماده')
                    ->options([1 => 'از شروع', 2 => 'از استاندارد', 3 => 'فقط حرفه‌ای'])
                    ->placeholder('—')
                    ->disabled(fn (PricingFeature $record): bool => $record->is_included),

                /*
                 * Names, not a count.
                 *
                 * This used to be tabs_count, which read 0 for every global
                 * module — precisely the ones that appear under all five tabs.
                 * They skip the pivot table entirely, so counting its rows said
                 * the opposite of the truth. The question an admin is asking
                 * here is "where does this show up", and the answer is a list.
                 *
                 * The is_global column is gone with it: "همه تب‌ها" below says
                 * the same thing in the same row.
                 */
                Tables\Columns\TextColumn::make('tabs_list')
                    ->label('نمایش در')
                    ->badge()
                    ->state(fn (PricingFeature $record): array => $record->is_global
                        ? ['همه تب‌ها']
                        : ($record->tabs->map(fn (PricingTab $t) => $t->displayTitle())->all() ?: ['— هیچ تبی —']))
                    ->color(fn ($state): string => match (true) {
                        $state === 'همه تب‌ها' => 'success',
                        $state === '— هیچ تبی —' => 'danger',
                        default => 'gray',
                    })
                    ->limitList(2)
                    ->expandableLimitedList(),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pricing_feature_group_id')
                    ->label('دسته')
                    ->relationship('group', 'title')
                    ->getOptionLabelFromRecordUsing(fn (PricingFeatureGroup $record) => $record->displayTitle()),

                Tables\Filters\SelectFilter::make('tabs')
                    ->label('تب')
                    ->relationship('tabs', 'title')
                    ->getOptionLabelFromRecordUsing(fn (PricingTab $record) => $record->displayTitle()),

                Tables\Filters\TernaryFilter::make('is_default_checked')->label('پیش‌فرض تیک‌خورده'),
                Tables\Filters\TernaryFilter::make('is_global')->label('در همه‌ی تب‌ها'),
                Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            ])
            // Collapsed into one menu: three inline buttons per row cost more
            // width than the module titles they sit beside.
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),

                    Tables\Actions\ReplicateAction::make()
                        ->label('کپی')
                        ->icon('heroicon-m-document-duplicate')
                        ->excludeAttributes(['created_at', 'updated_at']),

                    Tables\Actions\DeleteAction::make(),
                ])
                    ->tooltip('عملیات')
                    ->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز امکانی ثبت نشده است');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingFeatures::route('/'),
            'create' => Pages\CreatePricingFeature::route('/create'),
            'edit' => Pages\EditPricingFeature::route('/{record}/edit'),
        ];
    }
}
