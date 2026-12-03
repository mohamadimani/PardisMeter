<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Support\AdminPermissions;
use App\Support\Impersonation;
use App\Support\IranianMobile;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'کاربر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'کاربران';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات کاربر')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('ایمیل')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('ایمیل برای مکاتبات است؛ ورود به پنل با شماره موبایل انجام می‌شود.')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label('شماره موبایل (نام کاربری ورود)')
                            ->tel()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->rules(['regex:/^09\d{9}$/'])
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $normalized = IranianMobile::normalize($state);
                                if ($normalized !== $state) {
                                    $set('phone', $normalized);
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state): string => IranianMobile::normalize($state))
                            ->helperText('شماره را به صورت 09123456789 وارد کنید. ورود به پنل با این شماره انجام می‌شود.'),

                        Forms\Components\TextInput::make('password')
                            ->label('رمز عبور')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->helperText('در حالت ویرایش، برای حفظ رمز فعلی خالی بگذارید.')
                            ->maxLength(255),


                        // The avatar is deliberately NOT editable here. A profile
                        // picture belongs to its owner, and this field was also
                        // the only image upload in the panel missing both the
                        // ImagePreview and the filename normaliser — so it
                        // uploaded without ever showing anything. It now lives on
                        // "حساب کاربری من" (App\Filament\Pages\Profile).
                    ])
                    ->columns(2),

                Forms\Components\Section::make('دسترسی‌ها')
                    ->description('مشخص کنید این همکار وارد پنل شود یا نه، و کدام بخش‌ها را ببیند. بخش‌هایی که تیک نخورده‌اند از منو حذف می‌شوند و با وارد کردن مستقیم آدرس هم باز نمی‌شوند.')
                    ->schema([
                        // Your own switches are locked: one wrong click would
                        // lock the only person who can switch them back.
                        Forms\Components\Toggle::make('is_admin')
                            ->label('دسترسی به پنل مدیریت')
                            ->default(true)
                            ->live()
                            ->disabled(fn (?User $record) => static::isSelf($record))
                            ->helperText(fn (?User $record) => static::isSelf($record)
                                ? 'دسترسی خودتان را نمی‌توانید از اینجا تغییر دهید.'
                                : 'خاموش باشد، این کاربر اصلاً نمی‌تواند وارد پنل شود.'),

                        Forms\Components\Toggle::make('is_super_admin')
                            ->label('مدیر کل')
                            ->live()
                            ->disabled(fn (?User $record) => static::isSelf($record))
                            ->visible(fn (Get $get) => (bool) $get('is_admin'))
                            ->helperText('به همه‌ی بخش‌ها دسترسی دارد و تنها کسی است که می‌تواند کاربران و دسترسی‌ها را مدیریت کند. فقط به افراد کاملاً مورد اعتماد بدهید.'),

                        Forms\Components\Select::make('preset')
                            ->label('الگوی آماده (اختیاری)')
                            ->placeholder('انتخاب کنید تا تیک‌ها خودکار زده شوند')
                            ->options(array_map(fn ($p) => $p[0], AdminPermissions::PRESETS))
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set) {
                                if ($state && isset(AdminPermissions::PRESETS[$state])) {
                                    $set('permissions', AdminPermissions::PRESETS[$state][1]);
                                }
                            })
                            ->visible(fn (Get $get) => static::isColleague($get))
                            ->columnSpanFull(),

                        Forms\Components\CheckboxList::make('permissions')
                            ->label('بخش‌هایی که می‌تواند ببیند')
                            ->options(AdminPermissions::options())
                            ->descriptions(AdminPermissions::groups())
                            ->bulkToggleable()
                            ->columns(3)
                            ->gridDirection('row')
                            ->visible(fn (Get $get) => static::isColleague($get))
                            ->helperText('داشبورد و «حساب کاربری من» برای همه باز است. «کاربران» و «به‌روزرسانی دیتابیس» فقط برای مدیر کل است.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function isSelf(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }

    /** A panel user who is not a super admin — the one the checklist applies to. */
    protected static function isColleague(Get $get): bool
    {
        return (bool) $get('is_admin') && ! $get('is_super_admin');
    }

    /**
     * Never yourself, and never the last super admin: either would leave the
     * panel with nobody able to manage users.
     */
    public static function canDelete(Model $record): bool
    {
        if (static::isSelf($record)) {
            return false;
        }

        if ($record->isSuperAdmin() && User::query()->where('is_super_admin', true)->count() <= 1) {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')->label('')->circular(),

                Tables\Columns\TextColumn::make('name')->label('نام')->searchable()->weight('bold'),

                Tables\Columns\TextColumn::make('phone')->label('شماره موبایل')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable()->copyable(),

                Tables\Columns\TextColumn::make('access')
                    ->label('دسترسی')
                    ->badge()
                    ->state(function (User $record): string {
                        if ($record->isSuperAdmin()) {
                            return 'مدیر کل';
                        }

                        if (! $record->is_admin) {
                            return 'بدون دسترسی به پنل';
                        }

                        $count = count(array_intersect((array) $record->permissions, AdminPermissions::keys()));

                        return $count === 0 ? 'همکار — بدون بخش' : "همکار — {$count} بخش";
                    })
                    ->color(fn (User $record): string => match (true) {
                        $record->isSuperAdmin() => 'success',
                        (bool) $record->is_admin => 'info',
                        default => 'gray',
                    })
                    ->tooltip(fn (User $record): ?string => $record->is_admin && ! $record->isSuperAdmin()
                        ? collect((array) $record->permissions)->map(fn ($k) => AdminPermissions::options()[$k] ?? null)->filter()->implode('، ') ?: null
                        : null),

                Tables\Columns\TextColumn::make('last_login')
                    ->label('آخرین ورود')
                    ->state(function (User $record) {
                        try {
                            return \App\Models\ActivityLog::query()->where('user_id', $record->id)->where('event', 'login')->latest('id')->value('created_at');
                        } catch (\Throwable) {
                            return null; // until the activity log migration has run
                        }
                    })
                    ->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalaliDateTime(\Illuminate\Support\Carbon::parse($state)))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('created_at')->label('عضویت')->dateTime('Y/m/d')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_admin')->label('دسترسی مدیریت'),
            ])
            ->actions([
                Tables\Actions\Action::make('impersonate')
                    ->label('ورود با دسترسی کاربر')
                    ->icon('heroicon-o-arrow-right-end-on-rectangle')
                    ->color('warning')
                    ->visible(fn (User $record): bool => Impersonation::canImpersonate(auth()->user(), $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record) => 'ورود با دسترسی «' . $record->name . '»')
                    ->modalDescription('پنل را دقیقاً همان‌طور می‌بینید که این همکار می‌بیند و کارهایتان به نام او انجام می‌شود. برای برگشتن، از نوار بالای صفحه یا منوی حساب کاربری «بازگشت به پنل مدیریت» را بزنید.')
                    ->modalSubmitActionLabel('ورود')
                    ->action(function (User $record, $livewire): void {
                        Impersonation::start($record);

                        $livewire->redirect(Filament::getUrl());
                    }),

                // This user's sign-ins and edits, in the activity log.
                Tables\Actions\Action::make('activity')
                    ->label('فعالیت‌ها')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->color('gray')
                    ->url(fn (User $record) => ActivityLogResource::getUrl('index', ['tableFilters' => ['user_id' => ['value' => $record->id]]])),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // The bulk action does not ask canDelete() per row, so the
                    // same protection is applied here: yourself and the last
                    // super admin are skipped.
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (Collection $records): void {
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (static::canDelete($record)) {
                                    $record->delete();
                                } else {
                                    $skipped++;
                                }
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->title("{$skipped} کاربر حذف نشد")
                                    ->body('حساب خودتان و آخرین مدیر کل قابل حذف نیستند.')
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
