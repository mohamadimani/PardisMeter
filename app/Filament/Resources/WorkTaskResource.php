<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkTaskResource\Pages;
use App\Models\WorkTask;
use App\Support\LocalizedDate;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WorkTaskResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = WorkTask::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'پروژه‌ها و پیگیری';
    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string { return 'وظیفه'; }
    public static function getPluralModelLabel(): string { return 'وظایف'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
                Forms\Components\TextInput::make('title')->label('عنوان وظیفه')->required()->maxLength(255),
                Forms\Components\Select::make('work_project_id')->label('پروژه')->relationship('project', 'title')->searchable()->preload()->native(false),
                Forms\Components\Select::make('client_id')->label('سرمایه‌گذار')->relationship('client', 'name')->searchable()->preload()->native(false),
                Forms\Components\Select::make('status')->label('وضعیت')->options(['todo'=>'انجام‌نشده','doing'=>'در حال انجام','done'=>'انجام‌شده','cancelled'=>'لغوشده'])->default('todo')->native(false),
                Forms\Components\Select::make('priority')->label('اولویت')->options(['low'=>'کم','normal'=>'معمولی','high'=>'زیاد','urgent'=>'فوری'])->default('normal')->native(false),
                Forms\Components\Select::make('assigned_to')->label('مسئول انجام')->relationship('assignee', 'name')->searchable()->preload()->native(false)->default(fn () => auth()->id()),
                // Same Jalali field as reminders: typed in Tehran time, stored as UTC.
                // A plain DateTimePicker showed and saved UTC wall time (3.5h off).
                Forms\Components\ViewField::make('due_at')
                    ->label('موعد انجام')
                    ->view('filament.forms.jalali-date')
                    ->viewData(['withTime' => true])
                    ->helperText('تاریخ شمسی و ساعت ۲۴ ساعته؛ خالی یعنی بدون موعد.')
                    // Converted to/from UTC by the pages (ConvertsTehranDateTimes).
                    ->rule(fn () => function ($attribute, $value, $fail) {
                        if (filled($value) && ! LocalizedDate::fromJalaliDateTime($value)) {
                            $fail('تاریخ یا ساعت معتبر نیست. نمونه‌ی درست: ۱۴۰۵/۰۸/۲۰ ۱۴:۳۰');
                        }
                    }),
                Forms\Components\Textarea::make('description')->label('توضیحات')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
                Tables\Columns\TextColumn::make('title')->label('وظیفه')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('project.title')->label('پروژه')->searchable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => ['todo'=>'انجام‌نشده','doing'=>'در حال انجام','done'=>'انجام‌شده','cancelled'=>'لغوشده'][$state] ?? $state)
                    ->color(fn ($state) => ['todo' => 'gray', 'doing' => 'info', 'done' => 'success', 'cancelled' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('priority')->label('اولویت')->badge()->formatStateUsing(fn ($state) => ['low'=>'کم','normal'=>'معمولی','high'=>'زیاد','urgent'=>'فوری'][$state] ?? $state)
                    ->color(fn ($state) => ['low' => 'gray', 'normal' => 'info', 'high' => 'warning', 'urgent' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('due_at')->label('موعد')->formatStateUsing(fn ($state) => LocalizedDate::toJalaliDateTime($state))->sortable(),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')
                ->label('وضعیت وظیفه')
                ->options(['todo' => 'انجام‌نشده', 'doing' => 'در حال انجام', 'done' => 'انجام‌شده', 'cancelled' => 'لغوشده']),
            Tables\Filters\SelectFilter::make('priority')
                ->label('اولویت')
                ->options(['low' => 'کم', 'normal' => 'معمولی', 'high' => 'زیاد', 'urgent' => 'فوری']),
            Tables\Filters\SelectFilter::make('project')
                ->label('پروژه')
                ->relationship('project', 'title')
                ->searchable(),
        ])->defaultSort('due_at', 'desc')->actions([
            Tables\Actions\Action::make('complete')
                ->label('انجام شد')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (WorkTask $record) => $record->status !== 'done')
                ->action(fn (WorkTask $record) => $record->update(['status' => 'done', 'completed_at' => now()])),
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
            'index' => Pages\ListWorkTasks::route('/'),
            'create' => Pages\CreateWorkTask::route('/create'),
            'edit' => Pages\EditWorkTask::route('/{record}/edit'),
        ];
    }
}
