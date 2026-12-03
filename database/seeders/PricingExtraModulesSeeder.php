<?php

namespace Database\Seeders;

use App\Models\PricingFeature;
use App\Models\PricingFeatureGroup;
use App\Models\PricingTab;
use Illuminate\Database\Seeder;

/**
 * A second pass of modules, filling gaps found by comparing the catalogue with a
 * competitor's public estimate page (signcompany.ir/baravord.aspx).
 *
 * INSERT ONLY. Unlike PricingSeeder, this never touches a row that already
 * exists — prices in the panel may have been adjusted by hand since, and
 * re-running a seeder that "updates in place" would silently revert them.
 * A module whose Persian title is already present is skipped untouched.
 *
 * Prices follow this catalogue's own scale, not the competitor's; theirs run
 * roughly three to four times higher and reflect a different market and sales
 * model. They are a starting point to edit in the panel, as before.
 */
class PricingExtraModulesSeeder extends Seeder
{
    /** Group sort_order => Persian title, mirroring PricingSeeder::groups(). */
    protected const GROUP_TITLES = [
        1 => 'هسته و زیرساخت',
        2 => 'طراحی و ظاهر',
        3 => 'محتوا و مدیریت',
        4 => 'فروش و پرداخت',
        5 => 'سئو و تحلیل',
        6 => 'امنیت و پشتیبان‌گیری',
        7 => 'پشتیبانی و آموزش',
    ];

    public function run(): void
    {
        $groups = PricingFeatureGroup::all()
            ->mapWithKeys(fn (PricingFeatureGroup $g) => [$g->sort_order => $g]);

        $tabs = PricingTab::all()->keyBy('slug');

        if ($tabs->isEmpty()) {
            $this->command?->error('هیچ تبی وجود ندارد. اول PricingSeeder را اجرا کنید:');
            $this->command?->error('  php artisan db:seed --class=PricingSeeder');

            return;
        }

        // sort_order starts well past the existing rows so these land at the end
        // of their groups rather than interleaving with the original list.
        $sort = 2000;

        foreach ($this->modules() as [$groupSort, $title, $description, $price, $tabSlugs]) {
            if (PricingFeature::query()->where('title->fa', $title)->exists()) {
                $this->command?->warn("skip (exists): {$title}");
                continue;
            }

            // $groups[$n] would throw "Undefined array key" on a database whose
            // groups were never seeded, or whose sort_order values differ —
            // Collection::offsetGet does no existence check. Missing groups are
            // created here instead, so the modules still land under a heading.
            $group = $groups->get($groupSort) ?? $this->makeGroup($groupSort);
            $groups[$groupSort] = $group;

            $feature = new PricingFeature();
            $feature->fill([
                'pricing_feature_group_id' => $group?->id,
                'price' => $price,
                'price_type' => 'fixed',
                'is_included' => false,
                'is_default_checked' => false,
                'is_global' => $tabSlugs === '*',
                'is_active' => true,
                'sort_order' => $sort += 10,
            ]);
            $feature->setTranslation('title', 'fa', $title);
            $feature->setTranslation('description', 'fa', $description);
            $feature->save();

            if ($tabSlugs !== '*') {
                // ->get(), not [], for the same reason as the group lookup above:
                // a tab someone renamed or never created would otherwise throw
                // rather than simply not being attached.
                $feature->tabs()->sync(
                    collect(explode(',', $tabSlugs))
                        ->map(fn ($s) => $tabs->get(trim($s))?->id)
                        ->filter()
                        ->all()
                );
            }

            $this->command?->info("added: {$title}");
        }
    }

    /** Recreate a heading that is missing, so a module is never left orphaned. */
    protected function makeGroup(int $sortOrder): ?PricingFeatureGroup
    {
        $title = self::GROUP_TITLES[$sortOrder] ?? null;

        if (! $title) {
            return null;
        }

        $group = new PricingFeatureGroup();
        $group->fill(['sort_order' => $sortOrder, 'is_active' => true]);
        $group->setTranslation('title', 'fa', $title);
        $group->save();

        $this->command?->warn("group created: {$title}");

        return $group;
    }

    /**
     * [group sort_order, title, description, price, tabs ('*' = every tab)]
     *
     * Group keys: 1 core, 2 design, 3 content, 4 sales, 5 seo, 6 security, 7 support
     *
     * @return array<int, array{0:int,1:string,2:string,3:int,4:string}>
     */
    protected function modules(): array
    {
        return [
            // ── Available everywhere ─────────────────────────────────────
            [1, 'منوی چندسطحی داینامیک', 'منوی تا سه سطح که خودتان از پنل می‌سازید و مرتب می‌کنید.', 2500000, '*'],
            [3, 'اسلایدشو مدیریت‌پذیر', 'بنر چرخشی صفحه‌ی اصلی با تصویر، متن و لینک قابل تغییر از پنل.', 2500000, '*'],
            [3, 'فرم‌ساز سفارشی', 'هر فرمی که لازم داشتید بسازید — نظرسنجی، انتقادات، درخواست همکاری — و پاسخ‌ها در پنل جمع شود.', 5000000, '*'],
            [3, 'اتصال به شبکه‌های اجتماعی', 'نمایش و لینک شبکه‌های اجتماعی، همراه دکمه‌ی اشتراک‌گذاری مطالب.', 1500000, '*'],
            [5, 'آمار بازدید داخلی', 'داشبورد بازدید امروز، دیروز و کل، بدون نیاز به سرویس بیرونی.', 3000000, '*'],

            // ── A few tabs ───────────────────────────────────────────────
            [3, 'عضویت و پنل کاربری', 'ثبت‌نام، ورود و پنل شخصی برای بازدیدکننده‌ها. (فروشگاه این را در پکیج پایه دارد.)', 6000000, 'corporate,personal,lms'],
            [7, 'سیستم تیکتینگ پشتیبانی', 'ثبت درخواست با شماره‌ی پیگیری، تخصیص به کارشناس و تاریخچه‌ی کامل مکاتبه.', 7500000, 'corporate,shop,crm,lms'],
            [3, 'تالار گفتگو (انجمن)', 'بخش پرسش و پاسخ کاربران با موضوع، پاسخ تودرتو و مدیریت محتوا.', 11000000, 'corporate,shop,lms'],
            [1, 'جستجوی پیشرفته و فیلتر ترکیبی', 'جستجو روی چند فیلد هم‌زمان با فیلتر قیمت، دسته و ویژگی.', 4500000, 'shop,crm,lms'],
            [3, 'خروجی اکسل و PDF', 'گرفتن خروجی از فهرست‌ها و گزارش‌ها، و ورود اطلاعات از فایل اکسل.', 4500000, 'shop,crm,lms'],
            [3, 'نسخه‌ی چاپی صفحات', 'چاپ تمیز هر صفحه بدون منو و حاشیه — برای فاکتور، گواهی و گزارش.', 1500000, 'corporate,shop,crm'],

            // ── Shop-flavoured ───────────────────────────────────────────
            [4, 'پنل‌های محصول (پرفروش، جدید، مرتبط)', 'بخش‌های خودکار پرفروش‌ترین، پربازدیدترین، جدیدترین و محصولات مرتبط.', 3000000, 'shop'],
            [3, 'لایک و شمارش بازدید', 'شمارنده‌ی بازدید و دکمه‌ی پسندیدن روی هر محصول یا نمونه‌کار.', 1500000, 'shop,personal,lms'],
        ];
    }
}
