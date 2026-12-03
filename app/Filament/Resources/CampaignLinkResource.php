<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CampaignLinkResource\Pages;
use App\Models\CampaignLink;
use App\Support\Analytics\Sources;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Tracked advertising links (bamboweb.ir/go/…), one per place the site is
 * advertised. Most apps — Divar, Basalam, Instagram, the messengers — send no
 * Referer when someone taps a link, so without these their visitors are
 * counted as "direct". See App\Models\CampaignLink.
 */
class CampaignLinkResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = CampaignLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'آمار و تحلیل';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'لینک تبلیغ';
    }

    public static function getPluralModelLabel(): string
    {
        return 'لینک‌های تبلیغ';
    }

    /** Suggested utm_source keys — ones Sources has a Persian name for. */
    protected static function sourceSuggestions(): array
    {
        return ['divar', 'torob', 'basalam', 'digikala', 'sheypoor', 'instagram', 'telegram', 'whatsapp', 'bale', 'rubika', 'eitaa', 'sms', 'card', 'qr'];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->description('برای هر جایی که سایت را تبلیغ می‌کنید یک لینک بسازید و همان را آنجا بگذارید. هر کس با این لینک بیاید، در آمار و کنار پیام‌ها و سفارش‌هایش معلوم است از کجا آمده — حتی وقتی از داخل اپلیکیشن‌هایی مثل دیوار و اینستاگرام بیاید که خودشان منبع را نمی‌گویند.')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام (فقط برای خودتان)')
                            ->placeholder('مثلاً: آگهی دیوار — طراحی سایت')
                            ->required()
                            ->maxLength(120),

                        Forms\Components\TextInput::make('source')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->label('منبع')
                            ->helperText('یک کلمه‌ی انگلیسی، مثل divar یا basalam. در آمار با نام فارسی نمایش داده می‌شود.')
                            ->datalist(self::sourceSuggestions())
                            ->required()
                            ->maxLength(60)
                            ->regex('/^[A-Za-z0-9_-]+$/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::lower($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->label('آدرس کوتاه')
                            ->prefix(url('go') . '/')
                            ->helperText('فقط حروف انگلیسی، عدد و خط تیره. بعد از استفاده در تبلیغ عوضش نکنید.')
                            ->required()
                            ->maxLength(60)
                            ->regex('/^[A-Za-z0-9_-]+$/')
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('medium')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->label('نوع (اختیاری)')
                            ->placeholder('ad')
                            ->helperText('مثلاً ad (آگهی)، bio، story، post، sms.')
                            ->datalist(['ad', 'bio', 'story', 'post', 'sms', 'card'])
                            ->maxLength(60),

                        Forms\Components\TextInput::make('campaign')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->label('نام کمپین (اختیاری)')
                            ->helperText('برای جدا کردن چند تبلیغ در یک جا، مثلاً winter-1405. اگر خالی بماند، آدرس کوتاه استفاده می‌شود.')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('target_path')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->label('صفحه‌ی مقصد')
                            ->helperText('آدرس صفحه بدون دامنه، مثل /fa یا /fa/pricing.')
                            ->default('/fa')
                            ->required()
                            ->maxLength(255)
                            ->regex('#^/#'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->helperText('لینک غیرفعال به صفحه‌ی اصلی می‌رود و شمرده نمی‌شود.')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (CampaignLink $r) => Sources::label($r->source) . ($r->medium ? ' · ' . $r->medium : '')),

                Tables\Columns\TextColumn::make('slug')
                    ->label('لینک کوتاه')
                    ->formatStateUsing(fn (CampaignLink $r) => $r->shortUrl())
                    ->copyable()
                    ->copyableState(fn (CampaignLink $r) => $r->shortUrl())
                    ->copyMessage('لینک کپی شد')
                    ->icon('heroicon-m-clipboard-document')
                    ->iconPosition('after')
                    ->extraAttributes(['dir' => 'ltr']),

                Tables\Columns\TextColumn::make('clicks')
                    ->label('کلیک')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('visits')
                    ->label('بازدید')
                    ->state(fn (CampaignLink $r) => $r->visitsQuery()->where('is_bot', false)->count())
                    ->numeric()
                    ->tooltip('صفحه‌هایی که با این لینک باز شده‌اند'),

                Tables\Columns\TextColumn::make('leads')
                    ->label('پیام و سفارش')
                    ->state(fn (CampaignLink $r) => $r->leadCount())
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),

                Tables\Columns\ToggleColumn::make('is_active')->label('فعال'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('هنوز لینکی ساخته نشده')
            ->emptyStateDescription('برای دیوار، باسلام، بیو اینستاگرام یا هر جای دیگری که تبلیغ می‌کنید یک لینک بسازید.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaignLinks::route('/'),
            'create' => Pages\CreateCampaignLink::route('/create'),
            'edit' => Pages\EditCampaignLink::route('/{record}/edit'),
        ];
    }
}
