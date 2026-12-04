<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingRequestResource\Pages;
use App\Models\PricingFeature;
use App\Models\PricingRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class PricingRequestResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = PricingRequest::class;

    /**
     * Sentinel for the "type it yourself" entry in the add-feature select.
     * A string, so it can never collide with a PricingFeature id.
     */
    protected const CUSTOM_ROW = '__custom__';

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    // Sits with the other inboxes rather than with the pricing catalogue: this
    // is mail to answer, not a thing to configure.
    protected static ?string $navigationGroup = 'ارتباطات';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'درخواست از صفحه قیمت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'درخواست‌های صفحه قیمت';
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::query()->where('is_read', false)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        // These only ever arrive from the public pricing page.
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('درخواست‌کننده')
                    ->compact()
                    ->schema([
                        // Plain text, not disabled inputs — see the view.
                        Forms\Components\View::make('filament.forms.pricing-requester'),
                    ]),

                Forms\Components\Section::make('امکانات خواسته‌شده')
                    ->description('این‌ها انتخاب‌های خود کاربر است. مبلغ هر ردیف را می‌توانید برای همین درخواست تغییر دهید — روی قیمت‌های اصلی در کاتالوگ اثری ندارد.')
                    ->headerActions([
                        Forms\Components\Actions\Action::make('print')
                            ->label('پرینت')
                            ->icon('heroicon-o-printer')
                            ->color('gray')
                            ->url(fn (?PricingRequest $record) => $record ? route('admin.pricing-requests.print', $record) : '#')
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        /*
                         * A Repeater styled down into table rows by .basket-table
                         * in public/css/admin-theme.css — Filament v3 has no
                         * table layout for repeaters, and the stock one draws
                         * every row as its own rounded, ringed card.
                         *
                         * The title is a Placeholder, not an input: only the
                         * figure is meant to be adjustable. The Hidden beside it
                         * is what actually keeps the text in the saved array.
                         */
                        Forms\Components\Group::make()
                            ->extraAttributes(['class' => 'basket-table'])
                            ->schema([
                                \App\Support\Money::input(Forms\Components\TextInput::make('base_price'))
                                    ->label('پکیج پایه')
                                    ->minValue(0)
                                    ->suffix('تومان')
                                    ->live(onBlur: true),

                                Forms\Components\Repeater::make('selected_features')
                                    ->hiddenLabel()
                                    ->columns(5)
                                    // Rows are added through the select below, not
                                    // by typing into a blank one.
                                    ->addable(false)
                                    ->reorderable(false)
                                    ->itemLabel(null)
                                    ->live(onBlur: true)
                                    ->deleteAction(fn (Forms\Components\Actions\Action $action) => $action->label('حذف این ردیف'))
                                    ->schema([
                                        /*
                                         * One field for every row, read-only on the
                                         * ones that came from the visitor's own
                                         * selection — those carry an id, and their
                                         * title is a snapshot that retyping could
                                         * only put out of step with the catalogue.
                                         *
                                         * A row the admin adds has no id, so its
                                         * title is typeable: that is how a module
                                         * requested in free text, or a discount
                                         * line, gets onto the estimate.
                                         *
                                         * .basket-table strips the input chrome, so
                                         * a read-only row still reads as plain text.
                                         */
                                        /*
                                         * Catalogue rows carry an id and are locked:
                                         * their title is a snapshot, and retyping one
                                         * would only put it out of step with the
                                         * module it refers to. A hand-typed row has no
                                         * id, so its wording stays correctable.
                                         *
                                         * .basket-table strips the input chrome, so a
                                         * locked row still reads as plain text.
                                         */
                                        Forms\Components\TextInput::make('title')
                                            ->hiddenLabel()
                                            ->columnSpan(3)
                                            ->required()
                                            ->readOnly(fn (Forms\Get $get): bool => filled($get('id'))),

                                        // Part of the base package: no figure to
                                        // edit, so the cell says what it is instead
                                        // of showing a zero the admin might retype.
                                        Forms\Components\Placeholder::make('included_badge')
                                            ->hiddenLabel()
                                            ->columnSpan(2)
                                            ->visible(fn (Forms\Get $get): bool => (bool) $get('included'))
                                            ->content(new HtmlString(
                                                '<span class="text-xs font-medium text-success-600 dark:text-success-400">شامل پکیج پایه</span>'
                                            )),

                                        \App\Support\Money::input(Forms\Components\TextInput::make('price'))
                                            ->hiddenLabel()
                                            ->minValue(0)
                                            ->default(0)
                                            ->suffix('تومان')
                                            ->columnSpan(2)
                                            ->visible(fn (Forms\Get $get): bool => ! $get('included')),

                                        // Keep the snapshot intact through a save.
                                        Forms\Components\Hidden::make('price_type'),
                                        Forms\Components\Hidden::make('included'),
                                        Forms\Components\Hidden::make('id'),
                                    ]),

                                /*
                                 * Adding a row is picking from the catalogue, not
                                 * typing free text: that keeps the title, the price
                                 * and the id consistent with the module it refers
                                 * to, so the row behaves like one the visitor had
                                 * ticked themselves.
                                 */
                                Forms\Components\Actions::make([
                                    Forms\Components\Actions\Action::make('addFeature')
                                        ->label('افزودن امکان به فاکتور')
                                        ->icon('heroicon-m-plus')
                                        ->color('gray')
                                        ->modalHeading('افزودن امکان')
                                        ->modalSubmitActionLabel('افزودن')
                                        ->modalWidth('md')
                                        ->form([
                                            Forms\Components\Select::make('feature_id')
                                                ->label('امکان')
                                                ->required()
                                                ->searchable()
                                                ->live()
                                                ->native(false)
                                                ->placeholder('یک امکان را انتخاب کنید')
                                                ->options(function (?PricingRequest $record, $livewire): array {
                                                    // Pinned to the top so the escape
                                                    // hatch is visible before scrolling
                                                    // through thirty modules.
                                                    $options = [self::CUSTOM_ROW => '✎  مورد دلخواه (تایپ دستی)'];

                                                    if (! $record?->tab) {
                                                        return $options;
                                                    }

                                                    /*
                                                     * Read from the page's live form state, not
                                                     * from $get.
                                                     *
                                                     * Inside an Action's ->form(), $get is scoped
                                                     * to the modal's own schema, where
                                                     * selected_features does not exist — so it
                                                     * always came back empty and nothing was ever
                                                     * filtered out. $livewire->data is the parent
                                                     * form, which also means a row added moments
                                                     * ago and not yet saved is excluded too.
                                                     */
                                                    $taken = collect(data_get($livewire, 'data.selected_features') ?? [])
                                                        ->pluck('id')
                                                        ->filter()
                                                        ->all();

                                                    return $options + $record->tab->allFeatures()
                                                        ->reject(fn (PricingFeature $f) => in_array($f->id, $taken))
                                                        // Base-package and free modules are
                                                        // left out: they add nothing to the
                                                        // invoice, and the included ones are
                                                        // already on it by definition.
                                                        ->reject(fn (PricingFeature $f) => $f->is_included || $f->price_type === 'free')
                                                        ->mapWithKeys(fn (PricingFeature $f) => [
                                                            $f->id => $f->displayTitle()
                                                                . ' — ' . number_format($f->effectivePrice()) . ' تومان',
                                                        ])
                                                        ->all();
                                                })
                                                ->helperText('فقط امکانات هزینه‌دارِ همین نوع سایت که هنوز در فاکتور نیستند. برای چیزی خارج از فهرست، گزینه‌ی اول.'),

                                            Forms\Components\TextInput::make('custom_title')
                                                ->label('عنوان')
                                                ->maxLength(255)
                                                ->placeholder('مثلا: اتصال به سامانه‌ی انبار')
                                                ->visible(fn (Forms\Get $get): bool => $get('feature_id') === self::CUSTOM_ROW)
                                                ->required(fn (Forms\Get $get): bool => $get('feature_id') === self::CUSTOM_ROW),

                                            \App\Support\Money::input(Forms\Components\TextInput::make('custom_price'))
                                                ->label('مبلغ')
                                                ->minValue(0)
                                                ->default(0)
                                                ->suffix('تومان')
                                                ->visible(fn (Forms\Get $get): bool => $get('feature_id') === self::CUSTOM_ROW),
                                        ])
                                        ->action(function (array $data, Forms\Get $get, Forms\Set $set): void {
                                            $rows = $get('selected_features') ?? [];

                                            if ($data['feature_id'] === self::CUSTOM_ROW) {
                                                // No id: the row is not a catalogue
                                                // module, and a null id is what keeps
                                                // its title editable in the table.
                                                $rows[] = [
                                                    'id' => null,
                                                    'title' => $data['custom_title'],
                                                    'price' => \App\Support\Money::toInt($data['custom_price'] ?? 0),
                                                    'price_type' => 'fixed',
                                                    'included' => false,
                                                ];
                                            } elseif ($feature = PricingFeature::find($data['feature_id'])) {
                                                $rows[] = [
                                                    'id' => $feature->id,
                                                    'title' => $feature->displayTitle(),
                                                    'price' => $feature->effectivePrice(),
                                                    'price_type' => $feature->price_type,
                                                    'included' => $feature->is_included,
                                                ];
                                            }

                                            $set('selected_features', $rows);
                                        }),
                                ])->fullWidth(),

                                Forms\Components\Placeholder::make('running_total')
                                    ->label('جمع کل')
                                    ->content(function (Forms\Get $get): HtmlString {
                                        $total = \App\Support\Money::toInt($get('base_price'))
                                            + collect($get('selected_features') ?? [])
                                                ->sum(fn ($row) => \App\Support\Money::toInt($row['price'] ?? 0));

                                        return new HtmlString(
                                            '<span class="text-lg font-bold text-primary-600 dark:text-primary-400">'
                                            . number_format($total)
                                            . '</span> <span class="text-xs text-gray-500">تومان</span>'
                                        );
                                    }),
                            ]),
                    ]),

                Forms\Components\Section::make('پیگیری')
                    ->compact()
                    ->columns(4)
                    ->schema([
                        Forms\Components\ToggleButtons::make('status')
                            ->label('وضعیت')
                            ->options(PricingRequest::STATUSES)
                            ->colors([
                                'new' => 'warning',
                                'contacted' => 'info',
                                'quoted' => 'success',
                                'closed' => 'gray',
                            ])
                            ->icons([
                                'new' => 'heroicon-m-sparkles',
                                'contacted' => 'heroicon-m-phone',
                                'quoted' => 'heroicon-m-document-text',
                                'closed' => 'heroicon-m-check-circle',
                            ])
                            ->default('new')
                            ->inline()
                            ->columnSpan(3),

                        Forms\Components\Toggle::make('is_read')
                            ->label('خوانده شده')
                            ->inline(false),

                        Forms\Components\Textarea::make('admin_notes')
                            ->label('یادداشت داخلی')
                            ->rows(2)
                            ->autosize()
                            ->columnSpanFull()
                            ->placeholder('فقط برای خودتان؛ کاربر این را نمی‌بیند.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\IconColumn::make('is_read')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-o-envelope-open')
                    ->falseIcon('heroicon-s-envelope')
                    ->trueColor('gray')
                    ->falseColor('warning'),

                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->weight(fn (PricingRequest $record) => $record->is_read ? null : 'bold')
                    ->description(fn (PricingRequest $record) => $record->phone),

                Tables\Columns\TextColumn::make('tab_title')
                    ->label('نوع سایت')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                /*
                 * state(), not make('selected_features'): the column value is an
                 * array, and Filament treats an array state as a list — it drew
                 * one badge per module, each counting that module's own keys, so
                 * every row read "5 مورد" repeated N times.
                 */
                Tables\Columns\TextColumn::make('features_summary')
                    ->label('امکانات')
                    ->badge()
                    ->color('gray')
                    ->state(function (PricingRequest $record): string {
                        $rows = collect($record->selected_features ?? []);
                        $paid = $rows->reject(fn ($r) => ! empty($r['included']))->count();

                        return $paid . ' مورد';
                    })
                    // Base-package rows are in the snapshot too, but counting them
                    // with the paid ones would overstate what was actually ordered.
                    ->description(function (PricingRequest $record): ?string {
                        $base = collect($record->selected_features ?? [])
                            ->filter(fn ($r) => ! empty($r['included']))
                            ->count();

                        return $base ? "+ {$base} مورد پایه" : null;
                    }),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('جمع کل')
                    ->numeric(locale: 'fa')
                    ->suffix(' تومان')
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn ($state) => PricingRequest::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        'quoted' => 'success',
                        default => 'gray',
                    }),

                // Formatted by hand rather than with ->dateTime(): that helper is
                // Gregorian only, and the stored instant is UTC.
                // Where the sender came from that day (App\Support\Analytics\Attribution).
                Tables\Columns\TextColumn::make('source')
                    ->label('منبع')
                    ->formatStateUsing(fn ($state, $record) => $record->sourceLabel())
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاریخ')
                    ->state(fn (PricingRequest $record): ?string => \App\Support\LocalizedDate::toJalaliDateTime($record->created_at))
                    ->description(fn (PricingRequest $record): string => $record->created_at->diffForHumans())
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(PricingRequest::STATUSES),
                Tables\Filters\TernaryFilter::make('is_read')->label('خوانده شده'),
                Tables\Filters\SelectFilter::make('pricing_tab_id')
                    ->label('نوع سایت')
                    ->relationship('tab', 'title')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->displayTitle()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('مشاهده'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز درخواستی ثبت نشده است')
            ->emptyStateDescription('وقتی کسی در صفحه‌ی قیمت فرم را پر کند، اینجا می‌آید.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingRequests::route('/'),
            'edit' => Pages\EditPricingRequest::route('/{record}/edit'),
        ];
    }
}
