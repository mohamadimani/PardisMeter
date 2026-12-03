<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages;
use App\Filament\Support\SeoFields;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'صفحه';
    }

    public static function getPluralModelLabel(): string
    {
        return 'صفحات';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('محتوای صفحه')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('slug')
                                    ->label('نامک (اسلاگ)')
                                    ->helperText('در صورت خالی بودن خودکار ساخته می‌شود.')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('excerpt')
                                    ->label('خلاصه / زیرعنوان')
                                    ->rows(2)
                                    ->columnSpanFull(),

                                Forms\Components\RichEditor::make('body')
                                    ->label('متن صفحه')
                                    ->columnSpanFull()
                                    ->live(onBlur: true)
                                    ->fileAttachmentsDirectory('pages/content'),
                            ]),

                        SeoFields::section(),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('تنظیمات')
                            ->schema([
                                Forms\Components\Select::make('template')
                                    ->label('قالب صفحه')
                                    ->options([
                                        'default' => 'پیش‌فرض',
                                        'about' => 'درباره ما',
                                        'full' => 'تمام‌عرض',
                                    ])
                                    ->default('default'),

                                Forms\Components\Toggle::make('is_published')
                                    ->label('منتشر شده')
                                    ->default(true),

                                Forms\Components\TextInput::make('sort_order')
                                    ->label('ترتیب')
                                    ->numeric()
                                    ->default(0),
                            ]),

                        Forms\Components\Section::make('تصویر شاخص')
                            ->schema([
                                \App\Filament\Support\ImagePreview::make('featured_image'),

                                Forms\Components\FileUpload::make('featured_image')
                                    ->label('تصویر')
                                    ->image()
                                    ->directory('pages')
                                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                                    ->imageEditor()
                                    ->live(),

                                Forms\Components\TextInput::make('featured_image_alt')
                                    ->label('متن جایگزین (Alt)')
                                    ->maxLength(255)
                                    ->required(fn (Forms\Get $get) => filled($get('featured_image'))),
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
                Tables\Columns\TextColumn::make('title')
                    ->label('عنوان')
                    ->getStateUsing(fn (Page $record, $livewire) => $record->getTranslation('title', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('template')
                    ->label('قالب')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_published')->label('انتشار')->boolean(),

                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('آخرین ویرایش')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')->label('وضعیت انتشار'),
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
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
