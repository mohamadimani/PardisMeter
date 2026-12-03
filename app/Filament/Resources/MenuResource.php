<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Filament\Resources\MenuResource\RelationManagers\ItemsRelationManager;
use App\Models\Menu;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = Menu::class;

    protected static ?string $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'منو';
    }

    public static function getPluralModelLabel(): string
    {
        return 'منوها';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('نام منو')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('key')
                    ->label('کلید یکتا')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->helperText('مثلاً header یا footer. در قالب سایت با همین کلید فراخوانی می‌شود.')
                    ->maxLength(255),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('نام')->weight('bold'),
                Tables\Columns\TextColumn::make('key')->label('کلید')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('items_count')->label('تعداد آیتم')->counts('items')->badge(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('مدیریت آیتم‌ها'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}
