<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SocialLinkResource\Pages;
use App\Models\SocialLink;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SocialLinkResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = SocialLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'شبکه اجتماعی';
    }

    public static function getPluralModelLabel(): string
    {
        return 'شبکه‌های اجتماعی';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('platform')
                    ->label('پلتفرم')
                    ->options(SocialLink::PLATFORMS)
                    ->required()
                    ->searchable(),

                Forms\Components\TextInput::make('label')
                    ->label('عنوان (اختیاری)')
                    ->helperText('اگر خالی بماند از نام پلتفرم استفاده می‌شود.')
                    ->maxLength(255),

                Forms\Components\TextInput::make('url')
                    ->label('آدرس لینک')
                    ->required()
                    ->url()
                    ->placeholder('https://...')
                    ->columnSpanFull(),

                // Optional custom icon. The `icon` column was in the schema from
                // the start as an override but had never been wired to a field,
                // so it stays null and the built-in SVG is used unless something
                // is uploaded here.
                \App\Filament\Support\ImagePreview::make('icon', 'آیکون فعلی'),

                Forms\Components\FileUpload::make('icon')
                    ->label('آیکون اختصاصی (اختیاری)')
                    ->image()
                    ->directory('social')
                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                    ->maxSize(512)
                    ->helperText('اگر خالی بماند، آیکون آماده‌ی همان پلتفرم استفاده می‌شود. برای پلتفرم‌هایی که در فهرست نیستند یا لوگوی اختصاصی دارید مفید است. ترجیحاً SVG یا PNG مربعی.')
                    ->columnSpanFull()
                    ->live(),

                Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),

                Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('icon')
                    ->label('آیکون')
                    ->height(28)
                    ->placeholder('پیش‌فرض'),

                Tables\Columns\TextColumn::make('platform')
                    ->label('پلتفرم')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => SocialLink::PLATFORMS[$state] ?? $state),

                Tables\Columns\TextColumn::make('url')
                    ->label('لینک')
                    ->url(fn (SocialLink $r) => $r->url)
                    ->openUrlInNewTab()
                    ->limit(50)
                    ->color('primary'),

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
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSocialLinks::route('/'),
            'create' => Pages\CreateSocialLink::route('/create'),
            'edit' => Pages\EditSocialLink::route('/{record}/edit'),
        ];
    }
}
