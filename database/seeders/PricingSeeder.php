<?php

namespace Database\Seeders;

use App\Models\PricingFeature;
use App\Models\PricingFeatureGroup;
use App\Models\PricingTab;
use Illuminate\Database\Seeder;

/**
 * Starting catalogue for the pricing page.
 *
 * Prices are a plausible starting point for the Iranian market, not a quote —
 * they are meant to be edited in the panel. Content is Persian only; the
 * columns are translatable, so other locales can be filled from the panel's
 * locale switcher whenever they are needed.
 *
 * Safe to re-run: everything is keyed by a stable identifier and updated in
 * place rather than duplicated.
 */
class PricingSeeder extends Seeder
{
    public function run(): void
    {
        $groups = $this->groups();
        $tabs = $this->tabs();

        $this->globalFeatures($groups);
        $this->tabFeatures($groups, $tabs);
    }

    /** @return array<string, PricingFeatureGroup> */
    protected function groups(): array
    {
        $rows = [
            'core' => ['هسته و زیرساخت', 'cog', 1],
            'design' => ['طراحی و ظاهر', 'sparkles', 2],
            'content' => ['محتوا و مدیریت', 'building', 3],
            'sales' => ['فروش و پرداخت', 'credit-card', 4],
            'seo' => ['سئو و تحلیل', 'chart', 5],
            'security' => ['امنیت و پشتیبان‌گیری', 'shield', 6],
            'support' => ['پشتیبانی و آموزش', 'lifebuoy', 7],
        ];

        $made = [];

        foreach ($rows as $key => [$title, $icon, $sort]) {
            $group = PricingFeatureGroup::firstOrNew(['sort_order' => $sort]);
            $group->fill(['icon' => $icon, 'sort_order' => $sort, 'is_active' => true]);
            $group->setTranslation('title', 'fa', $title);
            $group->save();

            $made[$key] = $group;
        }

        return $made;
    }

