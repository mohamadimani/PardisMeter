<?php

namespace App\Filament\Support;

use Filament\Forms;

/**
 * Reusable SEO form section shared by Article & Page resources.
 * Translatable fields (meta_title/description/keywords) are stored per-locale
 * via the Spatie translatable plugin; the rest are shared across locales.
 */
class SeoFields
{
    public static function section(): Forms\Components\Section
    {
        return Forms\Components\Section::make('بهینه‌سازی موتور جستجو (SEO)')
            ->description('اگر خالی بماند، از عنوان/توضیحات محتوا و پیش‌فرض‌های سایت استفاده می‌شود. فیلدهای متنی برای هر زبان جداگانه ذخیره می‌شوند.')
            ->icon('heroicon-o-magnifying-glass-circle')
            ->collapsed()
            ->schema([
                Forms\Components\TextInput::make('meta_title')
                    ->label('عنوان متا (Meta Title)')
                    ->maxLength(70)
                    ->live(onBlur: true)
                    ->helperText('پیشنهادی: ۵۰ تا ۶۰ کاراکتر.'),

                Forms\Components\TextInput::make('canonical_url')
                    ->label('آدرس Canonical')
                    ->url()
                    ->placeholder('https://example.com/...')
                    ->helperText('برای جلوگیری از محتوای تکراری. معمولاً خالی بگذارید.'),

                Forms\Components\Textarea::make('meta_description')
                    ->label('توضیحات متا (Meta Description)')
                    ->rows(2)
                    ->maxLength(180)
                    ->helperText('پیشنهادی: ۱۵۰ تا ۱۶۰ کاراکتر.')
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('meta_keywords')
                    ->label('کلمات کلیدی')
                    ->helperText('کلمات را با ویرگول (،) جدا کنید.')
                    ->columnSpanFull(),

                \App\Filament\Support\ImagePreview::make('og_image', 'تصویر OG فعلی'),

                Forms\Components\FileUpload::make('og_image')
                    ->label('تصویر اشتراک‌گذاری در شبکه‌های اجتماعی (OG Image)')
                    ->image()
                    ->directory('seo')
                    ->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())
                    ->imageEditor()
                    ->helperText('اندازه پیشنهادی: ۱۲۰۰×۶۳۰ پیکسل.'),

                Forms\Components\Toggle::make('is_indexable')
                    ->label('اجازه ایندکس توسط موتورهای جستجو')
                    ->default(true)
                    ->helperText('اگر خاموش باشد، تگ noindex اضافه می‌شود.')
                    ->inline(false),
            ])
            ->columns(2);
    }
}
