<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

class PardisBrandCleanupSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedBrandSettings();
        $this->removeKnownDemoRecords();
        $about = $this->ensureAboutPage();
        $this->disablePlaceholderPrivacyPage();
        $this->updateMenus($about);

        SiteSettings::flush();
    }

    private function localeMap(string $fa, string $en): array
    {
        return ['fa' => $fa, 'en' => $en, 'ar' => $fa];
    }

    private function seedBrandSettings(): void
    {
        // Keep only the three languages currently offered by Pardis Meter.
        SiteSettings::set('active_locales', ['fa', 'en', 'ar'], 'general', false);

        // The product name is explicit and should always be exactly this.
        SiteSettings::set('site_name', $this->localeMap('پردیس متر', 'Pardis Meter'), 'general', true);

        $defaults = [
            'site_tagline' => [
                $this->localeMap('شناخت و پیگیری فرصت‌های سرمایه‌گذاری ملکی', 'Explore and follow real estate investment opportunities'),
                'general',
            ],
            'site_intro' => [
                $this->localeMap(
                    'پردیس متر در حال آماده‌سازی بستری برای معرفی پروژه‌های ملکی، دسترسی به اطلاعات هر پروژه و پیگیری منظم مراحل آن است.',
                    'Pardis Meter is preparing a platform to present property projects, provide project information, and support structured progress tracking.'
                ),
                'general',
            ],
            'footer_about' => [
                $this->localeMap(
                    'پردیس متر در حال آماده‌سازی بستری برای معرفی و پیگیری فرصت‌های سرمایه‌گذاری ملکی است. جزئیات هر فرصت پس از تکمیل بررسی‌ها و اسناد منتشر خواهد شد.',
                    'Pardis Meter is preparing a platform to present and follow real estate investment opportunities. Details will be published after the relevant reviews and documentation are complete.'
                ),
                'general',
            ],
            'copyright_text' => [
                $this->localeMap('© ' . date('Y') . ' پردیس متر. تمامی حقوق محفوظ است.', '© ' . date('Y') . ' Pardis Meter. All rights reserved.'),
                'general',
            ],
            'default_meta_title' => [
                $this->localeMap('پردیس متر | فرصت‌های سرمایه‌گذاری ملکی', 'Pardis Meter | Real Estate Investment Opportunities'),
                'seo',
            ],
            'default_meta_description' => [
                $this->localeMap(
                    'پردیس متر؛ بستری در حال آماده‌سازی برای معرفی پروژه‌های ملکی و پیگیری اطلاعات و مراحل آن‌ها.',
                    'Pardis Meter is preparing a platform for presenting property projects and following their information and progress.'
                ),
                'seo',
            ],
            'site_keywords' => [
                $this->localeMap('پردیس متر، سرمایه‌گذاری ملکی، پروژه ملکی، توسعه املاک', 'Pardis Meter, real estate investment, property projects, property development'),
                'seo',
            ],
        ];

        foreach ($defaults as $key => [$value, $group]) {
            $existing = Setting::query()->where('key', $key)->first();
            if (! $existing || $this->isLegacyPlaceholder($existing->value)) {
                SiteSettings::set($key, $value, $group, true);
            }
        }

        $placeholderContacts = [
            'contact_address' => ['تهران، خیابان ولیعصر، پلاک ۱۰۰', 'Tehran, Valiasr St, No. 100'],
            'working_hours' => ['شنبه تا چهارشنبه، ۹ تا ۱۷', 'Sat–Wed, 9am–5pm'],
            'contact_phone' => ['02112345678'],
            'contact_email' => ['info@example.com'],
            'contact_whatsapp' => ['989121234567'],
        ];

        foreach ($placeholderContacts as $key => $examples) {
            $current = SiteSettings::get($key, '');
            if (in_array(trim((string) $current), $examples, true)) {
                SiteSettings::set($key, '', 'contact', false);
            }
        }

        // Clear inherited logo references without deleting any stored files.
        // A fresh Pardis Meter logo can be uploaded later from these same fields.
        foreach (['logo', 'favicon'] as $brandKey) {
            if (filled(SiteSettings::get($brandKey, ''))) {
                SiteSettings::set($brandKey, '', 'general', false);
            }
        }
    }

    private function isLegacyPlaceholder(mixed $value): bool
    {
        $text = is_array($value)
            ? implode(' ', array_filter($value, fn ($item) => is_scalar($item)))
            : (string) $value;
        $text = mb_strtolower(trim($text));

        if ($text === '') {
            return true;
        }

        foreach (['شرکت نمونه', 'sample company', 'bamboo', 'بامبو', 'مطب یار', 'matab yar', 'professional solutions to grow', 'sample company |', 'راهکارهای حرفه‌ای برای رشد کسب‌وکار شما', 'ارائه خدمات تخصصی و مشاوره برای رشد کسب‌وکار شما', 'ما با ارائه خدمات باکیفیت و مشاوره تخصصی', 'expert services and consulting to grow your business', 'quality services and expert consulting', 'شرکت، خدمات، مشاوره، کسب‌وکار', 'company, services, consulting, business'] as $needle) {
            if (str_contains($text, mb_strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    private function removeKnownDemoRecords(): void
    {
        Article::query()
            ->where(function ($query) {
                $query->where('body', 'like', '%This is sample article content%')
                    ->orWhere('body', 'like', '%این یک متن نمونه برای مقاله است%');
            })
            ->delete();

        ContactMessage::query()
            ->whereIn('email', ['ali@example.com', 'sara@example.com'])
            ->orWhere('phone', '09120000000')
            ->delete();

        SocialLink::query()->whereIn('url', [
            'https://instagram.com/sample',
            'https://t.me/sample',
            'https://wa.me/989121234567',
            'https://linkedin.com/company/sample',
            'https://aparat.com/sample',
        ])->delete();
    }

    private function ensureAboutPage(): Page
    {
        $page = Page::query()->where('slug->fa', 'about-pardis-meter')->first();
        $faBody = '<p>پردیس متر در حال آماده‌سازی بستری برای معرفی و پیگیری فرصت‌های سرمایه‌گذاری ملکی است.</p><p>اطلاعات هر پروژه، اسناد و مراحل اجرا پس از تکمیل بررسی‌ها و تأییدهای لازم منتشر خواهد شد.</p>';
        $enBody = '<p>Pardis Meter is preparing a platform to present and follow real estate investment opportunities.</p><p>Project information, documents, and progress details will be published after the relevant reviews are complete.</p>';

        if (! $page) {
            $page = Page::create([
                'title' => $this->localeMap('درباره پردیس متر', 'About Pardis Meter'),
                'slug' => $this->localeMap('about-pardis-meter', 'about-pardis-meter'),
                'excerpt' => $this->localeMap('آشنایی با پردیس متر', 'About Pardis Meter'),
                'body' => $this->localeMap($faBody, $enBody),
                'template' => 'default',
                'is_published' => true,
                'sort_order' => 1,
            ]);
        } elseif ($this->isLegacyPlaceholder($page->getTranslations('body'))) {
            $page->title = $this->localeMap('درباره پردیس متر', 'About Pardis Meter');
            $page->excerpt = $this->localeMap('آشنایی با پردیس متر', 'About Pardis Meter');
            $page->body = $this->localeMap($faBody, $enBody);
            $page->featured_image = null;
            $page->og_image = null;
        }

        // Do not render inherited team cards until Pardis Meter has its own verified team content.
        $page->template = 'default';
        $page->is_published = true;
        $page->save();

        // Preserve old pages and their content, but keep them unpublished.
        Page::query()
            ->where('template', 'about')
            ->where('id', '!=', $page->id)
            ->update(['is_published' => false]);

        return $page;
    }

    private function disablePlaceholderPrivacyPage(): void
    {
        $page = Page::query()->where('template', 'default')->first();
        if (! $page) {
            return;
        }

        $body = $page->getTranslations('body');
        $text = mb_strtolower(json_encode($body, JSON_UNESCAPED_UNICODE) ?: '');
        if (str_contains($text, 'this page describes the site privacy policy')
            || str_contains($text, 'سیاست حریم خصوصی سایت را توضیح می‌دهد')) {
            $page->is_published = false;
            $page->save();
        }
    }

    private function updateMenus(Page $about): void
    {
        $header = Menu::firstOrCreate(['key' => 'header'], ['name' => 'منوی اصلی پردیس متر']);
        $footer = Menu::firstOrCreate(['key' => 'footer'], ['name' => 'منوی پایانی پردیس متر']);

        $header->update(['name' => 'منوی اصلی پردیس متر']);
        $footer->update(['name' => 'منوی پایانی پردیس متر']);

        MenuItem::query()
            ->where(function ($query) {
                $query->where('link_type', 'pricing')
                    ->orWhere(function ($sub) {
                        $sub->where('link_type', 'route')
                            ->whereIn('link_value', ['pricing', 'quote', 'matabyar', 'services.index', 'services.show', 'festival.show']);
                    })
                    ->orWhere(function ($sub) {
                        $sub->where('link_type', 'url')
                            ->where(function ($url) {
                                $url->where('link_value', 'like', '%/pricing%')
                                    ->orWhere('link_value', 'like', '%/quote%')
                                    ->orWhere('link_value', 'like', '%/matabyar%')
                                    ->orWhere('link_value', 'like', '%/services%')
                                    ->orWhere('link_value', 'like', '%/offer/%');
                            });
                    });
            })
            ->update(['is_active' => false]);

        // Start with a clean visible menu while retaining all historical rows.
        MenuItem::query()
            ->whereIn('menu_id', [$header->id, $footer->id])
            ->whereNull('parent_id')
            ->update(['is_active' => false]);

        $items = [
            [$header, 'home', null, ['fa' => 'خانه', 'en' => 'Home'], 1],
            [$header, 'projects', null, ['fa' => 'پروژه‌های ملکی', 'en' => 'Properties', 'ar' => 'المشاريع العقارية'], 2],
            [$header, 'page', (string) $about->id, ['fa' => 'درباره پردیس متر', 'en' => 'About Pardis Meter'], 4],
            [$header, 'contact', null, ['fa' => 'تماس با ما', 'en' => 'Contact'], 5],
            [$footer, 'home', null, ['fa' => 'خانه', 'en' => 'Home'], 1],
            [$footer, 'projects', null, ['fa' => 'فرصت‌های سرمایه‌گذاری', 'en' => 'Opportunities'], 2],
            [$footer, 'page', (string) $about->id, ['fa' => 'درباره پردیس متر', 'en' => 'About Pardis Meter'], 3],
            [$footer, 'contact', null, ['fa' => 'تماس با ما', 'en' => 'Contact'], 5],
        ];

        foreach ($items as [$menu, $type, $value, $label, $sort]) {
            $query = MenuItem::query()
                ->where('menu_id', $menu->id)
                ->whereNull('parent_id')
                ->where('link_type', $type);
            $value === null ? $query->whereNull('link_value') : $query->where('link_value', $value);

            $item = $query->first() ?? new MenuItem([
                'menu_id' => $menu->id,
                'parent_id' => null,
                'link_type' => $type,
                'link_value' => $value,
            ]);

            $item->fill([
                'label' => $label,
                'target' => '_self',
                'is_active' => true,
                'sort_order' => $sort,
            ])->save();
        }
    }
}
