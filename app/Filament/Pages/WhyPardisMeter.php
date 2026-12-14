<?php

namespace App\Filament\Pages;

use App\Filament\Support\ImagePreview;
use App\Filament\Support\Upload;
use App\Support\SiteSettings;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class WhyPardisMeter extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.why-pardis-meter';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return \App\Support\AdminPermissions::allows(static::class);
    }

    public static function getNavigationLabel(): string
    {
        return 'چرا پردیس متر؟';
    }

    public function getTitle(): string
    {
        return 'تصویر بخش «چرا پردیس متر؟»';
    }

    public function mount(): void
    {
        $this->form->fill([
            'why_pardis_meter_image' => SiteSettings::get('why_pardis_meter_image'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('تصویر صفحه اصلی')
                    ->description('فقط تصویر این بخش از این صفحه مدیریت می‌شود. عنوان، توضیحات و آمار فعلی صفحه اصلی بدون تغییر باقی می‌مانند.')
                    ->schema([
                        ImagePreview::make('why_pardis_meter_image', 'تصویر فعلی'),
                        Forms\Components\FileUpload::make('why_pardis_meter_image')
                            ->label('تصویر بخش چرا پردیس متر؟')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->directory('site-content/why-pardis-meter')
                            ->getUploadedFileNameForStorageUsing(Upload::normalizedName())
                            ->imageEditor()
                            ->helperText('تصویر را انتخاب و بارگذاری کنید؛ پس از ذخیره، همین عکس در صفحه اصلی نمایش داده می‌شود. برای برداشتن عکس اختصاصی، فایل را از فیلد حذف و ذخیره کنید تا تصویر جایگزین قبلی سایت نمایش داده شود.')
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $path = $state['why_pardis_meter_image'] ?? null;

        SiteSettings::set(
            'why_pardis_meter_image',
            filled($path) ? $path : null,
            'content',
            false,
        );

        Notification::make()
            ->title('تصویر بخش چرا پردیس متر ذخیره شد.')
            ->success()
            ->send();
    }
}
