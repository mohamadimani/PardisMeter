<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use App\Filament\Resources\ClientResource;
use App\Models\ClientFollowup;
use App\Support\LocalizedDate;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** «تاریخچه‌ی پیگیری‌ها» on the client edit page. */
class FollowupsRelationManager extends RelationManager
{
    protected static string $relationship = 'followups';
    protected static ?string $title = 'تاریخچه‌ی پیگیری‌ها';
    protected static ?string $modelLabel = 'پیگیری';
    protected static ?string $pluralModelLabel = 'پیگیری‌ها';

    public function form(Form $form): Form
    {
        return $form->schema(ClientResource::followupFormSchema())->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('contacted_at')->label('تاریخ')->formatStateUsing(fn ($state) => LocalizedDate::toJalaliDateTime($state))->sortable(),
            Tables\Columns\TextColumn::make('channel')->label('نوع')->badge()->formatStateUsing(fn ($state) => ClientFollowup::CHANNELS[$state] ?? $state),
            Tables\Columns\TextColumn::make('note')->label('خلاصه')->wrap()->limit(120)->placeholder('—'),
            Tables\Columns\TextColumn::make('next_followup_at')->label('پیگیری بعدی')->formatStateUsing(fn ($state) => LocalizedDate::toJalali($state))->placeholder('—'),
            Tables\Columns\TextColumn::make('waiting_on')->label('منتظر')->formatStateUsing(fn ($state) => ClientFollowup::WAITING_ON[$state] ?? $state)->placeholder('—'),
        ])->defaultSort('contacted_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('ثبت پیگیری جدید')
                    ->mutateFormDataUsing(fn (array $data) => $data + ['contacted_at' => now(), 'created_by' => auth()->id()]),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
