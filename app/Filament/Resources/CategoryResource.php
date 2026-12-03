<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'دسته‌بندی';
    }

    public static function getPluralModelLabel(): string
    {
        return 'دسته‌بندی‌ها';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('type')->default('article'),

                Forms\Components\Section::make('اطلاعات دسته‌بندی')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true),

                        Forms\Components\TextInput::make('slug')
                            ->label('نامک (اسلاگ)')
                            ->helperText('در صورت خالی بودن خودکار ساخته می‌شود.')
                            ->maxLength(255),

                        Forms\Components\Select::make('parent_id')
                            ->label('دسته والد')
                            ->placeholder('بدون والد (دسته اصلی)')
                            ->options(fn (?Category $record) => Category::query()
                                ->type('article')
                                ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                ->get()
                                ->mapWithKeys(fn (Category $c) => [$c->id => $c->getTranslation('name', app()->getLocale())]))
                            ->searchable(),

                        Forms\Components\Textarea::make('description')
                            ->label('توضیحات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('تصویر و نمایش')
                    ->schema([
                        \App\Filament\Support\ImagePreview::make('image', 'تصویر فعلی دسته'),

                        Forms\Components\FileUpload::make('image')
                            ->label('تصویر دسته')
                            ->image()
                            ->directory('categories')
                            ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                            ->imageEditor()
                            ->live(),

                        Forms\Components\TextInput::make('image_alt')
                            ->label('متن جایگزین تصویر (Alt)')
                            ->maxLength(255)
                            ->required(fn (Forms\Get $get) => filled($get('image'))),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('ترتیب نمایش')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('سئو')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('meta_title')->label('عنوان متا')->maxLength(70),
                        Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(180),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('تصویر')->square(),

                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->getStateUsing(fn (Category $record, $livewire) => $record->getTranslation('name', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('parent.id')
                    ->label('والد')
                    ->getStateUsing(fn (Category $record, $livewire) => $record->parent?->getTranslation('name', ($livewire->activeLocale ?? app()->getLocale())))
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('articles_count')
                    ->label('تعداد مقالات')
                    ->counts('articles')
                    ->badge(),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),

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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
