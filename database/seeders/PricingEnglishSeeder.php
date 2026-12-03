<?php

namespace Database\Seeders;

use App\Models\PricingFeature;
use App\Models\PricingFeatureGroup;
use App\Models\PricingTab;
use Illuminate\Database\Seeder;

/**
 * English translations for the pricing catalogue.
 *
 * Writes ONLY the `en` key of each translatable field. Persian text, prices,
 * tab membership and every flag are left exactly as they are — setTranslation()
 * merges into the existing JSON map rather than replacing it, so re-running this
 * cannot disturb the Persian side or revert a price edited in the panel.
 *
 * Rows are matched on their Persian title, which is the stable identifier the
 * other pricing seeders use too. A row that has been renamed in the panel is
 * reported and skipped rather than guessed at.
 */
class PricingEnglishSeeder extends Seeder
{
    public function run(): void
    {
        $this->tabs();
        $this->groups();
        $this->features();
    }

    protected function tabs(): void
    {
        $rows = [
            'corporate' => [
                'Corporate website',
                'For a business that wants to look established and be taken seriously.',
                'A corporate site has one job: to tell a visitor in the first thirty seconds who you are, what you have done, and how to reach you. The base package covers exactly that, and you add the rest according to what your business actually needs.',
                'Bespoke design, company and service pages, a contact form, hosting setup and one year of domain registration.',
            ],
            'shop' => [
                'Online store',
                'From the cart to the payment gateway and order tracking.',
                'A shop is a site that has to take money, so the cart, the gateway and order management are part of the base rather than optional extras. What actually moves the needle is the selling tools: discounts, SMS, comparison and loyalty.',
                'Product and category management, shopping cart, one payment gateway, an order dashboard and a customer account area.',
            ],
            'crm' => [
                'CRM system',
                'Customers, sales leads and your team\'s work, all in one place.',
                'Unlike a website, a CRM is a tool your team uses every day. Most of the cost therefore goes into the logic of the work, not the appearance. The base package gives you the customer and user core, and you pick the modules that match how you actually operate.',
                'Customer management, users and permission levels, a basic dashboard and advanced search.',
            ],
            'lms' => [
                'Learning platform (LMS)',
                'Courses, video, quizzes and certificates — all online.',
                'A learning platform has to do three things well: keep the content safe, record each student\'s progress, and make selling a course straightforward. The base package builds the course and student structure; the rest depends on how you teach.',
                'Course and lesson structure, student enrolment, video playback and a student dashboard.',
            ],
            'personal' => [
                'Personal & portfolio site',
                'Simple, fast, and focused on the work you have done.',
                'A personal site should not be busy. Its job is to show your work and keep a line open. It is the lightest and least expensive option here, and it usually goes live quickly.',
                'Single-page or multi-page design, a portfolio section, a CV and a contact form.',
            ],
        ];

        foreach ($rows as $slug => [$title, $tagline, $description, $baseNote]) {
            $tab = PricingTab::query()->where('slug', $slug)->first();

            if (! $tab) {
                $this->command?->warn("tab not found: {$slug}");
                continue;
            }

            $tab->setTranslation('title', 'en', $title);
            $tab->setTranslation('tagline', 'en', $tagline);
            $tab->setTranslation('description', 'en', $description);
            $tab->setTranslation('base_note', 'en', $baseNote);
            $tab->save();
        }

        $this->command?->info('tabs: ' . count($rows) . ' translated');
    }

    protected function groups(): void
    {
        $rows = [
            'هسته و زیرساخت' => 'Core & infrastructure',
            'طراحی و ظاهر' => 'Design & appearance',
            'محتوا و مدیریت' => 'Content & management',
            'فروش و پرداخت' => 'Sales & payments',
            'سئو و تحلیل' => 'SEO & analytics',
            'امنیت و پشتیبان‌گیری' => 'Security & backups',
            'پشتیبانی و آموزش' => 'Support & training',
        ];

        $done = 0;

        foreach ($rows as $fa => $en) {
            $group = PricingFeatureGroup::query()->where('title->fa', $fa)->first();

            if (! $group) {
                $this->command?->warn("group not found: {$fa}");
                continue;
            }

            $group->setTranslation('title', 'en', $en);
            $group->save();
            $done++;
        }

        $this->command?->info("groups: {$done} translated");
    }

    protected function features(): void
    {
        $done = 0;
        $missing = [];

        foreach ($this->featureTranslations() as $fa => [$title, $description]) {
            $feature = PricingFeature::query()->where('title->fa', $fa)->first();

            if (! $feature) {
                $missing[] = $fa;
                continue;
            }

            $feature->setTranslation('title', 'en', $title);
            $feature->setTranslation('description', 'en', $description);
            $feature->save();
            $done++;
        }

        $this->command?->info("features: {$done} translated");

        foreach ($missing as $fa) {
            $this->command?->warn("feature not found: {$fa}");
        }

        $untranslated = PricingFeature::all()
            ->filter(fn (PricingFeature $f) => blank($f->getTranslation('title', 'en', false)));

        foreach ($untranslated as $f) {
            $this->command?->warn('still without English: ' . $f->getTranslation('title', 'fa', false));
        }
    }