    /** @return array<string, PricingTab> */
    protected function tabs(): array
    {
        $rows = [
            'corporate' => [
                'title' => 'سایت شرکتی',
                'tagline' => 'برای کسب‌وکاری که می‌خواهد رسمی و قابل‌اعتماد دیده شود.',
                'description' => 'یک سایت شرکتی کارش این است که در سی ثانیه‌ی اول به بازدیدکننده بگوید شما چه‌کاره‌اید، چه کرده‌اید و چطور می‌شود به شما وصل شد. پکیج پایه همین را کامل پوشش می‌دهد و بقیه‌ی موارد را می‌توانید بسته به نیازتان اضافه کنید.',
                'base_price' => 18000000,
                'base_note' => 'طراحی اختصاصی، صفحات معرفی و خدمات، فرم تماس، نصب روی هاست و یک سال دامنه.',
                'icon' => 'building',
                'popular' => true,
                'sort' => 1,
            ],
            'shop' => [
                'title' => 'فروشگاه اینترنتی',
                'tagline' => 'از سبد خرید تا درگاه بانکی و پیگیری سفارش.',
                'description' => 'فروشگاه، سایتی است که باید پول بگیرد؛ بنابراین سبد خرید، درگاه پرداخت و مدیریت سفارش جزو پایه‌اند و آپشن حساب نمی‌شوند. چیزی که واقعا تفاوت ایجاد می‌کند، ابزارهای فروش است: تخفیف، پیامک، مقایسه و باشگاه مشتریان.',
                'base_price' => 35000000,
                'base_note' => 'مدیریت محصول و دسته‌بندی، سبد خرید، یک درگاه پرداخت، پنل سفارش‌ها و پنل کاربری خریدار.',
                'icon' => 'cart',
                'popular' => false,
                'sort' => 2,
            ],
            'crm' => [
                'title' => 'سامانه CRM',
                'tagline' => 'مدیریت مشتری، سرنخ فروش و کارهای تیم در یک جا.',
                'description' => 'CRM برخلاف سایت، ابزار کار روزانه‌ی تیم شماست. بنابراین بیشترین هزینه صرف منطق کار می‌شود، نه ظاهر. پکیج پایه هسته‌ی مشتری و کاربر را می‌دهد و ماژول‌ها را متناسب با فرایند خودتان انتخاب می‌کنید.',
                'base_price' => 55000000,
                'base_note' => 'مدیریت مشتریان، کاربران و سطوح دسترسی، داشبورد پایه و جست‌وجوی پیشرفته.',
                'icon' => 'users',
                'popular' => false,
                'sort' => 3,
            ],
            'lms' => [
                'title' => 'سامانه آموزش (LMS)',
                'tagline' => 'دوره، ویدیو، آزمون و مدرک — همه آنلاین.',
                'description' => 'یک سامانه‌ی آموزشی سه چیز را باید درست انجام دهد: محتوا را امن نگه دارد، پیشرفت دانشجو را ثبت کند و فروش دوره را ساده کند. پکیج پایه ساختار دوره و دانشجو را می‌سازد و بقیه بستگی به مدل آموزشی شما دارد.',
                'base_price' => 48000000,
                'base_note' => 'ساختار دوره و جلسه، ثبت‌نام دانشجو، پخش ویدیو و پنل دانشجو.',
                'icon' => 'academic',
                'popular' => false,
                'sort' => 4,
            ],
            'personal' => [
                'title' => 'سایت شخصی و نمونه‌کار',
                'tagline' => 'ساده، سریع و متمرکز روی اینکه شما چه کرده‌اید.',
                'description' => 'سایت شخصی نباید شلوغ باشد. هدفش این است که کارهایتان را نشان بدهد و راه ارتباط را باز بگذارد. سبک‌ترین و کم‌هزینه‌ترین گزینه است و معمولا خیلی زود بالا می‌آید.',
                'base_price' => 9000000,
                'base_note' => 'طراحی تک‌صفحه‌ای یا چندصفحه‌ای، بخش نمونه‌کار، رزومه و فرم تماس.',
                'icon' => 'user',
                'popular' => false,
                'sort' => 5,
            ],
        ];

        $made = [];

        foreach ($rows as $slug => $row) {
            $tab = PricingTab::firstOrNew(['slug' => $slug]);
            $tab->fill([
                'slug' => $slug,
                'icon' => $row['icon'],
                'base_price' => $row['base_price'],
                'is_popular' => $row['popular'],
                'is_active' => true,
                'sort_order' => $row['sort'],
            ]);
            $tab->setTranslation('title', 'fa', $row['title']);
            $tab->setTranslation('tagline', 'fa', $row['tagline']);
            $tab->setTranslation('description', 'fa', $row['description']);
            $tab->setTranslation('base_note', 'fa', $row['base_note']);
            $tab->save();

            $made[$slug] = $tab;
        }

        return $made;
    }

