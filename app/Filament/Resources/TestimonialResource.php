<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Project;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return 'نظر مشتری';
    }

    public static function getPluralModelLabel(): string
    {
        return 'نظرات مشتریان';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('مشتری')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام')
                            ->required()
                            ->maxLength(255)
                            ->helperText('حرف اولش در یک مربع رنگی به‌جای عکس نمایش داده می‌شود.'),

                        Forms\Components\TextInput::make('role')
                            ->label('سمت یا شرکت')
                            ->maxLength(255)
                            ->helperText('مثلا: مدیر فروشگاه آنلاین پارس'),
                    ]),

                Forms\Components\Section::make('نظر')
                    ->schema([
                        Forms\Components\Textarea::make('quote')
                            ->label('متن نظر')
                            ->required()
                            ->rows(4)
                            ->maxLength(600)
                            ->helperText('کوتاه و مشخص بهتر از طولانی و کلی است. حداکثر ۶۰۰ کاراکتر.'),

                        Forms\Components\Select::make('rating')
                            ->label('امتیاز')
                            ->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'])
                            ->default(5)
                            ->selectablePlaceholder(false)
                            ->required(),
                    ]),

                Forms\Components\Section::make('نمایش')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('project_id')
                            ->label('پروژه‌ی مرتبط (اختیاری)')
                            ->options(fn (): array => Project::query()
                                ->orderByDesc('id')
                                ->pluck('title', 'id')
                                ->map(fn ($t) => is_array($t) ? ($t[app()->getLocale()] ?? reset($t)) : $t)
                                ->all())
                            ->searchable()
                            ->helperText('اگر پر شود، نام پروژه زیر نظر می‌آید.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('ترتیب')
                            ->numeric()
                            ->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Testimonial $record) => $record->getTranslation('role', app()->getLocale(), false)),

                Tables\Columns\TextColumn::make('rating')
                    ->label('امتیاز')
                    ->formatStateUsing(fn (Testimonial $record) => str_repeat('★', $record->stars())),

                // Resolved by hand: `quote` is translatable, so the raw column
                // value is the whole JSON map, which renders as [object Object].
                Tables\Columns\TextColumn::make('quote')
                    ->label('نظر')
                    ->formatStateUsing(fn (Testimonial $record) => $record->getTranslation('quote', app()->getLocale(), false))
                    ->limit(70)
                    ->wrap(),

                Tables\Columns\TextColumn::make('project.title')
                    ->label('پروژه')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('فعال')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('ترتیب')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز نظری ثبت نشده است')
            ->emptyStateDescription('تا وقتی نظری فعال نباشد، بخش نظرات در صفحه‌ی اصلی اصلا نمایش داده نمی‌شود.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
