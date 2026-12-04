<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Models\Project;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProjectResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'نمونه‌کار';
    }

    public static function getPluralModelLabel(): string
    {
        return 'نمونه‌کارها';
    }

    /** Portfolio categories — labels mirror the `projects.categories` lang keys. */
    public const CATEGORIES = [
        'shop' => 'فروشگاهی',
        'corporate' => 'شرکتی',
        'personal' => 'شخصی',
        'service' => 'خدماتی',
        'crm' => 'سامانه CRM',
        'cms' => 'سامانه CMS',
        'other' => 'سایر',
    ];

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('اطلاعات پروژه')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان پروژه')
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
                                    ->helperText('در کارت نمونه‌کار نمایش داده می‌شود.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('outcome')
                                    ->label('نتیجه برای مشتری')
                                    ->maxLength(120)
                                    ->placeholder('مثلاً: سفارش‌ها از دایرکت به سایت آمد')
                                    ->helperText('یک خط کوتاه که روی کارت نمونه‌کار با تیک سبز می‌آید: این پروژه چه چیزی را برای صاحبش بهتر کرد؟ (به‌جای لیست فناوری‌ها)')
                                    ->columnSpanFull(),

                                Forms\Components\RichEditor::make('description')
                                    ->label('توضیحات کامل')
                                    ->helperText('شرح پروژه: چالش، راهکار و نتیجه.')
                                    ->columnSpanFull()
                                    ->live(onBlur: true)
                                    ->fileAttachmentsDirectory('projects/content'),
                            ]),

                        Forms\Components\Section::make('جزئیات')
                            ->schema([
                                Forms\Components\TextInput::make('client')
                                    ->label('کارفرما / برند')
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('role')
                                    ->label('نقش من')
                                    ->placeholder('مثلاً: طراحی و توسعه‌ی کامل')
                                    ->maxLength(255),
                            ])->columns(2),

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
                                Forms\Components\Select::make('category')
                                    ->label('دسته‌بندی')
                                    ->options(self::CATEGORIES)
                                    ->native(false)
                                    ->searchable(),

                                Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
                                Forms\Components\Toggle::make('is_featured')->label('نمایش در صفحه اصلی')->default(true),
                                Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                            ]),

                        Forms\Components\Section::make('فنی و لینک‌ها')
                            ->schema([
                                Forms\Components\TagsInput::make('tech')
                                    ->label('تکنولوژی‌ها')
                                    ->placeholder('Laravel، Tailwind، …')
                                    ->helperText('بعد از هر مورد Enter بزنید. برای همه‌ی زبان‌ها مشترک است.'),

                                Forms\Components\TextInput::make('project_url')
                                    ->label('آدرس سایت / دمو')
                                    ->url()
                                    ->prefixIcon('heroicon-o-globe-alt')
                                    ->placeholder('https://example.com'),

                                Forms\Components\TextInput::make('repo_url')
                                    ->label('آدرس مخزن کد')
                                    ->url()
                                    ->prefixIcon('heroicon-o-code-bracket')
                                    ->placeholder('https://github.com/…'),

                                // Jalali text input rather than a DatePicker: the
                                // picker only renders a Gregorian calendar, and a
                                // Jalali package would mean shipping a new vendor/
                                // by hand since the host cannot run composer.
                                Forms\Components\ViewField::make('completed_at')
                                    ->label('تاریخ تکمیل (شمسی)')
                                    ->view('filament.forms.jalali-date')
                                    ->helperText('از تقویم انتخاب کن یا به شکل ۱۴۰۴/۰۶/۲۰ بنویس.')
                                    ->formatStateUsing(fn ($state) => $state ? \App\Support\LocalizedDate::toJalali(\Illuminate\Support\Carbon::parse($state)) : null)
                                    ->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))
                                    ->rule(fn () => function ($attribute, $value, $fail) {
                                        if (filled($value) && ! \App\Support\LocalizedDate::fromJalali($value)) {
                                            $fail('تاریخ معتبر نیست. نمونه‌ی درست: ۱۴۰۴/۰۶/۲۰');
                                        }
                                    }),
                            ]),

                        Forms\Components\Section::make('تصاویر')
                            ->schema([
                                \App\Filament\Support\ImagePreview::make('image', 'تصویر کاور فعلی'),

                                Forms\Components\FileUpload::make('image')
                                    ->label('تصویر کاور')
                                    ->image()
                                    ->directory('projects')
                                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                                    ->imageEditor()
                                    ->live(),

                                Forms\Components\TextInput::make('image_alt')
                                    ->label('متن جایگزین (Alt)')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => filled($get('image'))),

                                Forms\Components\FileUpload::make('gallery')
                                    ->label('تصاویر بیشتر')
                                    ->image()
                                    ->multiple()
                                    ->reorderable()
                                    ->directory('projects')
                                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                                    ->helperText('اسکرین‌شات‌های بیشتر از پروژه (اختیاری).'),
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
                Tables\Columns\ImageColumn::make('image')
                    ->label('کاور')
                    ->disk('public')
                    ->height(44),

                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->getStateUsing(fn (Project $record, $livewire) => $record->getTranslation('title', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('category')
                    ->label('دسته')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => self::CATEGORIES[$state] ?? $state),

                Tables\Columns\TextColumn::make('completed_at')
                    ->label('تاریخ تکمیل')
                    ->formatStateUsing(fn ($state) => $state ? \App\Support\LocalizedDate::toJalali(\Illuminate\Support\Carbon::parse($state)) : null)
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
                // A switch rather than an icon: choosing what the home page shows
                // is done project by project, and opening each form was the slow
                // way round. The home page only shows three, so going past that
                // says which ones actually make it.
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('صفحه اصلی')
                    ->onColor('success')
                    ->onIcon('heroicon-s-home')
                    ->offIcon('heroicon-o-home')
                    ->tooltip(fn (Project $record): string => $record->is_featured
                        ? 'در صفحه‌ی اصلی؛ برای برداشتن کلیک کنید'
                        : 'برای نمایش در صفحه‌ی اصلی کلیک کنید')
                    ->afterStateUpdated(function (Project $record, bool $state): void {
                        $title = $record->getTranslation('title', 'fa', false) ?: $record->getTranslation('title', config('locales.fallback'));

                        $notification = Notification::make()
                            ->title($state ? 'به صفحه‌ی اصلی اضافه شد' : 'از صفحه‌ی اصلی برداشته شد')
                            ->body(Str::limit((string) $title, 60));

                        // Same query as HomeController, so the names match what visitors see.
                        $shown = Project::query()->active()->translatedIn('fa')->featured()
                            ->orderBy('sort_order')->latest('completed_at')->take(3)->get();
                        $featuredCount = Project::query()->active()->featured()->count();

                        if ($state && $featuredCount > 3) {
                            $notification
                                ->warning()
                                ->body(Str::limit((string) $title, 60)
                                    . " — صفحه‌ی اصلی فقط ۳ نمونه‌کار نشان می‌دهد و الان {$featuredCount} تا روشن است. نمایش داده‌شده‌ها (به ترتیب ستون «ترتیب»): "
                                    . $shown->map(fn (Project $p) => '«' . Str::limit((string) $p->getTranslation('title', 'fa', false), 30) . '»')->implode('، '));
                        } else {
                            $notification->{$state ? 'success' : 'info'}();
                        }

                        $notification->send();
                    }),
                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->label('دسته‌بندی')->options(self::CATEGORIES),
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
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}
