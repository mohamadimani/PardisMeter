<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleResource\Pages;
use App\Filament\Support\SeoFields;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Support\LocalizedDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ArticleResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Article::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'مقاله';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مقالات';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        /*
                         * collapsible(), not collapsed(): the SEO section below
                         * starts closed because it is optional, but this one
                         * holds the article itself and opening the page with it
                         * shut would hide the point of the page.
                         *
                         * persistCollapsed remembers the choice per user, so
                         * someone who folds it away while reordering the sidebar
                         * fields does not have to fold it again on every article.
                         * It needs an explicit id() to key that memory on.
                         */
                        Forms\Components\Section::make('محتوای مقاله')
                            ->id('article-content')
                            ->collapsible()
                            ->persistCollapsed()
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('slug')
                                    ->label('نامک (اسلاگ)')
                                    ->helperText('اگر خالی بماند به‌صورت خودکار از عنوان ساخته می‌شود.')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('excerpt')
                                    ->label('خلاصه')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('در فهرست مقالات و نتایج جستجو نمایش داده می‌شود.')
                                    ->columnSpanFull(),

                                Forms\Components\RichEditor::make('body')
                                    ->label('متن کامل')
                                    ->required()
                                    ->columnSpanFull()
                                    ->live(onBlur: true)
                                    ->fileAttachmentsDirectory('articles/content'),
                            ]),

                        SeoFields::section(),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('انتشار')
                            ->schema([
                                Forms\Components\Toggle::make('is_published')
                                    ->label('منتشر شده')
                                    ->default(false),

                                Forms\Components\Toggle::make('is_featured')
                                    ->label('مقاله ویژه')
                                    ->default(false),

                                // Jalali calendar + clock, in Tehran time. The
                                // stock DateTimePicker showed a Gregorian
                                // calendar and the raw UTC time, 3:30 off.
                                Forms\Components\ViewField::make('published_at')
                                    ->label('تاریخ و ساعت انتشار')
                                    ->view('filament.forms.jalali-date')
                                    ->viewData(['withTime' => true])
                                    ->helperText('به وقت تهران. برای انتشار زمان‌بندی‌شده، تاریخ آینده بگذارید.')
                                    // The default is a real timestamp, not Jalali
                                    // text: formatStateUsing() also runs on the
                                    // default, and Carbon cannot parse "۱۴۰۵/…"
                                    // (that broke the create page).
                                    ->default(fn () => now())
                                    ->formatStateUsing(fn ($state) => static::publishedAtForForm($state))
                                    ->dehydrateStateUsing(fn ($state) => LocalizedDate::fromJalaliDateTime($state))
                                    ->rule(fn () => function ($attribute, $value, $fail) {
                                        if (filled($value) && ! LocalizedDate::fromJalaliDateTime($value)) {
                                            $fail('تاریخ معتبر نیست. نمونه‌ی درست: ۱۴۰۵/۰۷/۱۹ ۱۴:۳۰');
                                        }
                                    }),

                                Forms\Components\Select::make('user_id')
                                    ->label('نویسنده')
                                    ->options(fn () => \App\Models\User::where('is_admin', true)->pluck('name', 'id'))
                                    ->default(Auth::id())
                                    ->searchable(),
                            ]),

                        Forms\Components\Section::make('دسته‌بندی و برچسب‌ها')
                            ->schema([
                                Forms\Components\Select::make('category_id')
                                    ->label('دسته‌بندی')
                                    ->options(fn () => Category::query()->type('article')->get()
                                        ->mapWithKeys(fn (Category $c) => [$c->id => $c->getTranslation('name', app()->getLocale()) ?: $c->getTranslation('name', config('locales.fallback'))]))
                                    ->searchable()
                                    ->preload(),

                                Forms\Components\Select::make('tags')
                                    ->label('برچسب‌ها')
                                    ->relationship('tags')
                                    ->multiple()
                                    ->preload()
                                    ->getOptionLabelFromRecordUsing(fn (Tag $record) => $record->getTranslation('name', app()->getLocale()) ?: $record->getTranslation('name', config('locales.fallback'))),
                            ]),

                        Forms\Components\Section::make('تصویر شاخص')
                            ->schema([
                                \App\Filament\Support\ImagePreview::make('featured_image'),

                                Forms\Components\FileUpload::make('featured_image')
                                    ->label('تصویر')
                                    ->image()
                                    ->directory('articles')
                                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                                    ->imageEditor()
                                    ->live(),

                                Forms\Components\TextInput::make('featured_image_alt')
                                    ->label('متن جایگزین تصویر (Alt)')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => filled($get('featured_image')))
                                    ->helperText('برای سئو و دسترس‌پذیری ضروری است.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    /**
     * A stored timestamp (or the default now()) → Jalali text for the picker.
     * Text that is already Jalali — a re-render after a validation error —
     * passes through untouched instead of being re-parsed.
     */
    protected static function publishedAtForForm(mixed $state): ?string
    {
        if (blank($state)) {
            return null;
        }

        if ($state instanceof \DateTimeInterface) {
            return LocalizedDate::toJalaliDateTime($state);
        }

        if (is_string($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', $state)) {
            return LocalizedDate::toJalaliDateTime(Carbon::parse($state));
        }

        return (string) $state;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')
                    ->label('تصویر')
                    ->square()
                    ->defaultImageUrl(asset('images/placeholder.svg')),

                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->getStateUsing(fn (Article $record, $livewire) => $record->getTranslation('title', ($livewire->activeLocale ?? app()->getLocale())) ?: $record->getTranslation('title', config('locales.fallback')))
                    ->searchable(query: fn ($query, $search) => $query->where('title->fa', 'like', "%{$search}%")->orWhere('title->en', 'like', "%{$search}%"))
                    ->limit(50)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('category.id')
                    ->label('دسته')
                    ->getStateUsing(fn (Article $record, $livewire) => $record->category?->getTranslation('name', ($livewire->activeLocale ?? app()->getLocale())))
                    ->badge()
                    ->color('gray')
                    // Every article sits in the one category for now, so the
                    // column is hidden by default; it can be switched back on
                    // from the table's column picker.
                    ->toggleable(isToggledHiddenByDefault: true),

                /*
                 * A switch, not an icon: publishing or pulling an article is
                 * something the owner does from the list, and the edit form
                 * made it a page load and a save each time. Saved on click.
                 *
                 * An article switched on without a date gets "now", so it
                 * shows up straight away — Article::scopePublished() needs a
                 * date that is not in the future. A scheduled date is kept.
                 */
                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('انتشار')
                    ->onColor('success')
                    ->tooltip(fn (Article $record): string => $record->is_published
                        ? 'منتشر شده؛ برای خارج کردن از انتشار کلیک کنید'
                        : 'منتشر نشده؛ برای انتشار کلیک کنید')
                    ->afterStateUpdated(function (Article $record, bool $state): void {
                        if ($state && ! $record->published_at) {
                            $record->forceFill(['published_at' => now()])->save();
                        }

                        $title = $record->getTranslation('title', 'fa', false) ?: $record->getTranslation('title', config('locales.fallback'));

                        Notification::make()
                            ->title($state ? 'مقاله منتشر شد' : 'مقاله از انتشار خارج شد')
                            ->body(\Illuminate\Support\Str::limit((string) $title, 60))
                            ->{$state ? 'success' : 'warning'}()
                            ->send();
                    }),

                // Same quick switch as publishing, with a star on the knob.
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('ویژه')
                    ->onColor('warning')
                    ->onIcon('heroicon-s-star')
                    ->offIcon('heroicon-o-star')
                    ->tooltip(fn (Article $record): string => $record->is_featured
                        ? 'مقاله‌ی ویژه؛ برای برداشتن از ویژه‌ها کلیک کنید'
                        : 'برای ویژه کردن کلیک کنید')
                    ->afterStateUpdated(function (Article $record, bool $state): void {
                        $title = $record->getTranslation('title', 'fa', false) ?: $record->getTranslation('title', config('locales.fallback'));

                        Notification::make()
                            ->title($state ? 'مقاله ویژه شد' : 'مقاله از ویژه‌ها برداشته شد')
                            ->body(\Illuminate\Support\Str::limit((string) $title, 60))
                            ->{$state ? 'success' : 'warning'}()
                            ->send();
                    }),

                Tables\Columns\TextColumn::make('views')
                    ->label('بازدید')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('published_at')
                    ->label('تاریخ انتشار')
                    ->formatStateUsing(fn ($state) => $state ? LocalizedDate::toJalaliDateTime(Carbon::parse($state)) : null)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('وضعیت انتشار'),

                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('ویژه'),

                Tables\Filters\SelectFilter::make('category_id')
                    ->label('دسته‌بندی')
                    ->options(fn () => Category::query()->type('article')->get()
                        ->mapWithKeys(fn (Category $c) => [$c->id => $c->getTranslation('name', app()->getLocale())])),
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
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
