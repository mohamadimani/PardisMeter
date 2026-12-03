<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SocialLink;
use App\Models\Tag;
use App\Models\User;
use App\Support\IranianMobile;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiteSeeder extends Seeder
{
    /** Build a 4-locale array; ur/ps fall back to fa when not provided. */
    private function loc(string $fa, ?string $en = null, ?string $ur = null, ?string $ps = null): array
    {
        return [
            'fa' => $fa,
            'en' => $en ?? $fa,
            'ur' => $ur ?? $fa,
            'ps' => $ps ?? $fa,
        ];
    }

    public function run(): void
    {
        $this->seedAdmin();
        $this->seedSettings();
        $this->seedSocialLinks();

        [$cats, $tags] = $this->seedTaxonomy();
        $this->seedArticles($cats, $tags);
        $pages = $this->seedPages();
        $this->seedMenus($pages);
        $this->seedMessages();

        $this->call(ServicesSeeder::class);

        SiteSettings::flush();
    }

    private function seedAdmin(): void
    {
        $phone = IranianMobile::normalize((string) config('pardis.admin.phone'));
        $password = (string) config('pardis.admin.password');
        $email = (string) config('pardis.admin.email');

        if (! IranianMobile::isValid($phone)) {
            throw new \RuntimeException('شماره مدیرکل را در PARDIS_ADMIN_PHONE با قالب 09xxxxxxxxx وارد کنید.');
        }

        if (mb_strlen($password) < 8) {
            throw new \RuntimeException('رمز مدیرکل باید حداقل ۸ کاراکتر باشد؛ مقدار PARDIS_ADMIN_PASSWORD را در فایل .env تنظیم کنید.');
        }

        // Reuse an existing administrator instead of creating a duplicate account.
        $admin = User::query()->where('phone', $phone)->first()
            ?? User::query()->where('is_super_admin', true)->first()
            ?? User::query()->where('is_admin', true)->orderBy('id')->first()
            ?? User::query()->where('email', $email)->first();

        if (! $admin) {
            $admin = new User(['email' => $email]);
        }

        $admin->forceFill([
            'name' => 'مدیر کل پردیس مترهان',
            'phone' => $phone,
            'password' => Hash::make($password),
            'is_admin' => true,
            'is_super_admin' => true,
        ])->save();
    }

    private function seedSettings(): void
    {
        $t = [
            'site_name' => $this->loc('شرکت نمونه', 'Sample Company', 'نمونہ کمپنی', 'بېلګه شرکت'),
            'site_tagline' => $this->loc('راهکارهای حرفه‌ای برای رشد کسب‌وکار شما', 'Professional solutions to grow your business'),
            'footer_about' => $this->loc('ما با ارائه خدمات باکیفیت و مشاوره تخصصی، همراه شما در مسیر موفقیت هستیم.', 'We help your business grow with quality services and expert consulting.'),
            'copyright_text' => $this->loc('© ' . date('Y') . ' شرکت نمونه. تمامی حقوق محفوظ است.', '© ' . date('Y') . ' Sample Company. All rights reserved.'),
            'contact_address' => $this->loc('تهران، خیابان ولیعصر، پلاک ۱۰۰', 'Tehran, Valiasr St, No. 100'),
            'working_hours' => $this->loc('شنبه تا چهارشنبه، ۹ تا ۱۷', 'Sat–Wed, 9am–5pm'),
            'default_meta_title' => $this->loc('شرکت نمونه | راهکارهای حرفه‌ای کسب‌وکار', 'Sample Company | Professional Business Solutions'),
            'default_meta_description' => $this->loc('ارائه خدمات تخصصی و مشاوره برای رشد کسب‌وکار شما.', 'Expert services and consulting to grow your business.'),
            'site_keywords' => $this->loc('شرکت، خدمات، مشاوره، کسب‌وکار', 'company, services, consulting, business'),
        ];
        foreach ($t as $key => $value) {
            SiteSettings::set($key, $value, 'general', true);
        }

        $plain = [
            'contact_phone' => '02112345678',
            'contact_email' => 'info@example.com',
            'contact_whatsapp' => '989121234567',
        ];
        foreach ($plain as $key => $value) {
            SiteSettings::set($key, $value, 'contact', false);
        }
    }

    private function seedSocialLinks(): void
    {
        if (SocialLink::count() > 0) {
            return;
        }

        $links = [
            ['platform' => 'instagram', 'url' => 'https://instagram.com/sample', 'sort_order' => 1],
            ['platform' => 'telegram', 'url' => 'https://t.me/sample', 'sort_order' => 2],
            ['platform' => 'whatsapp', 'url' => 'https://wa.me/989121234567', 'sort_order' => 3],
            ['platform' => 'linkedin', 'url' => 'https://linkedin.com/company/sample', 'sort_order' => 4],
            ['platform' => 'aparat', 'url' => 'https://aparat.com/sample', 'sort_order' => 5],
        ];
        foreach ($links as $l) {
            SocialLink::create($l + ['is_active' => true]);
        }
    }

    /** @return array{0: array<string,Category>, 1: array<int,Tag>} */
    private function seedTaxonomy(): array
    {
        $cats = [];
        if (Category::count() === 0) {
            $definitions = [
                'news' => $this->loc('اخبار شرکت', 'Company News'),
                'guides' => $this->loc('راهنماها', 'Guides'),
                'tech' => $this->loc('فناوری', 'Technology'),
            ];
            $order = 1;
            foreach ($definitions as $key => $name) {
                $cats[$key] = Category::create([
                    'type' => 'article',
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $order++,
                ]);
            }
        } else {
            $cats['news'] = Category::query()->type('article')->first();
        }

        $tags = [];
        if (Tag::count() === 0) {
            foreach (
                [
                    $this->loc('آموزش', 'Tutorial'),
                    $this->loc('کسب‌وکار', 'Business'),
                    $this->loc('نوآوری', 'Innovation'),
                ] as $name
            ) {
                $tags[] = Tag::create(['type' => 'article', 'name' => $name]);
            }
        }

        return [$cats, $tags];
    }

    /** @param array<string,Category> $cats */
    private function seedArticles(array $cats, array $tags): void
    {
        if (Article::count() > 0) {
            return;
        }

        $admin = User::where('is_admin', true)->first();
        $catList = array_values($cats);

        $bodyFa = '<p>این یک متن نمونه برای مقاله است. در این بخش می‌توانید محتوای کامل مقاله را قرار دهید. محتوای باکیفیت و ساختارمند به بهبود سئوی سایت کمک می‌کند.</p>'
            . '<h2>سرفصل نمونه</h2>'
            . '<p>استفاده درست از تگ‌های عنوان (H2 و H3)، پاراگراف‌های خوانا و تصاویر با متن جایگزین مناسب، تجربه کاربری و رتبه‌بندی در موتورهای جستجو را بهبود می‌بخشد.</p>'
            . '<ul><li>نکته اول</li><li>نکته دوم</li><li>نکته سوم</li></ul>';

        $bodyEn = '<p>This is sample article content. Here you can place the full body of your article. Well-structured, high-quality content improves your search engine ranking.</p>'
            . '<h2>Sample heading</h2>'
            . '<p>Correct use of heading tags (H2 and H3), readable paragraphs and images with proper alt text improves both user experience and SEO.</p>'
            . '<ul><li>First point</li><li>Second point</li><li>Third point</li></ul>';

        $titles = [
            $this->loc('راهنمای کامل شروع یک کسب‌وکار موفق', 'A Complete Guide to Starting a Successful Business'),
            $this->loc('۱۰ نکته کلیدی برای بهبود بهره‌وری تیم', '10 Key Tips to Improve Team Productivity'),
            $this->loc('چگونه از فناوری برای رشد استفاده کنیم؟', 'How to Use Technology for Growth'),
            $this->loc('اهمیت تجربه کاربری در موفقیت محصول', 'The Importance of UX in Product Success'),
            $this->loc('اصول بازاریابی دیجیتال برای کسب‌وکارهای کوچک', 'Digital Marketing Principles for Small Businesses'),
            $this->loc('روندهای نوظهور در دنیای فناوری', 'Emerging Trends in the Tech World'),
        ];

        foreach ($titles as $i => $title) {
            $article = Article::create([
                'category_id' => $catList[$i % max(1, count($catList))]->id ?? null,
                'user_id' => $admin?->id,
                'title' => $title,
                'excerpt' => $this->loc('خلاصه‌ای کوتاه از مقاله که در فهرست‌ها و نتایج جستجو نمایش داده می‌شود.', 'A short summary shown in lists and search results.'),
                'body' => $this->loc($bodyFa, $bodyEn),
                'is_published' => true,
                'is_featured' => $i < 2,
                'published_at' => now()->subDays(($i + 1) * 2),
            ]);

            if ($tags) {
                $article->tags()->sync(collect($tags)->random(min(2, count($tags)))->pluck('id'));
            }
        }
    }

    /** @return array<string,Page> */
    private function seedPages(): array
    {
        $pages = [];

        $pages['about'] = Page::firstOrCreate(
            ['template' => 'about'],
            [
                'title' => $this->loc('درباره ما', 'About Us', 'ہمارے بارے میں', 'زموږ په اړه'),
                'excerpt' => $this->loc('با ما و ارزش‌هایمان بیشتر آشنا شوید.', 'Get to know us and our values.'),
                'body' => $this->loc(
                    '<p>شرکت نمونه با هدف ارائه خدمات باکیفیت و راهکارهای نوآورانه تأسیس شده است. تیم ما متشکل از متخصصان مجرب است که با تعهد کامل در کنار شما هستند.</p><h2>ماموریت ما</h2><p>ما به دنبال ایجاد ارزش پایدار برای مشتریان و جامعه هستیم.</p>',
                    '<p>Sample Company was founded to deliver quality services and innovative solutions. Our team of experienced professionals is committed to your success.</p>'
                ),
                'is_published' => true,
                'sort_order' => 1,
            ],
        );

        if (! Page::where('template', 'default')->exists()) {
            $pages['privacy'] = Page::create([
                'title' => $this->loc('حریم خصوصی', 'Privacy Policy'),
                'body' => $this->loc('<p>این صفحه سیاست حریم خصوصی سایت را توضیح می‌دهد.</p>', '<p>This page describes the site privacy policy.</p>'),
                'template' => 'default',
                'is_published' => true,
                'sort_order' => 2,
            ]);
        }

        return $pages;
    }

    /** @param array<string,Page> $pages */
    private function seedMenus(array $pages): void
    {
        $header = Menu::firstOrCreate(['key' => 'header'], ['name' => 'منوی اصلی']);
        $footer = Menu::firstOrCreate(['key' => 'footer'], ['name' => 'منوی فوتر']);

        if ($header->items()->count() === 0) {
            $items = [
                ['label' => $this->loc('خانه', 'Home', 'ہوم', 'کور'), 'link_type' => 'home'],
                ['label' => $this->loc('درباره ما', 'About', 'بارے میں', 'اړه'), 'link_type' => 'page', 'link_value' => (string) ($pages['about']->id ?? '')],
                ['label' => $this->loc('مقالات', 'Articles', 'مضامین', 'مقالې'), 'link_type' => 'articles'],
                ['label' => $this->loc('تماس با ما', 'Contact', 'رابطہ', 'اړیکه'), 'link_type' => 'contact'],
            ];
            foreach ($items as $i => $item) {
                MenuItem::create($item + ['menu_id' => $header->id, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }

        if ($footer->items()->count() === 0) {
            $items = [
                ['label' => $this->loc('خانه', 'Home'), 'link_type' => 'home'],
                ['label' => $this->loc('مقالات', 'Articles'), 'link_type' => 'articles'],
                ['label' => $this->loc('درباره ما', 'About'), 'link_type' => 'page', 'link_value' => (string) ($pages['about']->id ?? '')],
                ['label' => $this->loc('تماس با ما', 'Contact'), 'link_type' => 'contact'],
            ];
            foreach ($items as $i => $item) {
                MenuItem::create($item + ['menu_id' => $footer->id, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }
    }

    private function seedMessages(): void
    {
        if (ContactMessage::count() > 0) {
            return;
        }

        ContactMessage::create([
            'name' => 'علی رضایی',
            'email' => 'ali@example.com',
            'phone' => '09120000000',
            'subject' => 'درخواست همکاری',
            'message' => 'سلام، مایل به همکاری با مجموعه شما هستم.',
            'locale' => 'fa',
            'is_read' => false,
        ]);
        ContactMessage::create([
            'name' => 'سارا محمدی',
            'email' => 'sara@example.com',
            'subject' => 'سوال درباره خدمات',
            'message' => 'لطفاً اطلاعات بیشتری درباره خدمات ارسال کنید.',
            'locale' => 'fa',
            'is_read' => true,
            'read_at' => now(),
        ]);
    }
}