    /** @return array<string, array{0:string,1:string}> Persian title => [English title, English description] */
    protected function featureTranslations(): array
    {
        return [
            // ── Global ───────────────────────────────────────────────────
            'هاست و راه‌اندازی اولیه' => ['Hosting & initial setup', 'Server installation, domain configuration and an SSL certificate.'],
            'طراحی واکنش‌گرا (موبایل و تبلت)' => ['Responsive design (mobile & tablet)', 'The site reads correctly at any screen size.'],
            'طراحی اختصاصی (بدون قالب آماده)' => ['Bespoke design (no off-the-shelf theme)', 'Built from scratch for your brand, not a purchased template.'],
            'چندزبانه' => ['Multilingual', 'Each additional language, including right-to-left or left-to-right layout.'],
            'نسخه‌ی PWA (نصب روی گوشی)' => ['PWA version (installable on a phone)', 'The site installs to the home screen and behaves like an app.'],
            'طراحی لوگو و هویت بصری' => ['Logo & visual identity', 'A logo, colour palette and typeface for your brand.'],
            'حالت شب (دارک مود)' => ['Dark mode', 'A full dark theme that stays readable.'],
            'انیمیشن و افکت‌های تعاملی' => ['Animation & interactive effects', 'Subtle motion on scroll and interaction.'],
            'وبلاگ و بخش مقالات' => ['Blog & articles section', 'Categories, tags, search and pagination.'],
            'گالری تصاویر و ویدیو' => ['Image & video gallery', 'Media display with a lightbox and lazy loading.'],
            'ورود اطلاعات اولیه توسط ما' => ['We enter your initial content', 'We load and organise your content for you.'],
            'سئوی فنی پایه' => ['Technical SEO basics', 'Meta tags, sitemap, structured data and page speed.'],
            'اتصال به Google Analytics و Search Console' => ['Google Analytics & Search Console', 'Traffic reporting and indexing status.'],
            'بهینه‌سازی سرعت پیشرفته' => ['Advanced speed optimisation', 'Compression, caching and image optimisation, targeting a score above 90.'],
            'گواهی SSL و اتصال امن' => ['SSL certificate & secure connection', 'Mandatory, and always enabled.'],
            'پشتیبان‌گیری خودکار روزانه' => ['Automatic daily backups', 'Backups to separate storage, with restore.'],
            'ورود دومرحله‌ای مدیران' => ['Two-factor admin login', 'A one-time code when signing in to the panel.'],
            'آموزش کار با پنل' => ['Panel training', 'A live online session plus a recorded walkthrough.'],
            'پشتیبانی و به‌روزرسانی یک‌ساله' => ['One year of support & updates', 'Bug fixes, security updates and minor changes.'],
            'قرارداد نگهداری ماهانه' => ['Monthly maintenance contract', 'Ongoing content and technical changes.'],

            // ── Corporate ────────────────────────────────────────────────
            'صفحه‌ی خدمات با جزئیات' => ['Detailed services pages', 'Each service gets its own page.'],
            'نمونه‌کار و پروژه‌ها' => ['Portfolio & projects', 'Project showcase with gallery and description.'],
            'صفحه‌ی تیم و کارکنان' => ['Team page', 'Introduce your people with photos and social links.'],
            'بخش استخدام و فرم رزومه' => ['Careers section & CV form', 'Receive applications and manage them in the panel.'],
            'فرم استعلام قیمت' => ['Quote request form', 'Collect price enquiries and track them in the panel.'],
            'نماد اعتماد الکترونیکی' => ['E-trust certification (Enamad)', 'Document preparation and follow-up until the badge is issued.'],

            // ── Shop ─────────────────────────────────────────────────────
            'درگاه پرداخت اضافه' => ['Additional payment gateway', 'Each bank gateway beyond the first.'],
            'کد تخفیف و کمپین فروش' => ['Discount codes & sales campaigns', 'Percentage or fixed discounts, limited by time or product.'],
            'محاسبه‌ی خودکار هزینه‌ی ارسال' => ['Automatic shipping calculation', 'Carrier integration based on weight and destination.'],
            'باشگاه مشتریان و امتیاز' => ['Loyalty club & points', 'Purchase points, tiers and loyalty discounts.'],
            'مقایسه‌ی محصولات و علاقه‌مندی' => ['Product comparison & wishlist', 'Side-by-side comparison and saved favourites.'],
            'نقد و امتیاز خریداران' => ['Customer reviews & ratings', 'Reviews with admin approval and star ratings.'],
            'اتصال به انبار و حسابداری' => ['Inventory & accounting integration', 'Sync stock and invoices with your accounting software.'],
            'پنل پیامکی سفارش‌ها' => ['Order SMS notifications', 'Automatic updates to the buyer at each order stage.'],

            // ── CRM ──────────────────────────────────────────────────────
            'مدیریت سرنخ و قیف فروش' => ['Lead & sales pipeline management', 'Sales stages as a drag-and-drop kanban board.'],
            'ثبت تماس‌ها و یادداشت‌ها' => ['Call logs & notes', 'The full history of each customer on one page.'],
            'وظایف و یادآور تیمی' => ['Team tasks & reminders', 'Assign work with due dates and notifications.'],
            'پیش‌فاکتور و فاکتور' => ['Quotes & invoices', 'Issue, print and track payment status.'],
            'گزارش‌های تحلیلی و نمودار' => ['Analytics & charts', 'Sales performance by user, period and product.'],
            'اتصال به پیامک و ایمیل انبوه' => ['Bulk SMS & email', 'Send in bulk based on customer filters.'],
            'API برای اتصال به سامانه‌های دیگر' => ['API for external systems', 'A documented web service for your existing software.'],

            // ── LMS ──────────────────────────────────────────────────────
            'آزمون آنلاین و تصحیح خودکار' => ['Online quizzes & auto-marking', 'Multiple choice, written answers and a question bank.'],
            'صدور گواهی پایان دوره' => ['Course completion certificates', 'A PDF certificate with a verification code.'],
            'تکلیف و بازخورد مدرس' => ['Assignments & instructor feedback', 'Students submit work and instructors grade it.'],
            'محافظت از ویدیو در برابر دانلود' => ['Video download protection', 'Encrypted playback with a per-user watermark.'],
            'کلاس آنلاین زنده' => ['Live online classes', 'Webinar service integration and class scheduling.'],
            'فروش دوره و اشتراک دوره‌ای' => ['Course sales & subscriptions', 'Buy individually, as a bundle, or by monthly subscription.'],
            'پنل مدرس با تسویه‌ی درآمد' => ['Instructor panel with payouts', 'Each instructor manages their own courses and earnings.'],

            // ── Personal ─────────────────────────────────────────────────
            'رزومه‌ی قابل دانلود (PDF)' => ['Downloadable CV (PDF)', 'A tidy printable version of the CV on the site.'],
            'بخش خدمات و تعرفه' => ['Services & rates section', 'Present your personal services with prices.'],
            'رزرو وقت آنلاین' => ['Online appointment booking', 'A booking calendar with confirmation and SMS reminders.'],
            'خبرنامه‌ی ایمیلی' => ['Email newsletter', 'Collect addresses and send newsletters.'],

            // ── Shared across a few tabs ─────────────────────────────────
            'اپلیکیشن اندروید' => ['Android app', 'An Android build connected to this same system.'],
            'پرداخت اقساطی و اعتباری' => ['Instalment & credit payments', 'Integration with staged-payment providers.'],
            'چت آنلاین با پشتیبانی' => ['Live chat support', 'Talk to visitors in real time, with message history.'],
            'گزارش فعالیت کاربران (لاگ)' => ['User activity log', 'A record of who changed what.'],

            // ── Second pass ──────────────────────────────────────────────
            'منوی چندسطحی داینامیک' => ['Dynamic multi-level menu', 'A menu up to three levels deep that you build and reorder yourself.'],
            'اسلایدشو مدیریت‌پذیر' => ['Managed slideshow', 'A homepage carousel with images, text and links you control.'],
            'فرم‌ساز سفارشی' => ['Custom form builder', 'Build any form you need — surveys, feedback, applications — with responses collected in the panel.'],
            'اتصال به شبکه‌های اجتماعی' => ['Social media integration', 'Display and link your social accounts, plus share buttons.'],
            'آمار بازدید داخلی' => ['Built-in traffic statistics', 'Today, yesterday and all-time visits, with no external service.'],
            'عضویت و پنل کاربری' => ['Membership & user area', 'Registration, login and a personal area for visitors. (The shop package already includes this.)'],
            'سیستم تیکتینگ پشتیبانی' => ['Support ticketing system', 'Tickets with a reference number, agent assignment and full correspondence history.'],
            'تالار گفتگو (انجمن)' => ['Discussion forum', 'A community Q&A area with topics, threaded replies and moderation.'],
            'جستجوی پیشرفته و فیلتر ترکیبی' => ['Advanced search & combined filters', 'Search several fields at once, filtered by price, category and attributes.'],
            'خروجی اکسل و PDF' => ['Excel & PDF export', 'Export lists and reports, and import data from a spreadsheet.'],
            'نسخه‌ی چاپی صفحات' => ['Printable pages', 'Clean printing without menus or chrome — for invoices, certificates and reports.'],
            'پنل‌های محصول (پرفروش، جدید، مرتبط)' => ['Product panels (best sellers, new, related)', 'Automatic best-selling, most-viewed, newest and related product sections.'],
            'لایک و شمارش بازدید' => ['Likes & view counts', 'A view counter and a like button on each product or project.'],
        ];
    }
}
