<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkReminderResource\Pages;
use App\Models\WorkReminder;
use App\Support\LocalizedDate;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WorkReminderResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = WorkReminder::class;
    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';
    protected static ?string $navigationGroup = 'پروژه‌ها و پیگیری';
    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string { return 'یادآوری'; }
    public static function getPluralModelLabel(): string { return 'یادآوری‌ها'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
                Forms\Components\TextInput::make('title')->label('عنوان یادآوری')->required()->maxLength(255),
                Forms\Components\Select::make('client_id')->label('سرمایه‌گذار')->relationship('client', 'name')->searchable()->preload()->native(false),
                Forms\Components\Select::make('work_project_id')->label('پروژه')->relationship('project', 'title')->searchable()->preload()->native(false),
                Forms\Components\Select::make('work_task_id')->label('وظیفه مرتبط')->relationship('task', 'title')->searchable()->preload()->native(false),
                Forms\Components\ViewField::make('remind_at')
                    ->label('زمان یادآوری')
                    ->view('filament.forms.jalali-date')
                    ->viewData(['withTime' => true])
                    ->required()
                    ->helperText('تاریخ را شمسی و ساعت را به‌صورت ۲۴ ساعته وارد کن.')
                    // The field holds Tehran Jalali text only; the create/edit
                    // pages convert to and from UTC (ConvertsTehranDateTimes).
                    ->default(fn () => LocalizedDate::toJalaliDateTime(now()))
                    ->rule(fn () => function ($attribute, $value, $fail) {
                        if (filled($value) && ! LocalizedDate::fromJalaliDateTime($value)) {
                            $fail('تاریخ یا ساعت معتبر نیست. نمونه‌ی درست: ۱۴۰۵/۰۷/۱۹ ۱۴:۳۰');
                        }
                    }),
                Forms\Components\Textarea::make('description')->label('توضیحات')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    /**
     * Database datetime columns contain UTC wall-time values. Eloquent may
     * hydrate those values using the application timezone, so reinterpret the
     * formatted database value as UTC instead of converting the hydrated instant.
     */
    protected static function storedReminderInstant(mixed $state): ?Carbon
    {
        if (blank($state)) {
            return null;
        }

        if ($state instanceof \DateTimeInterface) {
            return Carbon::parse($state->format('Y-m-d H:i:s'), 'UTC')->utc();
        }

        if (is_string($state) && preg_match('/^\\d{4}-\\d{2}-\\d{2}/', $state)) {
            return Carbon::parse($state, 'UTC')->utc();
        }

        return null;
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
                Tables\Columns\TextColumn::make('title')->label('یادآوری')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('client.name')->label('سرمایه‌گذار')->searchable(),
                Tables\Columns\TextColumn::make('remind_at')->label('زمان')->formatStateUsing(fn ($state) => ($instant = static::storedReminderInstant($state)) ? LocalizedDate::toJalaliDateTime($instant) : null)->sortable(),
                // getStateUsing, not formatStateUsing: Filament skips the formatter
                // for a null state, so pending reminders showed an empty cell.
                Tables\Columns\TextColumn::make('status')->label('وضعیت')
                    // "Notified" is separate from "done": the bell fired, but the
                    // owner has not marked it done yet.
                    ->getStateUsing(fn (WorkReminder $record) => $record->completed_at ? 'انجام‌شده' : ($record->notified_at ? 'اعلان شد' : 'در انتظار'))
                    ->color(fn (string $state) => match ($state) { 'انجام‌شده' => 'success', 'اعلان شد' => 'info', default => 'warning' })
                    ->badge(),
        ])->filters([
            Tables\Filters\TernaryFilter::make('completed_at')
                ->label('وضعیت یادآوری')
                ->nullable()
                ->trueLabel('انجام‌شده')
                ->falseLabel('در انتظار'),
            Tables\Filters\SelectFilter::make('client')
                ->label('سرمایه‌گذار')
                ->relationship('client', 'name')
                ->searchable(),
        ])->defaultSort('remind_at', 'desc')->actions([
            Tables\Actions\Action::make('complete')
                ->label('انجام شد')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (WorkReminder $record) => blank($record->completed_at))
                ->action(fn (WorkReminder $record) => $record->update(['completed_at' => now()])),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkReminders::route('/'),
            'create' => Pages\CreateWorkReminder::route('/create'),
            'edit' => Pages\EditWorkReminder::route('/{record}/edit'),
        ];
    }
}