    /**
     * Modules shown under every tab — the "shared" list.
     *
     * @param  array<string, PricingFeatureGroup>  $groups
     */
    protected function globalFeatures(array $groups): void
    {
        $rows = [
            // [group, title, description, price, type, included, default-checked]
            [$groups['core'], 'هاست و راه‌اندازی اولیه', 'نصب روی سرور، تنظیم دامنه و گواهی SSL.', 0, 'fixed', true, false],
            [$groups['core'], 'طراحی واکنش‌گرا (موبایل و تبلت)', 'سایت روی هر اندازه صفحه‌ای درست دیده می‌شود.', 0, 'fixed', true, false],
            [$groups['design'], 'طراحی اختصاصی (بدون قالب آماده)', 'ظاهر از صفر برای برند شما، نه یک قالب خریداری‌شده.', 0, 'fixed', true, false],

            [$groups['core'], 'چندزبانه', 'افزودن هر زبان اضافه، همراه راست‌به‌چپ یا چپ‌به‌راست.', 6000000, 'fixed', false, false],
            [$groups['core'], 'نسخه‌ی PWA (نصب روی گوشی)', 'سایت مثل اپلیکیشن روی صفحه‌ی اصلی گوشی نصب می‌شود.', 7000000, 'fixed', false, false],

            [$groups['design'], 'طراحی لوگو و هویت بصری', 'لوگو، پالت رنگ و فونت اختصاصی برند.', 8000000, 'fixed', false, false],
            [$groups['design'], 'حالت شب (دارک مود)', 'تم تیره‌ی کامل با حفظ خوانایی.', 3500000, 'fixed', false, false],
            [$groups['design'], 'انیمیشن و افکت‌های تعاملی', 'حرکت‌های ظریف هنگام اسکرول و تعامل.', 4000000, 'fixed', false, false],

            [$groups['content'], 'وبلاگ و بخش مقالات', 'دسته‌بندی، برچسب، جست‌وجو و صفحه‌بندی.', 6500000, 'fixed', false, false],
            [$groups['content'], 'گالری تصاویر و ویدیو', 'نمایش رسانه با لایت‌باکس و بارگذاری تنبل.', 3000000, 'fixed', false, false],
            [$groups['content'], 'ورود اطلاعات اولیه توسط ما', 'محتوای شما را خودمان وارد و مرتب می‌کنیم.', 4500000, 'fixed', false, false],

            [$groups['seo'], 'سئوی فنی پایه', 'متا تگ، نقشه‌ی سایت، ساختار داده و سرعت.', 4000000, 'fixed', false, false],
            [$groups['seo'], 'اتصال به Google Analytics و Search Console', 'گزارش بازدید و وضعیت ایندکس.', 0, 'free', false, false],
            [$groups['seo'], 'بهینه‌سازی سرعت پیشرفته', 'فشرده‌سازی، کش و بهینه‌سازی تصاویر تا نمره‌ی بالای ۹۰.', 5500000, 'fixed', false, false],

            [$groups['security'], 'گواهی SSL و اتصال امن', 'اجباری است و همیشه فعال.', 0, 'fixed', true, false],
            [$groups['security'], 'پشتیبان‌گیری خودکار روزانه', 'نسخه‌ی پشتیبان روی فضای جدا با امکان بازگردانی.', 3500000, 'fixed', false, false],
            [$groups['security'], 'ورود دومرحله‌ای مدیران', 'کد یک‌بارمصرف هنگام ورود به پنل.', 3000000, 'fixed', false, false],

            [$groups['support'], 'آموزش کار با پنل', 'جلسه‌ی آنلاین به‌همراه ویدیوی ضبط‌شده.', 0, 'fixed', true, false],
            [$groups['support'], 'پشتیبانی و به‌روزرسانی یک‌ساله', 'رفع اشکال، به‌روزرسانی امنیتی و تغییرات جزئی.', 9000000, 'fixed', false, false],
            [$groups['support'], 'قرارداد نگهداری ماهانه', 'تغییرات محتوایی و فنی مستمر.', 2500000, 'from', false, false],
        ];

        $sort = 0;

        foreach ($rows as [$group, $title, $desc, $price, $type, $included, $checked]) {
            $this->feature($group, $title, $desc, $price, $type, $included, $checked, true, $sort += 10);
        }
    }

