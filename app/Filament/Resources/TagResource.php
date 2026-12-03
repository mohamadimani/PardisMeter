<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TagResource\Pages;
use App\Models\Tag;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TagResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Tag::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'برچسب';
    }

    public static function getPluralModelLabel(): string
    {
        return 'برچسب‌ها';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('type')->default('article'),

                Forms\Components\TextInput::make('name')
                    ->label('نام برچسب')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true),

                Forms\Components\TextInput::make('slug')
                    ->label('نامک (اسلاگ)')
                    ->helperText('در صورت خالی بودن خودکار ساخته می‌شود.')
                    ->maxLength(255),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->getStateUsing(fn (Tag $record, $livewire) => $record->getTranslation('name', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('articles_count')
                    ->label('تعداد مقالات')
                    ->counts('articles')
                    ->badge(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاریخ ایجاد')
                    ->dateTime('Y/m/d')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTags::route('/'),
            'create' => Pages\CreateTag::route('/create'),
            'edit' => Pages\EditTag::route('/{record}/edit'),
        ];
    }
}
