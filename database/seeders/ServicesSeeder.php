<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServicesSeeder extends Seeder
{
    private function loc(string $fa, ?string $en = null): array
    {
        return ['fa' => $fa, 'en' => $en ?? $fa, 'ur' => $fa, 'ps' => $fa];
    }

    public function run(): void
    {
        if (Service::count() === 0) {
            $desc = '<p>توضیحات کامل این خدمت در اینجا قرار می‌گیرد. می‌توانید مزایا، فرآیند اجرا و نمونه‌کارها را شرح دهید.</p>'
                . '<h2>مزایای این خدمت</h2><ul><li>کیفیت بالا</li><li>پشتیبانی کامل</li><li>قیمت مناسب</li></ul>';

            $services = [
                ['icon' => 'heroicon-o-rocket-launch', 'title' => $this->loc('مشاوره و استراتژی', 'Consulting & Strategy'), 'short' => $this->loc('کمک به تدوین نقشه راه و استراتژی رشد کسب‌وکار شما.', 'Helping you build a growth roadmap.')],
                ['icon' => 'heroicon-o-cog-6-tooth', 'title' => $this->loc('طراحی و توسعه', 'Design & Development'), 'short' => $this->loc('طراحی و پیاده‌سازی راهکارهای متناسب با نیاز شما.', 'Designing tailored solutions.')],
                ['icon' => 'heroicon-o-chart-bar', 'title' => $this->loc('بازاریابی دیجیتال', 'Digital Marketing'), 'short' => $this->loc('افزایش دیده‌شدن برند و جذب مشتریان جدید.', 'Grow your brand visibility.')],
                ['icon' => 'heroicon-o-shield-check', 'title' => $this->loc('پشتیبانی و نگهداری', 'Support & Maintenance'), 'short' => $this->loc('پشتیبانی مستمر و به‌روزرسانی خدمات شما.', 'Ongoing support and updates.')],
            ];

            foreach ($services as $i => $s) {
                Service::create([
                    'icon' => $s['icon'],
                    'title' => $s['title'],
                    'short_description' => $s['short'],
                    'description' => $this->loc($desc, $desc),
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => $i + 1,
                ]);
            }
        }

        // Add a "خدمات" item to the header menu if missing.
        $header = Menu::where('key', 'header')->first();
        if ($header && ! $header->items()->where('link_type', 'route')->where('link_value', 'services.index')->exists()) {
            MenuItem::create([
                'menu_id' => $header->id,
                'label' => $this->loc('خدمات', 'Services', 'خدمات', 'خدمتونه'),
                'link_type' => 'route',
                'link_value' => 'services.index',
                'sort_order' => 2,
                'is_active' => true,
            ]);
        }
    }
}
