<?php

namespace App\Filament\Resources\MenuResource\RelationManagers;

use App\Models\Article;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\Concerns\Translatable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'items';

    // Render immediately (not on scroll) so the items table is always visible.
    protected static bool $isLazy = false;

    protected static ?string $title = 'آیتم‌های منو';

    protected static ?string $recordTitleAttribute = 'label';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('label')
                    ->label('عنوان')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('parent_id')
                    ->label('زیرمجموعهٔ')
                    ->placeholder('آیتم اصلی (بدون والد)')
                    ->options(fn () => $this->getOwnerRecord()->items()->whereNull('parent_id')->get()
                        ->mapWithKeys(fn (MenuItem $i) => [$i->id => $i->getTranslation('label', app()->getLocale())])),

                Forms\Components\Select::make('link_type')
                    ->label('نوع لینک')
                    ->options(MenuItem::LINK_TYPES)
                    ->default('url')
                    ->required()
                    ->live(),

                Forms\Components\Select::make('link_value')
                    ->label('مقصد')
                    ->options(function (Forms\Get $get) {
                        return match ($get('link_type')) {
                            'page' => Page::query()->get()->mapWithKeys(fn (Page $p) => [$p->id => $p->getTranslation('title', app()->getLocale())]),
                            'category' => Category::query()->type('article')->get()->mapWithKeys(fn (Category $c) => [$c->id => $c->getTranslation('name', app()->getLocale())]),
                            'article' => Article::query()->get()->mapWithKeys(fn (Article $a) => [$a->id => $a->getTranslation('title', app()->getLocale())]),
                            default => [],
                        };
                    })
                    ->searchable()
                    ->visible(fn (Forms\Get $get) => in_array($get('link_type'), ['page', 'category', 'article']))
                    ->dehydrated(fn (Forms\Get $get) => in_array($get('link_type'), ['page', 'category', 'article'])),

                Forms\Components\TextInput::make('link_value')
                    ->label(fn (Forms\Get $get) => $get('link_type') === 'route' ? 'نام مسیر (route)' : 'آدرس (URL)')
                    ->placeholder(fn (Forms\Get $get) => $get('link_type') === 'route' ? 'home' : 'https://... یا /path')
                    ->visible(fn (Forms\Get $get) => in_array($get('link_type'), ['route', 'url']))
                    ->dehydrated(fn (Forms\Get $get) => in_array($get('link_type'), ['route', 'url'])),

                Forms\Components\Select::make('target')
                    ->label('نحوه باز شدن')
                    ->options(['_self' => 'همین صفحه', '_blank' => 'صفحه جدید'])
                    ->default('_self'),

                Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),

                Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                Tables\Columns\TextColumn::make('label')
                    ->label('عنوان')
                    ->getStateUsing(fn (MenuItem $record, $livewire) => $record->getTranslation('label', ($livewire->activeLocale ?? app()->getLocale())))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('parent.id')
                    ->label('والد')
                    ->getStateUsing(fn (MenuItem $record, $livewire) => $record->parent?->getTranslation('label', ($livewire->activeLocale ?? app()->getLocale())))
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('link_type')
                    ->label('نوع')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => MenuItem::LINK_TYPES[$state] ?? $state),

                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),

                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->headerActions([
                Tables\Actions\LocaleSwitcher::make(),
                Tables\Actions\CreateAction::make()->label('آیتم جدید'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }
}
