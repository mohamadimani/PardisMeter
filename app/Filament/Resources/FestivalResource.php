<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FestivalResource\Pages;
use App\Models\Festival;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FestivalResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    protected static ?string $model = Festival::class;
    protected static ?string $navigationIcon = 'heroicon-o-ticket';
    protected static ?string $navigationGroup = 'جشنواره';
    protected static ?int $navigationSort = 8;

    public static function getModelLabel(): string { return 'جشنواره'; }
    public static function getPluralModelLabel(): string { return 'جشنواره‌ها'; }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('صفحه کمپین')->columns(2)->schema([
                Forms\Components\TextInput::make('title')->label('نام داخلی جشنواره')->required()->maxLength(255),
                Forms\Components\TextInput::make('slug')->label('شناسه آدرس')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(100)
                    ->helperText(fn ($record) => $record ? url('/fa/offer/' . $record->slug) : 'پس از ذخیره، آدرس صفحه ساخته می‌شود.'),
                Forms\Components\TextInput::make('headline')->label('تیتر اصلی')->maxLength(255)->columnSpanFull(),
                Forms\Components\Textarea::make('subtitle')->label('متن معرفی')->rows(3)->maxLength(1500)->columnSpanFull(),
                Forms\Components\ViewField::make('starts_on')->label('شروع (روز تهران)')->view('filament.forms.jalali-date')->required()
                    ->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Carbon\Carbon::parse($state)) : $state)
                    ->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))
                    ->rule(fn () => fn ($attribute, $value, $fail) => \App\Support\LocalizedDate::fromJalali($value) ? null : $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰')),
                Forms\Components\ViewField::make('ends_on')->label('پایان (روز تهران)')->view('filament.forms.jalali-date')->required()
                    ->formatStateUsing(fn ($state) => filled($state) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $state) ? \App\Support\LocalizedDate::toJalali(\Carbon\Carbon::parse($state)) : $state)
                    ->dehydrateStateUsing(fn ($state) => \App\Support\LocalizedDate::fromJalali($state))
                    ->rule(fn (Forms\Get $get) => function ($attribute, $value, $fail) use ($get) {
                        $end = \App\Support\LocalizedDate::fromJalali($value);
                        $start = \App\Support\LocalizedDate::fromJalali($get('starts_on'));

                        if (! $end) {
                            $fail('تاریخ معتبر نیست. نمونه: ۱۴۰۵/۰۸/۲۰');
                        } elseif ($start && $end < $start) {
                            $fail('تاریخ پایان باید بعد از تاریخ شروع باشد.');
                        }
                    }),
                Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
                Forms\Components\Toggle::make('show_banner')->label('نمایش بنر در سایت')->default(true),
                Forms\Components\TextInput::make('banner_text')->label('متن بنر')->maxLength(255)->columnSpanFull(),
                Forms\Components\Textarea::make('common_features')->label('امکانات مشترک پکیج‌ها (هر خط یک مورد)')->rows(5)->columnSpanFull(),
            ]),
            Forms\Components\Section::make('پکیج‌ها')->description('قیمت‌ها به تومان هستند. کلید پکیج باید یکتا و انگلیسی باشد.')->schema([
                Forms\Components\Repeater::make('packages')->label('')->minItems(1)->defaultItems(1)->columns(2)->schema([
                    Forms\Components\TextInput::make('key')->label('کلید انگلیسی')->required()->alphaDash()->maxLength(40),
                    Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    Forms\Components\TextInput::make('tagline')->label('توضیح کوتاه')->maxLength(255),
                    Forms\Components\Toggle::make('popular')->label('پکیج پیشنهادی'),
                    \App\Support\Money::input(Forms\Components\TextInput::make('old_price'))->label('قیمت قبل')->suffix('تومان')->default(0)->minValue(0),
                    \App\Support\Money::input(Forms\Components\TextInput::make('price'))->label('قیمت جشنواره')->suffix('تومان')->required()->minValue(1),
                    Forms\Components\Textarea::make('features')->label('امکانات اختصاصی (هر خط یک مورد)')->rows(4)->columnSpanFull(),
                ])->reorderable()->collapsible()->columnSpanFull(),
            ]),
            Forms\Components\Section::make('پرسش‌های متداول')->schema([
                Forms\Components\Repeater::make('faqs')->label('')->columns(2)->schema([
                    Forms\Components\TextInput::make('q')->label('سوال')->required()->maxLength(255),
                    Forms\Components\Textarea::make('a')->label('پاسخ')->required()->rows(3)->columnSpanFull(),
                ])->reorderable()->collapsible()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('title')->label('جشنواره')->weight('bold')->searchable()->description(fn (Festival $record) => '/fa/offer/' . $record->slug),
            Tables\Columns\TextColumn::make('starts_on')->label('شروع')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state)),
            Tables\Columns\TextColumn::make('ends_on')->label('پایان')->formatStateUsing(fn ($state) => \App\Support\LocalizedDate::toJalali($state)),
            Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
            Tables\Columns\IconColumn::make('show_banner')->label('بنر')->boolean(),
            Tables\Columns\TextColumn::make('orders_count')->label('سفارش‌ها')->counts('orders')->sortable(),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->defaultSort('starts_on', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListFestivals::route('/'), 'create' => Pages\CreateFestival::route('/create'), 'edit' => Pages\EditFestival::route('/{record}/edit')];
    }
}
