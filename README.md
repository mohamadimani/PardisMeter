# سایت شرکتی (Laravel 12 + Filament + Livewire)

سایت معرفی شرکت، چندزبانه (فارسی، انگلیسی، اردو، پشتو)، با پنل مدیریت کامل و سئوی حرفه‌ای.
زیرساخت به‌گونه‌ای طراحی شده که بعداً به‌راحتی به فروشگاه تبدیل شود.

## پشته فناوری

| بخش | فناوری |
|-----|--------|
| Backend | Laravel 12، PHP 8.2 |
| پنل ادمین | Filament v3 (مبتنی بر Livewire 3) |
| چندزبانگی | spatie/laravel-translatable (ستون‌های JSON) |
| Frontend | Blade + Tailwind CSS v3 + Alpine (از طریق Livewire) |
| فونت | وزیرمتن (self-hosted) |
| دیتابیس | MySQL / MariaDB |

> **نکته Node:** به‌دلیل Node 18 روی این سیستم، از Tailwind v3 + Vite 5 استفاده شده (نه v4/Vite 7 که Node 20+ می‌خواهند).

## راه‌اندازی

```bash
composer install
npm install
# .env را تنظیم کنید (اتصال دیتابیس)
php artisan key:generate
php artisan migrate
php artisan db:seed --class=Database\\Seeders\\SiteSeeder
php artisan storage:link
npm run build
php artisan serve
```

- سایت: `http://localhost:8000` (به `/fa` هدایت می‌شود)
- پنل مدیریت: `http://localhost:8000/admin`
  - **ایمیل:** `admin@morteza.test`
  - **رمز:** `12345678`  ← حتماً بعد از ورود تغییر دهید.

## زبان‌ها

در `config/locales.php` مدیریت می‌شوند. افزودن/تغییر زبان فقط با ویرایش همین فایل انجام می‌شود.
«افغانی» به‌صورت **پشتو (`ps`)** پیکربندی شده؛ اگر منظور **دری** بود، کلید `ps` را به `prs` تغییر دهید.

## امکانات پنل مدیریت

- **خدمات** (با آیکون، تصویر + Alt، توضیح کوتاه/کامل، نمایش در صفحه اصلی، سئو) — صفحه‌ی فهرست و تک‌خدمت در سایت
- **مقالات** (تب زبان، ادیتور متن، تصویر شاخص + Alt، دسته/برچسب، بخش کامل سئو، انتشار زمان‌بندی‌شده)
- **دسته‌بندی‌ها** (درختی، آماده استفاده برای محصولات آینده — فیلد `type`)
- **برچسب‌ها**
- **صفحات** (مثل «درباره ما» — کاملاً قابل ویرایش، با سئو)
- **پیام‌های تماس** (نمایش، علامت خوانده‌شده، نشان تعداد خوانده‌نشده)
- **شبکه‌های اجتماعی** (افزودن لینک، نمایش خودکار در فوتر)
- **گالری تصاویر** (Alt اجباری و ترجمه‌پذیر هنگام آپلود)
- **منوها** (سازنده منوی header/footer با آیتم‌های ترجمه‌پذیر و انواع لینک)
- **کاربران** (مدیریت مدیران)
- **تنظیمات سایت** (لوگو، فاویکون، اطلاعات تماس، سئوی پیش‌فرض، Google Analytics / Tag Manager، اسکریپت‌های سفارشی)

## سئو

متا تایتل/دیسکریپشن، Open Graph، Twitter Card، **hreflang چهارزبانه + x-default**، canonical،
کنترل noindex، **JSON-LD** (Organization، WebSite، Article، BreadcrumbList)،
`sitemap.xml` پویا با hreflang، `robots.txt` پویا، سلسله‌مراتب صحیح تگ‌های H، Alt اجباری روی تصاویر.

## مسیر تبدیل به فروشگاه

- جدول `categories` دارای `type` است (الان `article`، بعداً `product`).
- تریت‌های `HasTranslations` و `HasTranslatableSlug` برای مدل محصول قابل استفاده مجدد هستند.
- برای فروشگاه کافی است مدل‌های `Product`, `Order`, `Cart` + احراز هویت مشتری اضافه شود؛
  ساختار چندزبانه، مدیا، سئو و پنل از قبل آماده‌اند.

## استقرار (Production)

```bash
# در .env: APP_ENV=production, APP_DEBUG=false
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
وب‌سرور را به پوشه `public/` اشاره دهید.
