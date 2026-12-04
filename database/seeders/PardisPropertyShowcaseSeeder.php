<?php

namespace Database\Seeders;

use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use Illuminate\Database\Seeder;

/**
 * Additional fictional catalogue entries for presentation environments.
 * Run manually only on demo/staging; every record is marked noindex.
 */
class PardisPropertyShowcaseSeeder extends Seeder
{
    public const LABEL = 'پروژه‌های بیشتر برای ویترین سایت (نمایشی)';

    public function run(): void
    {
        $projects = [
            [
                'slug' => 'demo-arman-towers',
                'title' => ['fa' => 'برج‌های آرمان', 'en' => 'Arman Towers (Demo)', 'ar' => 'أبراج آرمان التجريبية'],
                'short' => ['fa' => 'نمونه نمایشی برج‌های مسکونی با واحدهای متنوع و امکانات مشترک.', 'en' => 'A fictional residential tower development with varied units and shared amenities.', 'ar' => 'مشروع أبراج سكنية افتراضي بوحدات متنوعة ومرافق مشتركة.'],
                'description' => ['fa' => 'تمامی مشخصات این پروژه ساختگی است و فقط برای نمایش کاتالوگ پردیس متر ثبت شده است.', 'en' => 'All project details are fictional and exist only to demonstrate the Pardis Meter catalogue.', 'ar' => 'جميع تفاصيل المشروع افتراضية ومسجلة فقط لعرض دليل پردیس متر.'],
                'address' => ['fa' => 'محدوده نمونه شمالی، شهر نمایشی', 'en' => 'Sample North District, Demo City', 'ar' => 'المنطقة الشمالية التجريبية، المدينة الافتراضية'],
                'type' => 'residential', 'status' => 'under_construction', 'city' => 'شهر نمایشی', 'neighborhood' => 'شمال شهر',
                'land' => 1450, 'built' => 9200, 'floors' => 18, 'progress' => 46,
                'units' => [
                    ['number' => 'AR-1202', 'type' => 'apartment', 'floor' => 12, 'area' => 145, 'bedrooms' => 3],
                    ['number' => 'AR-803', 'type' => 'apartment', 'floor' => 8, 'area' => 108, 'bedrooms' => 2],
                ],
            ],
            [
                'slug' => 'demo-roshan-business-park',
                'title' => ['fa' => 'پارک کسب‌وکار روشن', 'en' => 'Roshan Business Park (Demo)', 'ar' => 'مجمع روشن للأعمال التجريبي'],
                'short' => ['fa' => 'نمونه نمایشی مجموعه‌ای اداری و تجاری با فضاهای کاری متنوع.', 'en' => 'A fictional office and retail destination with flexible workspaces.', 'ar' => 'وجهة افتراضية للمكاتب والتجارة بمساحات عمل متنوعة.'],
                'description' => ['fa' => 'این مجموعه و همه اطلاعات آن صرفاً برای نمایش قابلیت‌های سایت ساخته شده‌اند.', 'en' => 'This development and all its details are fictional, created solely to showcase the website.', 'ar' => 'هذا المشروع وجميع بياناته افتراضية أُنشئت لعرض إمكانات الموقع فقط.'],
                'address' => ['fa' => 'خیابان نمونه مرکزی، شهر نمایشی', 'en' => 'Sample Central Avenue, Demo City', 'ar' => 'الجادة المركزية التجريبية، المدينة الافتراضية'],
                'type' => 'mixed', 'status' => 'planning', 'city' => 'شهر نمایشی', 'neighborhood' => 'مرکز اداری',
                'land' => 2100, 'built' => 7800, 'floors' => 9, 'progress' => 12,
                'units' => [
                    ['number' => 'RB-02', 'type' => 'office', 'floor' => 2, 'area' => 92, 'bedrooms' => null],
                    ['number' => 'RB-G05', 'type' => 'commercial', 'floor' => 0, 'area' => 68, 'bedrooms' => null],
                ],
            ],
            [
                'slug' => 'demo-mehr-villas',
                'title' => ['fa' => 'باغ‌ویلاهای مهر', 'en' => 'Mehr Garden Villas (Demo)', 'ar' => 'فلل مهر الحدائق التجريبية'],
                'short' => ['fa' => 'نمونه نمایشی مجموعه‌ای از خانه‌های ویلایی با حیاط اختصاصی.', 'en' => 'A fictional collection of garden villas with private outdoor spaces.', 'ar' => 'مجموعة افتراضية من الفلل ذات المساحات الخارجية الخاصة.'],
                'description' => ['fa' => 'این پروژه واقعی نیست و هیچ قیمت، مالکیت یا پیشنهاد سرمایه‌گذاری واقعی را نمایش نمی‌دهد.', 'en' => 'This is not a real project and displays no real price, ownership, or investment offer.', 'ar' => 'هذا ليس مشروعاً حقيقياً ولا يعرض سعراً أو ملكية أو عرضاً استثمارياً فعلياً.'],
                'address' => ['fa' => 'حاشیه سبز شهر نمایشی', 'en' => 'Green Edge, Demo City', 'ar' => 'الضواحي الخضراء، المدينة الافتراضية'],
                'type' => 'residential', 'status' => 'completed', 'city' => 'شهر نمایشی', 'neighborhood' => 'حاشیه سبز',
                'land' => 3200, 'built' => 1850, 'floors' => 2, 'progress' => 100,
                'units' => [
                    ['number' => 'MV-07', 'type' => 'villa', 'floor' => 0, 'area' => 185, 'bedrooms' => 4],
                ],
            ],
        ];

        foreach ($projects as $data) {
            $project = RealEstateProject::query()->where('slug->fa', $data['slug'])->first() ?? new RealEstateProject();
            $project->setTranslations('title', $data['title']);
            $project->setTranslations('slug', ['fa' => $data['slug'], 'en' => $data['slug'], 'ar' => $data['slug']]);
            $project->setTranslations('short_description', $data['short']);
            $project->setTranslations('description', $data['description']);
            $project->setTranslations('address', $data['address']);
            $project->fill([
                'property_type' => $data['type'],
                'status' => $data['status'],
                'province' => 'استان نمایشی',
                'city' => $data['city'],
                'neighborhood' => $data['neighborhood'],
                'land_area' => $data['land'],
                'built_area' => $data['built'],
                'floors_count' => $data['floors'],
                'construction_progress' => $data['progress'],
                'amenities' => ['لابی', 'آسانسور', 'فضای سبز نمایشی'],
                'is_published' => true,
                'is_featured' => true,
                'is_indexable' => false,
                'sort_order' => 0,
            ]);
            $project->save();

            foreach ($data['units'] as $unitData) {
                $unit = PropertyUnit::query()
                    ->where('real_estate_project_id', $project->id)
                    ->where('unit_number', $unitData['number'])
                    ->first() ?? new PropertyUnit();
                $unit->fill([
                    'real_estate_project_id' => $project->id,
                    'unit_number' => $unitData['number'],
                    'unit_type' => $unitData['type'],
                    'floor' => $unitData['floor'],
                    'area' => $unitData['area'],
                    'bedrooms' => $unitData['bedrooms'],
                    'bathrooms' => $unitData['type'] === 'villa' ? 3 : 1,
                    'parking_count' => 1,
                    'has_storage' => true,
                    'has_balcony' => in_array($unitData['type'], ['apartment', 'villa'], true),
                    'features' => ['مشخصات نمایشی'],
                    'status' => 'available',
                    'is_listed' => true,
                    'sort_order' => 0,
                ]);
                $unit->setTranslations('description', [
                    'fa' => 'واحد نمایشی؛ مشخصات ساختگی است.',
                    'en' => 'Demo unit; all details are fictional.',
                    'ar' => 'وحدة تجريبية؛ جميع البيانات افتراضية.',
                ]);
                $unit->save();
            }
        }

        $this->command?->info('۳ پروژه و ۵ واحد نمایشی ثبت/به‌روزرسانی شد؛ ایندکس موتورهای جست‌وجو غیرفعال است.');
    }
}
