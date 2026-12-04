<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\LocalizedDate;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The panel's activity log, read-only. Super admins only (AdminPermissions::
 * SUPER_ADMIN_ONLY): it shows every colleague's sign-ins and edits. Opened per
 * user from the users list, or all together from the menu.
 */
class ActivityLogResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'گزارش‌ها';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'فعالیت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'گزارش فعالیت‌ها';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Readable names for the fields that show up in change lists. */
    public const FIELD_LABELS = [
        'title' => 'عنوان', 'slug' => 'نامک', 'body' => 'متن', 'excerpt' => 'خلاصه',
        'description' => 'توضیحات', 'short_description' => 'توضیح کوتاه',
        'is_published' => 'انتشار', 'is_featured' => 'ویژه', 'is_active' => 'فعال',
        'published_at' => 'تاریخ انتشار', 'category_id' => 'دسته', 'featured_image' => 'تصویر شاخص',
        'image' => 'تصویر', 'gallery' => 'گالری', 'meta_title' => 'عنوان سئو', 'meta_description' => 'توضیح سئو',
        'name' => 'نام', 'email' => 'ایمیل', 'phone' => 'تلفن', 'password' => 'رمز عبور',
        'is_admin' => 'دسترسی پنل', 'is_super_admin' => 'مدیر کل', 'permissions' => 'دسترسی‌ها',
        'status' => 'وضعیت', 'admin_notes' => 'یادداشت مدیر', 'price' => 'قیمت', 'value' => 'مقدار',
        'sort_order' => 'ترتیب', 'url' => 'لینک', 'label' => 'برچسب', 'quote' => 'متن نظر',
        'role' => 'نقش', 'client' => 'کارفرما', 'tech' => 'فناوری‌ها', 'project_url' => 'لینک پروژه',
    ];

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('زمان')
                    ->formatStateUsing(fn ($state) => LocalizedDate::toJalaliDateTime($state, 'yyyy/MM/dd HH:mm:ss'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('کاربر')
                    ->placeholder('—')
                    ->description(fn (ActivityLog $r) => $r->impersonator ? 'توسط ' . $r->impersonator->name : null)
                    ->searchable(),

                Tables\Columns\TextColumn::make('event')
                    ->label('رویداد')
                    ->badge()
                    ->formatStateUsing(fn (ActivityLog $r) => $r->eventLabel())
                    ->color(fn (ActivityLog $r) => ActivityLog::EVENT_COLORS[$r->event] ?? 'gray'),

                Tables\Columns\TextColumn::make('subject_label')
                    ->label('مورد')
                    ->formatStateUsing(fn (ActivityLog $r) => $r->subjectText())
                    ->placeholder('—')
                    ->description(fn (ActivityLog $r) => $r->changes ? count($r->changes) . ' فیلد تغییر کرد' : null)
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->extraAttributes(['dir' => 'ltr'])
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('کاربر')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),

                Tables\Filters\SelectFilter::make('event')
                    ->label('رویداد')
                    ->options(ActivityLog::EVENT_LABELS)
                    ->multiple(),

                Tables\Filters\SelectFilter::make('subject_type')
                    ->label('نوع مورد')
                    ->options(ActivityLog::SUBJECT_LABELS),

                Tables\Filters\Filter::make('created_at')
                    ->label('بازه‌ی زمانی')
                    ->form([
                        \Filament\Forms\Components\Select::make('range')
                            ->label('بازه‌ی زمانی')
                            ->options(['1' => 'امروز', '7' => '۷ روز اخیر', '30' => '۳۰ روز اخیر', '90' => '۹۰ روز اخیر']),
                    ])
                    ->query(fn (Builder $query, array $data) => filled($data['range'] ?? null)
                        ? $query->where('created_at', '>=', now()->subDays((int) $data['range'] - 1)->startOfDay())
                        : $query),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('جزئیات'),
            ])
            ->emptyStateHeading('فعالیتی ثبت نشده')
            ->emptyStateDescription('ورود و خروج کاربران و هر تغییری که در پنل می‌دهند، از این به بعد اینجا ثبت می‌شود.');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()
                ->schema([
                    Infolists\Components\TextEntry::make('created_at')->label('زمان')
                        ->formatStateUsing(fn ($state) => LocalizedDate::toJalaliDateTime($state, 'yyyy/MM/dd HH:mm:ss')),
                    Infolists\Components\TextEntry::make('user.name')->label('کاربر')->placeholder('—'),
                    Infolists\Components\TextEntry::make('impersonator.name')->label('انجام‌شده توسط (ورود با دسترسی کاربر)')
                        ->visible(fn (ActivityLog $r) => $r->impersonator_id !== null),
                    Infolists\Components\TextEntry::make('event')->label('رویداد')
                        ->badge()
                        ->formatStateUsing(fn (ActivityLog $r) => $r->eventLabel())
                        ->color(fn (ActivityLog $r) => ActivityLog::EVENT_COLORS[$r->event] ?? 'gray'),
                    Infolists\Components\TextEntry::make('subject_label')->label('مورد')
                        ->formatStateUsing(fn (ActivityLog $r) => $r->subjectText())->placeholder('—'),
                    Infolists\Components\TextEntry::make('ip_address')->label('IP')->placeholder('—'),
                    Infolists\Components\TextEntry::make('url')->label('صفحه')->placeholder('—')
                        ->extraAttributes(['dir' => 'ltr'])->columnSpanFull(),
                    Infolists\Components\TextEntry::make('user_agent')->label('مرورگر')->placeholder('—')
                        ->extraAttributes(['dir' => 'ltr'])->columnSpanFull(),
                ])
                ->columns(2),

            Infolists\Components\Section::make('تغییرات')
                ->visible(fn (ActivityLog $r) => filled($r->changes))
                ->schema([
                    Infolists\Components\ViewEntry::make('changes')
                        ->hiddenLabel()
                        ->view('filament.activity-log-changes'),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
            'view' => Pages\ViewActivityLog::route('/{record}'),
        ];
    }
}
