<?php

namespace Database\Seeders;

use App\Http\Controllers\MatabyarController;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\PricingFeature;
use App\Models\PricingFeatureGroup;
use App\Models\PricingTab;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddMatabyarSeeder
 *
 * The مطب یار product page's order options (/fa/matabyar): a standalone
 * pricing tab, hidden from the /pricing calculator, with what every order
 * includes and the add-ons a doctor can pick. Prices start at zero, which the
 * page shows as «تماس بگیرید»; set them under قیمت‌گذاری in the panel and the
 * page starts adding them up. Also puts «مطب یار» in the header menu.
 *
 * Safe to run more than once: everything is found by slug, title or route and
 * only created when missing, so prices and wording edited in the panel stay.
 */
class AddMatabyarSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مطب یار: گزینه‌های سفارش (هاست، پیامک، پشتیبانی، تغییرات محتوا) و لینک منو';

    public function run(): void
    {
        $tab = PricingTab::query()->firstOrCreate(
            ['slug' => MatabyarController::TAB_SLUG],
            [
                'title' => ['fa' => 'مطب یار'],
                'tagline' => ['fa' => 'سایت اختصاصی پزشک با نوبت‌دهی و پرداخت آنلاین'],
                'icon' => 'user',
                'base_price' => 0,
                'is_popular' => false,
                'is_standalone' => true,
                'is_active' => true,
                'sort_order' => 99,
            ],
        );

        if (! $tab->is_standalone) {
            $tab->update(['is_standalone' => true]);
        }

        $group = PricingFeatureGroup::query()->where('title->fa', 'مطب یار')->first()
            ?? PricingFeatureGroup::query()->create([
                'title' => ['fa' => 'مطب یار'],
                'icon' => 'user',
                'is_active' => true,
                'sort_order' => 99,
            ]);

        $options = [
            // [title, description, included]
            ['نصب و راه‌اندازی روی دامنه‌ی مطب', 'نصب کامل، تنظیم درگاه پرداخت، ساعت کاری و انواع نوبت.', true],
            ['برندسازی با نام، عکس و رنگ پزشک', 'سایت با هویت خود مطب ساخته می‌شود، نه با اسم ما.', true],
            ['هاست و دامنه (یک‌ساله)', 'خرید و راه‌اندازی با ما. اگر خودت هاست و دامنه داری، تیکش را بردار.', false],
            ['پنل پیامک و راه‌اندازی الگوها', 'خرید و اتصال پنل کاوه‌نگار و ثبت الگوهای کد ورود، تأیید و یادآوری نوبت.', false],
            ['پشتیبانی و به‌روزرسانی (یک‌ساله)', 'رفع مشکل، نصب نسخه‌های جدید مطب یار و پشتیبان‌گیری منظم.', false],
            ['تغییرات محتوا', 'به‌روز کردن متن‌ها، خدمات، عکس‌ها و مقاله‌های سایت توسط ما.', false],
        ];

        foreach ($options as $i => [$title, $description, $included]) {
            $feature = $tab->features()->where('title->fa', $title)->first();

            if ($feature) {
                continue;
            }

            $feature = PricingFeature::query()->create([
                'pricing_feature_group_id' => $group->id,
                'title' => ['fa' => $title],
                'description' => ['fa' => $description],
                'icon' => null,
                'price' => 0,
                'price_type' => 'fixed',
                'is_included' => $included,
                'is_default_checked' => false,
                'is_global' => false,
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);

            $tab->features()->attach($feature->id);
            $this->command?->info("Option added: {$title}");
        }

        $menu = Menu::query()->where('key', 'header')->first();

        if ($menu && ! MenuItem::query()->where('menu_id', $menu->id)->where('link_type', 'route')->where('link_value', 'matabyar')->exists()) {
            MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => null,
                'label' => ['fa' => 'مطب یار'],
                'link_type' => 'route',
                'link_value' => 'matabyar',
                'target' => '_self',
                'is_active' => true,
                'sort_order' => 3,
            ]);
            $this->command?->info('Header menu: «مطب یار» added.');
        }
    }
}
