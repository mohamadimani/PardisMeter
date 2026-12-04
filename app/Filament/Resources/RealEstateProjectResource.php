<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RealEstateProjectResource\Pages;
use App\Filament\Support\Upload;
use App\Models\RealEstateProject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RealEstateProjectResource extends Resource
{
    use \App\Filament\Concerns\RequiresSectionPermission;
    use Translatable;

    protected static ?string $model = RealEstateProject::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'املاک';
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'پروژه ملکی';
    }

    public static function getPluralModelLabel(): string
    {
        return 'پروژه‌های ملکی';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('معرفی پروژه')
                ->schema([
                    Forms\Components\TextInput::make('title')->label('نام پروژه / ساختمان')->required()->maxLength(255),
                    Forms\Components\TextInput::make('slug')->label('نامک')->maxLength(255),
                    Forms\Components\Textarea::make('short_description')->label('معرفی کوتاه')->rows(2)->maxLength(500)->columnSpanFull(),
                    Forms\Components\RichEditor::make('description')->label('توضیحات کامل')->columnSpanFull(),
                    Forms\Components\Textarea::make('address')->label('نشانی')->rows(2)->columnSpanFull(),
                ])->columns(2),

            Forms\Components\Section::make('مشخصات ملک')
                ->schema([
                    Forms\Components\Select::make('property_type')->label('نوع کاربری')->options([
                        'residential' => 'مسکونی',
                        'commercial' => 'تجاری',
                        'office' => 'اداری',
                        'mixed' => 'مختلط',
                    ])->required()->default('residential')->native(false),
                    Forms\Components\Select::make('status')->label('وضعیت ساخت')->options([
                        'planning' => 'در مرحله برنامه‌ریزی',
                        'under_construction' => 'در حال ساخت',
                        'completed' => 'تکمیل‌شده',
                        'paused' => 'متوقف‌شده',
                    ])->required()->default('planning')->native(false),
                    Forms\Components\TextInput::make('province')->label('استان')->maxLength(100),
                    Forms\Components\TextInput::make('city')->label('شهر')->maxLength(100),
                    Forms\Components\TextInput::make('neighborhood')->label('محله')->maxLength(150),
                    Forms\Components\TextInput::make('land_area')->label('مساحت زمین')->numeric()->minValue(0)->suffix('مترمربع'),
                    Forms\Components\TextInput::make('built_area')->label('زیربنای کل')->numeric()->minValue(0)->suffix('مترمربع'),
                    Forms\Components\TextInput::make('floors_count')->label('تعداد طبقات')->numeric()->integer()->minValue(0),
                    Forms\Components\TextInput::make('construction_progress')->label('پیشرفت ساخت')->numeric()->integer()->minValue(0)->maxValue(100)->suffix('٪')->default(0),
                    Forms\Components\DatePicker::make('start_date')->label('تاریخ شروع')->native(false),
                    Forms\Components\DatePicker::make('estimated_completion_date')->label('تاریخ پیش‌بینی‌شده تکمیل')->native(false),
                    Forms\Components\TagsInput::make('amenities')->label('امکانات پروژه')->placeholder('آسانسور، لابی، نگهبانی')->columnSpanFull(),
                ])->columns(2),

            Forms\Components\Section::make('موقعیت مکانی')
                ->schema([
                    Forms\Components\TextInput::make('location_url')->label('لینک نقشه')->url()->maxLength(2048)->columnSpanFull(),
                    Forms\Components\TextInput::make('latitude')->label('عرض جغرافیایی')->numeric()->minValue(-90)->maxValue(90),
                    Forms\Components\TextInput::make('longitude')->label('طول جغرافیایی')->numeric()->minValue(-180)->maxValue(180),
                ])->columns(2),

            Forms\Components\Section::make('تصاویر')
                ->schema([
                    Forms\Components\FileUpload::make('cover_image')->label('تصویر اصلی')->image()
                        ->directory('real-estate/projects')
                        ->getUploadedFileNameForStorageUsing(Upload::normalizedName())
                        ->imageEditor(),
                    Forms\Components\FileUpload::make('gallery')->label('گالری تصاویر پروژه')->image()
                        ->multiple()->reorderable()->directory('real-estate/projects/gallery')
                        ->getUploadedFileNameForStorageUsing(Upload::normalizedName())
                        ->columnSpanFull(),
                ])->columns(2),

            Forms\Components\Section::make('انتشار و سئو')
                ->schema([
                    Forms\Components\Toggle::make('is_published')->label('انتشار در سایت')->default(false)
                        ->helperText('پروژه تا زمان تأیید اطلاعات منتشر نمی‌شود.'),
                    Forms\Components\Toggle::make('is_featured')->label('نمایش در صفحه اصلی')->default(false),
                    Forms\Components\Toggle::make('is_indexable')->label('قابل ایندکس برای موتورهای جست‌وجو')->default(false),
                    Forms\Components\TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->integer()->default(0),
                    Forms\Components\TextInput::make('meta_title')->label('عنوان سئو')->maxLength(70),
                    Forms\Components\Textarea::make('meta_description')->label('توضیحات سئو')->rows(2)->maxLength(180)->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('پروژه')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('city')->label('شهر')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('property_type')->label('کاربری')->badge()->formatStateUsing(fn ($state) => [
                    'residential' => 'مسکونی', 'commercial' => 'تجاری', 'office' => 'اداری', 'mixed' => 'مختلط',
                ][$state] ?? $state),
                Tables\Columns\TextColumn::make('status')->label('وضعیت ساخت')->badge()->formatStateUsing(fn ($state) => [
                    'planning' => 'برنامه‌ریزی', 'under_construction' => 'در حال ساخت',
                    'completed' => 'تکمیل‌شده', 'paused' => 'متوقف',
                ][$state] ?? $state),
                Tables\Columns\TextColumn::make('units_count')->label('تعداد واحد')->counts('units')->sortable(),
                Tables\Columns\IconColumn::make('is_published')->label('منتشرشده')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('آخرین تغییر')->dateTime('Y/m/d')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')->label('وضعیت انتشار'),
                Tables\Filters\SelectFilter::make('status')->label('وضعیت ساخت')->options([
                    'planning' => 'برنامه‌ریزی', 'under_construction' => 'در حال ساخت',
                    'completed' => 'تکمیل‌شده', 'paused' => 'متوقف',
                ]),
                Tables\Filters\SelectFilter::make('city')->label('شهر')->options(
                    fn () => RealEstateProject::query()->whereNotNull('city')->distinct()->pluck('city', 'city')->all()
                ),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRealEstateProjects::route('/'),
            'create' => Pages\CreateRealEstateProject::route('/create'),
            'edit' => Pages\EditRealEstateProject::route('/{record}/edit'),
        ];
    }
}
