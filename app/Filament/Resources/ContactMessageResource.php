<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = ContactMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'ارتباط با مخاطبان';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'پیام تماس';
    }

    public static function getPluralModelLabel(): string
    {
        return 'پیام‌های تماس';
    }

    public static function canCreate(): bool
    {
        return false; // messages are created from the public contact form only
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::query()->where('is_read', false)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات فرستنده')
                    ->schema([
                        Forms\Components\TextInput::make('name')->label('نام')->disabled(),
                        Forms\Components\TextInput::make('email')->label('ایمیل')->disabled(),
                        Forms\Components\TextInput::make('phone')->label('تلفن')->disabled(),
                        Forms\Components\TextInput::make('subject')->label('موضوع')->disabled(),
                        Forms\Components\Textarea::make('message')->label('متن پیام')->disabled()->rows(5)->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('مدیریت')
                    ->schema([
                        Forms\Components\Toggle::make('is_read')->label('خوانده شده'),
                        Forms\Components\DateTimePicker::make('replied_at')->label('تاریخ پاسخ'),
                        Forms\Components\Textarea::make('admin_notes')->label('یادداشت داخلی (فقط برای مدیران)')->rows(3)->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('اطلاعات فنی')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('locale')->label('زبان بازدیدکننده')->disabled(),
                        Forms\Components\TextInput::make('ip_address')->label('آدرس IP')->disabled(),
                        Forms\Components\Textarea::make('user_agent')->label('مرورگر')->disabled()->rows(2)->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_read')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-envelope-open')
                    ->falseIcon('heroicon-s-envelope')
                    ->trueColor('gray')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->weight(fn (ContactMessage $r) => $r->is_read ? null : 'bold'),

                Tables\Columns\TextColumn::make('subject')->label('موضوع')->limit(40)->searchable(),

                Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable()->toggleable(),

                Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable()->toggleable(),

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
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_read')->label('وضعیت خواندن'),
            ])
            ->actions([
                Tables\Actions\Action::make('markRead')
                    ->label('خواندم')
                    ->icon('heroicon-o-check')
                    ->visible(fn (ContactMessage $record) => ! $record->is_read)
                    ->action(fn (ContactMessage $record) => $record->markAsRead()),

                Tables\Actions\EditAction::make()->label('مشاهده'),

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
            'index' => Pages\ListContactMessages::route('/'),
            'edit' => Pages\EditContactMessage::route('/{record}/edit'),
        ];
    }
}
