<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages;
use App\Filament\Resources\ClientResource\RelationManagers;
use App\Models\Client;
use App\Models\ClientFollowup;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ClientResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = Client::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'سرمایه‌گذاران';
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string { return 'سرمایه‌گذار'; }
    public static function getPluralModelLabel(): string { return 'سرمایه‌گذاران'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
                Forms\Components\TextInput::make('name')->label('نام سرمایه‌گذار')->required()->maxLength(255),
                Forms\Components\TextInput::make('company')->label('شرکت / برند')->maxLength(255),
                Forms\Components\TextInput::make('phone')->label('شماره تماس')->tel()->maxLength(40),
                Forms\Components\TextInput::make('source')->label('نحوه آشنایی')->maxLength(100),
                Forms\Components\Select::make('status')->label('وضعیت سرمایه‌گذار')->options(['lead' => 'سرنخ', 'active' => 'سرمایه‌گذار فعال', 'inactive' => 'غیرفعال'])->default('lead')->native(false),
                Forms\Components\Textarea::make('notes')->label('یادداشت‌ها')->rows(4)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
                Tables\Columns\TextColumn::make('name')->label('نام')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('company')->label('شرکت')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable()->copyable()->copyMessage('شماره کپی شد')->placeholder('—')
                    // dir=ltr on the cell itself pushed the number to the far
                    // side of the column; only the digits are LTR now.
                    ->formatStateUsing(fn ($state) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($state) . '</span>')),
                Tables\Columns\TextColumn::make('projects_count')->label('پروژه‌ها')->counts('projects')->badge()->color('info')->sortable(),
                // Totals across all of the client's projects (App\Models\Client).
                Tables\Columns\TextColumn::make('paid_total')->label('پرداختی')
                    ->state(fn (Client $record) => $record->paidTotal())
                    ->formatStateUsing(fn ($state) => $state ? number_format($state) . ' تومان' : '—')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('debt_total')->label('بدهی')
                    ->state(fn (Client $record) => $record->debtTotal())
                    ->formatStateUsing(fn ($state) => $state ? number_format($state) . ' تومان' : '—')
                    ->badge()->color(fn ($state) => $state ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => ['lead'=>'سرنخ','active'=>'فعال','inactive'=>'غیرفعال'][$state] ?? $state)
                    ->color(fn ($state) => ['lead' => 'warning', 'active' => 'success', 'inactive' => 'gray'][$state] ?? 'gray')
                    // The list tabs already separate leads / clients / inactive.
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('ثبت')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state))->sortable()->toggleable(isToggledHiddenByDefault: true),
                ...static::followupColumns(),
        ])->filters([
            ...(Client::followupTracking() ? [
                Tables\Filters\Filter::make('needs_followup')->label('نیاز به پیگیری')
                    ->query(fn (Builder $query) => $query->where(fn ($q) => $q
                        ->whereDate('next_followup_at', '<=', now(\App\Support\LocalizedDate::displayTimezone())->toDateString())
                        ->orWhere('waiting_on', 'us'))),
            ] : []),
        ])->defaultSort('created_at', 'desc')->actionsColumnLabel('عملیات')->actions([
            Tables\Actions\ActionGroup::make([
                static::followupAction(),
                static::newProjectAction(),
                // A lead that signed: moves it to the «سرمایه‌گذاران» tab in one click.
                Tables\Actions\Action::make('convert')
                    ->label('سرمایه‌گذار شد')->icon('heroicon-o-user-plus')->color('info')
                    ->visible(fn (Client $record) => $record->status === 'lead')
                    ->requiresConfirmation()->modalHeading(fn (Client $record) => $record->name . ' سرمایه‌گذار شد؟')
                    ->modalSubmitActionLabel('بله')
                    ->action(fn (Client $record) => static::setStatus($record, 'active', 'به فهرست سرمایه‌گذاران منتقل شد.')),
                Tables\Actions\Action::make('deactivate')
                    ->label('غیرفعال کردن')->icon('heroicon-o-archive-box')->color('gray')
                    ->visible(fn (Client $record) => $record->status !== 'inactive')
                    ->requiresConfirmation()->modalHeading(fn (Client $record) => $record->name . ' غیرفعال شود؟')
                    ->modalDescription('به تب «غیرفعال» منتقل می‌شود و در گزارش صبحگاهی برای پیگیری پیشنهاد نمی‌شود. هر وقت خواستی دوباره فعالش کن.')
                    ->modalSubmitActionLabel('غیرفعال کن')
                    ->action(fn (Client $record) => static::setStatus($record, 'inactive', 'سرمایه‌گذار غیرفعال شد.')),
                Tables\Actions\Action::make('activate')
                    ->label('فعال کردن دوباره')->icon('heroicon-o-arrow-uturn-left')->color('success')
                    ->visible(fn (Client $record) => $record->status === 'inactive')
                    ->action(fn (Client $record) => static::setStatus($record, 'active', 'سرمایه‌گذار دوباره فعال شد.')),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])->icon('heroicon-m-ellipsis-vertical')->tooltip('عملیات'),
        ])->bulkActions([
            Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    /** Last contact, next follow-up, who is waiting — once the migration ran. */
    protected static function followupColumns(): array
    {
        if (! Client::followupTracking()) {
            return [];
        }

        $today = fn () => now(\App\Support\LocalizedDate::displayTimezone())->toDateString();

        return [
            Tables\Columns\TextColumn::make('last_contacted_at')->label('آخرین پیگیری')->sortable()->placeholder('ثبت نشده')
                ->formatStateUsing(fn ($state) => $state ? $state->diffForHumans() : null)
                ->tooltip(fn (Client $record) => \App\Support\LocalizedDate::toJalaliDateTime($record->last_contacted_at)),
            Tables\Columns\TextColumn::make('next_followup_at')->label('پیگیری بعدی')->sortable()->placeholder('—')
                ->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state))
                ->badge()->color(fn (Client $record) => $record->next_followup_at && $record->next_followup_at->toDateString() <= $today() ? 'danger' : 'gray'),
            Tables\Columns\TextColumn::make('waiting_on')->label('منتظر')->placeholder('—')->badge()
                ->formatStateUsing(fn ($state) => ['us' => 'اقدام ما', 'client' => 'پاسخ سرمایه‌گذار'][$state] ?? $state)
                ->color(fn ($state) => $state === 'us' ? 'warning' : 'gray'),
        ];
    }

    /** The follow-up form, shared by the table action and the history tab. */
    public static function followupFormSchema(): array
    {
        return [
            Forms\Components\Select::make('channel')->label('نوع ارتباط')->options(ClientFollowup::CHANNELS)->default('call')->required()->native(false),
            Forms\Components\Select::make('waiting_on')->label('الان منتظر چه کسی است؟')->options(ClientFollowup::WAITING_ON)->placeholder('هیچ‌کدام')->native(false),
            Forms\Components\Textarea::make('note')->label('خلاصه‌ی گفتگو')->rows(3)->columnSpanFull(),
            Forms\Components\ViewField::make('next_followup_at')->label('پیگیری بعدی (اختیاری)')->view('filament.forms.jalali-date')
                ->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Illuminate\Support\Carbon::parse($state)) : $state)
                ->dehydrateStateUsing(fn ($state) => filled($state) ? \App\Support\LocalizedDate::fromJalali($state) : null)
                ->helperText('همان روز در گزارش صبحگاهی جزو «سرمایه‌گذاران نیازمند پیگیری» می‌آید.')
                ->columnSpanFull(),
        ];
    }

    protected static function setStatus(Client $client, string $status, string $message): void
    {
        $client->update(['status' => $status]);
        \Filament\Notifications\Notification::make()->title($message)->success()->send();
    }

    /** «ثبت پروژه» for this client, without leaving the list. */
    protected static function newProjectAction(): Tables\Actions\Action
    {
        $jalali = fn (string $name, string $label) => Forms\Components\ViewField::make($name)->label($label)
            ->view('filament.forms.jalali-date')->required()
            ->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))
            ->rule(fn () => fn ($attribute, $value, $fail) => \App\Support\LocalizedDate::fromJalali($value) ? null : $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰'));

        return Tables\Actions\Action::make('newProject')
            ->label('ثبت پروژه')->icon('heroicon-o-briefcase')->color('primary')
            ->modalHeading(fn (Client $record) => 'پروژه‌ی جدید برای ' . $record->name)
            ->modalSubmitActionLabel('ثبت پروژه')
            ->form([
                Forms\Components\TextInput::make('title')->label('عنوان پروژه')->required()->maxLength(255)->columnSpanFull(),
                $jalali('start_date', 'تاریخ شروع')->default(fn () => \App\Support\LocalizedDate::toJalali(now(\App\Support\LocalizedDate::displayTimezone()))),
                $jalali('due_date', 'مهلت تحویل'),
                \App\Support\Money::input(Forms\Components\TextInput::make('budget'))->label('مبلغ قرارداد')->suffix('تومان')->required()->minValue(1)->columnSpanFull(),
                Forms\Components\Textarea::make('description')->label('شرح پروژه')->rows(3)->columnSpanFull(),
            ])->modalWidth('2xl')
            ->action(function (Client $record, array $data) {
                if ($data['due_date'] < $data['start_date']) {
                    \Filament\Notifications\Notification::make()->title('مهلت تحویل نمی‌تواند قبل از تاریخ شروع باشد.')->danger()->send();

                    return;
                }
                \App\Models\WorkProject::create([
                    'client_id' => $record->id,
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'start_date' => $data['start_date'],
                    'due_date' => $data['due_date'],
                    'budget' => \App\Support\Money::toInt($data['budget']),
                    'status' => 'active',
                    'progress' => 0,
                    'paid_amount' => 0,
                    'created_by' => auth()->id(),
                ]);
                // A lead with a project is a client.
                if ($record->status === 'lead') {
                    $record->update(['status' => 'active']);
                }
                \Filament\Notifications\Notification::make()->title('پروژه ثبت شد.')->success()->send();
            });
    }

    protected static function followupAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('followup')
            ->label('پیگیری شد')->icon('heroicon-o-chat-bubble-left-right')->color('success')
            ->visible(fn () => Client::followupTracking())
            ->modalHeading(fn (Client $record) => 'ثبت پیگیری ' . $record->name)
            ->modalSubmitActionLabel('ثبت')
            ->form(static::followupFormSchema())
            ->action(function (Client $record, array $data) {
                $record->followups()->create($data + ['contacted_at' => now(), 'created_by' => auth()->id()]);
                \Filament\Notifications\Notification::make()->title('پیگیری ثبت شد.')->success()->send();
            });
    }

    public static function getRelations(): array
    {
        return Client::followupTracking() ? [RelationManagers\FollowupsRelationManager::class] : [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
