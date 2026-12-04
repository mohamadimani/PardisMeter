<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkProjectResource\Pages;
use App\Models\WorkProject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WorkProjectResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = WorkProject::class;
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'پروژه‌ها و پیگیری';
    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string { return 'پروژه اجرایی'; }
    public static function getPluralModelLabel(): string { return 'پروژه‌های اجرایی'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
                Forms\Components\TextInput::make('title')->label('عنوان پروژه')->required()->maxLength(255),
                Forms\Components\Select::make('client_id')->label('سرمایه‌گذار')->relationship('client', 'name')->searchable()->preload()->native(false),
                Forms\Components\Select::make('status')->label('وضعیت')->options(['planning'=>'در برنامه','active'=>'در حال انجام','on_hold'=>'متوقف','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده'])->default('planning')->native(false),
                Forms\Components\TextInput::make('progress')->label('درصد پیشرفت')->numeric()->minValue(0)->maxValue(100)->default(0),
                \App\Support\Money::input(Forms\Components\TextInput::make('budget'))->label('مبلغ قرارداد')->suffix('تومان')->minValue(0),
                // Calculated from the project's paid income transactions, not typed.
                Forms\Components\Placeholder::make('received')->label('مبلغ دریافت‌شده')
                    ->content(fn (?WorkProject $record) => $record ? number_format($record->receivedTotal()) . ' تومان' : '—')
                    ->helperText('خودکار از جمع تراکنش‌های «دریافتی، پرداخت‌شده» این پروژه حساب می‌شود؛ برای ثبت دریافتی، تراکنش بزن.'),
                Forms\Components\ViewField::make('start_date')->label('تاریخ شروع')->view('filament.forms.jalali-date')->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Carbon\Carbon::parse($state)) : $state)->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))->rule(fn () => fn ($attribute, $value, $fail) => filled($value) && ! \App\Support\LocalizedDate::fromJalali($value) ? $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰') : null),
                Forms\Components\ViewField::make('due_date')->label('مهلت تحویل')->view('filament.forms.jalali-date')->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Carbon\Carbon::parse($state)) : $state)->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))->rule(fn () => fn ($attribute, $value, $fail) => filled($value) && ! \App\Support\LocalizedDate::fromJalali($value) ? $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰') : null),
                Forms\Components\Textarea::make('description')->label('شرح پروژه')->rows(3)->columnSpanFull(),
                Forms\Components\Textarea::make('notes')->label('یادداشت داخلی')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
                Tables\Columns\TextColumn::make('title')->label('پروژه')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('client.name')->label('سرمایه‌گذار')->searchable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => ['planning'=>'در برنامه','active'=>'در حال انجام','on_hold'=>'متوقف','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده'][$state] ?? $state)
                    ->color(fn ($state) => ['planning' => 'gray', 'active' => 'info', 'on_hold' => 'warning', 'completed' => 'success', 'cancelled' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('progress')->label('پیشرفت')->suffix('٪')->badge()
                    ->color(fn ($state) => $state >= 100 ? 'success' : ($state >= 50 ? 'info' : 'gray'))->sortable(),
                Tables\Columns\TextColumn::make('budget')->label('مبلغ قرارداد')->numeric()->suffix(' تومان')->sortable()
                    ->placeholder('—')
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('جمع')->numeric()->suffix(' تومان')),
                // Summed from transactions in getEloquentQuery(), so it is right
                // even for rows whose stored paid_amount is stale.
                Tables\Columns\TextColumn::make('received_total')->label('دریافت‌شده')->default(0)->sortable()
                    ->color(fn ($state) => (int) $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state) => number_format((int) $state) . ' تومان'),
                // What the client still owes on the contract.
                Tables\Columns\TextColumn::make('remaining')->label('مانده')
                    ->state(fn (WorkProject $record) => $record->budget === null ? null : max(0, (int) $record->budget - (int) $record->received_total))
                    ->numeric()->suffix(' تومان')->placeholder('—')->badge()
                    ->color(fn ($state) => $state ? 'warning' : 'success'),
                Tables\Columns\TextColumn::make('start_date')->label('شروع')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state))->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('due_date')->label('مهلت')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state))->sortable()
                    ->color(fn (WorkProject $record) => $record->due_date && $record->due_date->isPast() && ! in_array($record->status, ['completed', 'cancelled'], true) ? 'danger' : null),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')
                ->label('وضعیت پروژه')
                ->options(['planning' => 'در برنامه', 'active' => 'در حال انجام', 'on_hold' => 'متوقف', 'completed' => 'تکمیل‌شده', 'cancelled' => 'لغوشده']),
            Tables\Filters\SelectFilter::make('client')
                ->label('سرمایه‌گذار')
                ->relationship('client', 'name')
                ->searchable(),
        ])->defaultSort('created_at', 'desc')->actionsColumnLabel('عملیات')->actions([
            // One "⋮" menu per row instead of loose buttons.
            Tables\Actions\ActionGroup::make([
                // «تکمیل شد»: finished and delivered — status, 100% and the
                // completion date in one click, without opening the form.
                Tables\Actions\Action::make('complete')
                    ->label('تکمیل شد')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (WorkProject $record) => $record->status !== 'completed')
                    ->requiresConfirmation()
                    ->modalHeading(fn (WorkProject $record) => 'پروژه‌ی «' . $record->title . '» تکمیل شد؟')
                    ->modalDescription('وضعیت «تکمیل‌شده»، پیشرفت ۱۰۰٪ و تاریخ امروز به‌عنوان تاریخ تکمیل ثبت می‌شود.')
                    ->modalSubmitActionLabel('بله، تکمیل شد')
                    ->action(function (WorkProject $record) {
                        $record->update([
                            'status' => 'completed',
                            'progress' => 100,
                            'completed_at' => $record->completed_at ?? now(\App\Support\LocalizedDate::displayTimezone())->toDateString(),
                        ]);
                        \Filament\Notifications\Notification::make()->title('پروژه تکمیل‌شده ثبت شد.')->success()->send();
                    }),
                static::paymentAction(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])->icon('heroicon-m-ellipsis-vertical')->tooltip('امکانات'),
        ])->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                static::settleBulkAction(),
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    /**
     * «ثبت پرداخت»: a paid income transaction for this project and its client,
     * straight from the list. The amount starts at what is still owed; the
     * project's «دریافت‌شده» and «مانده» follow automatically
     * (WorkTransaction::booted).
     */
    protected static function paymentAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('payment')
            ->label('ثبت پرداخت')->icon('heroicon-o-banknotes')->color('success')
            ->modalHeading(fn (WorkProject $record) => 'ثبت پرداخت برای ' . $record->title)
            ->modalDescription(fn (WorkProject $record) => ($record->client?->name ? 'سرمایه‌گذار: ' . $record->client->name . ' · ' : '')
                . ($record->budget ? 'مانده: ' . number_format(max(0, (int) $record->budget - $record->receivedTotal())) . ' تومان' : 'مبلغ قرارداد ثبت نشده'))
            ->modalSubmitActionLabel('ثبت پرداخت')
            ->form([
                \App\Support\Money::input(Forms\Components\TextInput::make('amount'))->label('مبلغ')->suffix('تومان')->required()->minValue(1)
                    ->default(fn (WorkProject $record) => $record->budget ? max(0, (int) $record->budget - $record->receivedTotal()) ?: null : null),
                Forms\Components\ViewField::make('transaction_date')->label('تاریخ پرداخت')->view('filament.forms.jalali-date')->required()
                    ->default(fn () => \App\Support\LocalizedDate::toJalali(now(\App\Support\LocalizedDate::displayTimezone())))
                    ->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))
                    ->rule(fn () => fn ($attribute, $value, $fail) => \App\Support\LocalizedDate::fromJalali($value) ? null : $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰')),
                Forms\Components\Select::make('status')->label('وضعیت')->options(['paid' => 'دریافت شد', 'pending' => 'هنوز نداده (سررسید)'])->default('paid')->required()->native(false),
                Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(255)->default(fn (WorkProject $record) => 'پرداخت پروژه‌ی ' . $record->title),
                Forms\Components\Textarea::make('notes')->label('یادداشت')->rows(2),
            ])
            ->action(function (WorkProject $record, array $data) {
                \App\Models\WorkTransaction::create([
                    'type' => 'income',
                    'title' => $data['title'] ?: 'پرداخت پروژه‌ی ' . $record->title,
                    'amount' => \App\Support\Money::toInt($data['amount']),
                    'transaction_date' => $data['transaction_date'],
                    'status' => $data['status'],
                    'notes' => $data['notes'] ?? null,
                    'work_project_id' => $record->id,
                    'client_id' => $record->client_id,
                    'created_by' => auth()->id(),
                ]);
                \Filament\Notifications\Notification::make()->title('پرداخت ثبت شد.')
                    ->body('مانده‌ی پروژه: ' . number_format(max(0, (int) $record->budget - $record->receivedTotal())) . ' تومان')->success()->send();
            });
    }

    /**
     * «تسویه‌ی کامل»: for old projects already paid outside the system — one
     * paid income transaction per selected project for whatever is still owed,
     * dated on the chosen day, so «طلب» drops to zero and the income lands in
     * the right month.
     */
    protected static function settleBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('settle')
            ->label('تسویه‌ی کامل')->icon('heroicon-o-check-badge')->color('success')
            ->modalHeading('ثبت تسویه‌ی کامل پروژه‌های انتخاب‌شده')
            ->modalDescription('برای هر پروژه که مبلغ قرارداد و مانده دارد، یک دریافتی پرداخت‌شده به اندازه‌ی مانده‌اش ثبت می‌شود.')
            ->form([
                Forms\Components\ViewField::make('transaction_date')->label('تاریخ دریافت')->view('filament.forms.jalali-date')
                    ->helperText('خالی بگذاری، تاریخ تحویل هر پروژه (یا امروز) ثبت می‌شود.')
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::fromJalali($state) : null),
            ])
            ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                $count = 0;
                foreach ($records as $project) {
                    $remaining = $project->budget ? max(0, (int) $project->budget - $project->receivedTotal()) : 0;
                    if ($remaining <= 0) {
                        continue;
                    }
                    \App\Models\WorkTransaction::create([
                        'type' => 'income', 'status' => 'paid', 'amount' => $remaining,
                        'title' => 'تسویه‌ی پروژه‌ی ' . $project->title,
                        'transaction_date' => $data['transaction_date'] ?? $project->due_date?->toDateString() ?? now(\App\Support\LocalizedDate::displayTimezone())->toDateString(),
                        'work_project_id' => $project->id, 'client_id' => $project->client_id, 'created_by' => auth()->id(),
                    ]);
                    $count++;
                }
                \Filament\Notifications\Notification::make()->title($count . ' پروژه تسویه شد.')->success()->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /** Adds received_total: the project's paid income, summed from its transactions. */
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->withSum(
            ['transactions as received_total' => fn ($query) => $query->where('type', 'income')->where('status', 'paid')],
            'amount',
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkProjects::route('/'),
            'create' => Pages\CreateWorkProject::route('/create'),
            'edit' => Pages\EditWorkProject::route('/{record}/edit'),
        ];
    }
}