    /**
     * Modules specific to one or more tabs.
     *
     * @param  array<string, PricingFeatureGroup>  $groups
     * @param  array<string, PricingTab>  $tabs
     */
    protected function tabFeatures(array $groups, array $tabs): void
    {
        $rows = [
            // [tab slugs, group, title, description, price, type, included, default-checked]

            // ── Corporate ────────────────────────────────────────────────
            [['corporate'], $groups['content'], 'صفحه‌ی خدمات با جزئیات', 'هر خدمت صفحه‌ی مستقل خودش را دارد.', 3500000, 'fixed', false, false],
            [['corporate'], $groups['content'], 'نمونه‌کار و پروژه‌ها', 'نمایش پروژه‌ها با گالری و توضیح.', 4000000, 'fixed', false, false],
            [['corporate'], $groups['content'], 'صفحه‌ی تیم و کارکنان', 'معرفی اعضا با عکس و شبکه‌های اجتماعی.', 2500000, 'fixed', false, false],
            [['corporate'], $groups['content'], 'بخش استخدام و فرم رزومه', 'دریافت رزومه و مدیریت درخواست‌ها در پنل.', 5000000, 'fixed', false, false],
            [['corporate'], $groups['sales'], 'فرم استعلام قیمت', 'دریافت درخواست قیمت با پیگیری در پنل.', 3500000, 'fixed', false, false],
            [['corporate'], $groups['content'], 'نماد اعتماد الکترونیکی', 'آماده‌سازی مدارک و پیگیری تا دریافت نماد.', 4500000, 'fixed', false, false],

            // ── Shop ─────────────────────────────────────────────────────
            [['shop'], $groups['sales'], 'درگاه پرداخت اضافه', 'هر درگاه بانکی بیشتر از درگاه اول.', 3000000, 'fixed', false, false],
            [['shop'], $groups['sales'], 'کد تخفیف و کمپین فروش', 'تخفیف درصدی، مبلغی، محدود به زمان یا محصول.', 4500000, 'fixed', false, false],
            [['shop'], $groups['sales'], 'محاسبه‌ی خودکار هزینه‌ی ارسال', 'اتصال به پست و تیپاکس بر اساس وزن و مقصد.', 6000000, 'fixed', false, false],
            [['shop'], $groups['sales'], 'باشگاه مشتریان و امتیاز', 'امتیاز خرید، سطح‌بندی و تخفیف وفاداری.', 9500000, 'fixed', false, false],
            [['shop'], $groups['sales'], 'مقایسه‌ی محصولات و علاقه‌مندی', 'مقایسه‌ی کنار‌هم و لیست علاقه‌مندی‌ها.', 4000000, 'fixed', false, false],
            [['shop'], $groups['sales'], 'نقد و امتیاز خریداران', 'ثبت نظر با تایید مدیر و امتیاز ستاره‌ای.', 3500000, 'fixed', false, false],
            [['shop'], $groups['content'], 'اتصال به انبار و حسابداری', 'همگام‌سازی موجودی و فاکتور با نرم‌افزار حسابداری.', 15000000, 'from', false, false],
            [['shop'], $groups['support'], 'پنل پیامکی سفارش‌ها', 'اطلاع‌رسانی خودکار مراحل سفارش به خریدار.', 4000000, 'fixed', false, false],

            // ── CRM ──────────────────────────────────────────────────────
            [['crm'], $groups['content'], 'مدیریت سرنخ و قیف فروش', 'مراحل فروش به‌صورت کانبان با جابه‌جایی کارت.', 12000000, 'fixed', false, false],
            [['crm'], $groups['content'], 'ثبت تماس‌ها و یادداشت‌ها', 'تاریخچه‌ی کامل هر مشتری در یک صفحه.', 7000000, 'fixed', false, false],
            [['crm'], $groups['content'], 'وظایف و یادآور تیمی', 'تخصیص کار به اعضا با سررسید و اعلان.', 8500000, 'fixed', false, false],
            [['crm'], $groups['sales'], 'پیش‌فاکتور و فاکتور', 'صدور، چاپ و پیگیری وضعیت پرداخت.', 11000000, 'fixed', false, false],
            [['crm'], $groups['seo'], 'گزارش‌های تحلیلی و نمودار', 'عملکرد فروش به تفکیک کاربر، دوره و محصول.', 9000000, 'fixed', false, false],
            [['crm'], $groups['core'], 'اتصال به پیامک و ایمیل انبوه', 'ارسال گروهی بر اساس فیلترهای مشتری.', 6500000, 'fixed', false, false],
            [['crm'], $groups['core'], 'API برای اتصال به سامانه‌های دیگر', 'وب‌سرویس مستند برای نرم‌افزارهای موجود شما.', 14000000, 'from', false, false],

            // ── LMS ──────────────────────────────────────────────────────
            [['lms'], $groups['content'], 'آزمون آنلاین و تصحیح خودکار', 'چندگزینه‌ای، تشریحی و بانک سوال.', 12000000, 'fixed', false, false],
            [['lms'], $groups['content'], 'صدور گواهی پایان دوره', 'گواهی PDF با کد رهگیری و استعلام آنلاین.', 6500000, 'fixed', false, false],
            [['lms'], $groups['content'], 'تکلیف و بازخورد مدرس', 'ارسال تمرین توسط دانشجو و نمره‌دهی مدرس.', 8000000, 'fixed', false, false],
            [['lms'], $groups['security'], 'محافظت از ویدیو در برابر دانلود', 'پخش رمزنگاری‌شده و واترمارک اختصاصی هر کاربر.', 13000000, 'fixed', false, false],
            [['lms'], $groups['content'], 'کلاس آنلاین زنده', 'اتصال به سرویس وبینار و زمان‌بندی کلاس.', 11000000, 'from', false, false],
            [['lms'], $groups['sales'], 'فروش دوره و اشتراک دوره‌ای', 'خرید تکی، پکیجی یا اشتراک ماهانه.', 9500000, 'fixed', false, false],
            [['lms'], $groups['content'], 'پنل مدرس با تسویه‌ی درآمد', 'هر مدرس دوره و درآمد خودش را مدیریت می‌کند.', 14000000, 'fixed', false, false],

            // ── Personal ─────────────────────────────────────────────────
            [['personal'], $groups['content'], 'رزومه‌ی قابل دانلود (PDF)', 'نسخه‌ی چاپی مرتب از رزومه‌ی سایت.', 1500000, 'fixed', false, false],
            [['personal'], $groups['content'], 'بخش خدمات و تعرفه', 'معرفی خدمات شخصی همراه قیمت.', 2500000, 'fixed', false, false],
            [['personal'], $groups['sales'], 'رزرو وقت آنلاین', 'تقویم نوبت‌دهی با تایید و یادآوری پیامکی.', 7500000, 'fixed', false, false],
            [['personal'], $groups['content'], 'خبرنامه‌ی ایمیلی', 'جمع‌آوری ایمیل و ارسال خبرنامه.', 3000000, 'fixed', false, false],

            // ── Shared between a few tabs ────────────────────────────────
            [['shop', 'lms', 'crm'], $groups['core'], 'اپلیکیشن اندروید', 'نسخه‌ی اندروید متصل به همین سامانه.', 28000000, 'from', false, false],
            [['shop', 'lms'], $groups['sales'], 'پرداخت اقساطی و اعتباری', 'اتصال به سرویس‌های پرداخت مرحله‌ای.', 8000000, 'fixed', false, false],
            [['corporate', 'shop', 'personal'], $groups['support'], 'چت آنلاین با پشتیبانی', 'گفتگوی زنده با بازدیدکننده و تاریخچه‌ی پیام.', 5500000, 'fixed', false, false],
            [['corporate', 'crm', 'lms'], $groups['security'], 'گزارش فعالیت کاربران (لاگ)', 'ثبت اینکه چه کسی چه چیزی را تغییر داد.', 5000000, 'fixed', false, false],
        ];

        $sort = 1000;

        foreach ($rows as [$slugs, $group, $title, $desc, $price, $type, $included, $checked]) {
            $feature = $this->feature($group, $title, $desc, $price, $type, $included, $checked, false, $sort += 10);

            $feature->tabs()->sync(collect($slugs)->map(fn ($s) => $tabs[$s]->id)->all());
        }
    }

    protected function feature(
        PricingFeatureGroup $group,
        string $title,
        string $description,
        int $price,
        string $type,
        bool $included,
        bool $checked,
        bool $global,
        int $sort,
    ): PricingFeature {
        // Matched on the Persian title so re-running updates rather than duplicates.
        $feature = PricingFeature::query()->where('title->fa', $title)->first() ?? new PricingFeature();

        $feature->fill([
            'pricing_feature_group_id' => $group->id,
            'price' => $price,
            'price_type' => $type,
            'is_included' => $included,
            'is_default_checked' => $checked,
            'is_global' => $global,
            'is_active' => true,
            'sort_order' => $sort,
        ]);

        $feature->setTranslation('title', 'fa', $title);
        $feature->setTranslation('description', 'fa', $description);
        $feature->save();

        return $feature;
    }
}
