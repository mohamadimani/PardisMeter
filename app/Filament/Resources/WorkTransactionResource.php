<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkTransactionResource\Pages;
use App\Models\WorkTransaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WorkTransactionResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = WorkTransaction::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'ثبت‌های مالی داخلی';
    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string { return 'ثبت مالی داخلی'; }
    public static function getPluralModelLabel(): string { return 'ثبت‌های مالی داخلی'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
                Forms\Components\Placeholder::make('investment_ledger_notice')
                    ->label('توجه')
                    ->content('این بخش فقط برای ثبت داخلی دریافت و هزینه است و دفترکل سهم سرمایه‌گذاران، تخصیص مالکیت یا تسویه سرمایه‌گذاری محسوب نمی‌شود.')
                    ->columnSpanFull(),
                Forms\Components\Select::make('type')->label('نوع تراکنش')->options(['income'=>'دریافتی','expense'=>'هزینه'])->default('income')->required()->native(false),
                Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                \App\Support\Money::input(Forms\Components\TextInput::make('amount'))->label('مبلغ')->suffix('تومان')->required()->minValue(1),
                Forms\Components\Select::make('client_id')->label('سرمایه‌گذار')->relationship('client', 'name')->searchable()->preload()->native(false),
                // Picking a project fills in its client: a payment for a project
                // without one was the easiest way to lose track of it.
                Forms\Components\Select::make('work_project_id')->label('بابت پروژه')->relationship('project', 'title')->searchable()->preload()->native(false)
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                        $clientId = $state ? \App\Models\WorkProject::query()->whereKey($state)->value('client_id') : null;
                        if ($clientId && blank($get('client_id'))) {
                            $set('client_id', $clientId);
                        }
                    })
                    ->helperText('دریافتی‌های پرداخت‌شده‌ی هر پروژه خودکار در «دریافت‌شده»ی همان پروژه جمع می‌شوند.'),
                Forms\Components\ViewField::make('transaction_date')->label('تاریخ')->view('filament.forms.jalali-date')->required()->default(fn () => \App\Support\LocalizedDate::toJalali(now(\App\Support\LocalizedDate::displayTimezone())))->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Carbon\Carbon::parse($state)) : $state)->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))->rule(fn () => fn ($attribute, $value, $fail) => filled($value) && ! \App\Support\LocalizedDate::fromJalali($value) ? $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰') : null),
                Forms\Components\Select::make('status')->label('وضعیت پرداخت')->options(['paid'=>'پرداخت‌شده','pending'=>'در انتظار'])->default('paid')->native(false),
                Forms\Components\Textarea::make('notes')->label('یادداشت')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
                Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('type')->label('نوع')->badge()->formatStateUsing(fn ($state) => $state === 'income' ? 'دریافتی' : 'هزینه')
                    ->color(fn ($state) => $state === 'income' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('amount')->label('مبلغ')->numeric()->suffix(' تومان')->sortable(),
                Tables\Columns\TextColumn::make('client.name')->label('سرمایه‌گذار')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('project.title')->label('بابت پروژه')->searchable()->placeholder('بدون پروژه')
                    ->icon('heroicon-o-briefcase')->color('info'),
                Tables\Columns\TextColumn::make('transaction_date')->label('تاریخ')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state))->sortable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => ['paid'=>'پرداخت‌شده','pending'=>'در انتظار'][$state] ?? $state)
                    ->color(fn ($state) => $state === 'paid' ? 'info' : 'warning'),
        ])->filters([
            Tables\Filters\SelectFilter::make('type')
                ->label('نوع تراکنش')
                ->options(['income' => 'دریافتی', 'expense' => 'هزینه']),
            Tables\Filters\SelectFilter::make('status')
                ->label('وضعیت پرداخت')
                ->options(['paid' => 'پرداخت‌شده', 'pending' => 'در انتظار']),
            Tables\Filters\SelectFilter::make('client')
                ->label('سرمایه‌گذار')
                ->relationship('client', 'name')
                ->searchable(),
            Tables\Filters\SelectFilter::make('project')
                ->label('پروژه')
                ->relationship('project', 'title')
                ->searchable(),
        ])->defaultSort('transaction_date', 'desc')->actions([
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
            'index' => Pages\ListWorkTransactions::route('/'),
            'create' => Pages\CreateWorkTransaction::route('/create'),
            'edit' => Pages\EditWorkTransaction::route('/{record}/edit'),
        ];
    }
}
