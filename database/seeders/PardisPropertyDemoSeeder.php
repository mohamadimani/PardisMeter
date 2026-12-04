<?php

namespace Database\Seeders;

use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use Illuminate\Database\Seeder;

/**
 * Safe, fictional property catalogue records for review and interface testing.
 *
 * This seeder is intentionally NOT called by DatabaseSeeder or SiteSeeder.
 * Run it manually from Admin → Database tools on a demo/staging environment.
 * The fictional records are published for presentation, but remain noindex.
 */
class PardisPropertyDemoSeeder extends Seeder
{
    public const LABEL = 'داده‌های نمایشی کاتالوگ املاک';

    public function run(): void
    {
        $projects = [
            [
                'slug' => 'demo-sarv-building',
                'title' => [
                    'fa' => 'ساختمان نمایشی سرو',
                    'en' => 'Demo Sarv Residential Building',
                    'ar' => 'مبنى سرو السكني التجريبي',
                ],
                'short_description' => [
                    'fa' => 'اطلاعات ساختگی برای بررسی فرم‌ها و نمایش کاتالوگ املاک.',
                    'en' => 'Fictional details for reviewing the property catalogue and admin forms.',
                    'ar' => 'بيانات افتراضية لمراجعة دليل العقارات ونماذج الإدارة.',
                ],
                'description' => [
                    'fa' => 'این رکورد صرفاً داده نمایشی است و به ملک واقعی یا فرصت سرمایه‌گذاری اشاره ندارد.',
                    'en' => 'This is demonstration data only. It does not represent a real property or investment opportunity.',
                    'ar' => 'هذه بيانات توضيحية فقط ولا تمثل عقاراً حقيقياً أو فرصة استثمارية.',
                ],
                'address' => [
                    'fa' => 'نشانی نمایشی ـ شهر نمونه',
                    'en' => 'Demo address — Sample City',
                    'ar' => 'عنوان تجريبي — المدينة النموذجية',
                ],
                'city' => 'شهر نمونه',
                'neighborhood' => 'محله نمونه',
                'land_area' => 360,
                'built_area' => 980,
                'floors_count' => 5,
                'construction_progress' => 35,
                'units' => [
                    [
                        'number' => '101',
                        'floor' => 1,
                        'area' => 82,
                        'bedrooms' => 2,
                        'bathrooms' => 1,
                        'parking_count' => 1,
                        'storage' => true,
                        'balcony' => true,
                        'orientation' => 'south',
                        'description' => [
                            'fa' => 'واحد نمونه برای آزمایش نمایش مشخصات.',
                            'en' => 'Sample unit for testing the property detail page.',
                            'ar' => 'وحدة تجريبية لاختبار صفحة تفاصيل العقار.',
                        ],
                    ],
                    [
                        'number' => '202',
                        'floor' => 2,
                        'area' => 96,
                        'bedrooms' => 2,
                        'bathrooms' => 2,
                        'parking_count' => 1,
                        'storage' => true,
                        'balcony' => false,
                        'orientation' => 'north',
                        'description' => [
                            'fa' => 'واحد نمونه دوم؛ اطلاعات آن واقعی نیست.',
                            'en' => 'A second sample unit; its details are not real.',
                            'ar' => 'وحدة تجريبية ثانية؛ بياناتها غير حقيقية.',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'demo-aftab-complex',
                'title' => [
                    'fa' => 'مجتمع نمایشی آفتاب',
                    'en' => 'Demo Aftab Residential Complex',
                    'ar' => 'مجمع آفتاب السكني التجريبي',
                ],
                'short_description' => [
                    'fa' => 'نمونه‌ای ساختگی از یک مجتمع مسکونی چندواحدی.',
                    'en' => 'A fictional example of a multi-unit residential complex.',
                    'ar' => 'مثال افتراضي لمجمع سكني متعدد الوحدات.',
                ],
                'description' => [
                    'fa' => 'این اطلاعات فقط برای آزمایش پنل مدیریت و قالب عمومی درج شده‌اند.',
                    'en' => 'These details exist only to test the admin panel and public templates.',
                    'ar' => 'أُدرجت هذه البيانات لاختبار لوحة الإدارة والقوالب العامة فقط.',
                ],
                'address' => [
                    'fa' => 'نشانی نمایشی ـ شهر نمونه',
                    'en' => 'Demo address — Sample City',
                    'ar' => 'عنوان تجريبي — المدينة النموذجية',
                ],
                'city' => 'شهر نمونه',
                'neighborhood' => 'ناحیه نمایشی',
                'land_area' => 820,
                'built_area' => 2750,
                'floors_count' => 8,
                'construction_progress' => 60,
                'units' => [
                    [
                        'number' => 'A-301',
                        'floor' => 3,
                        'area' => 118,
                        'bedrooms' => 3,
                        'bathrooms' => 2,
                        'parking_count' => 1,
                        'storage' => true,
                        'balcony' => true,
                        'orientation' => 'east',
                        'description' => [
                            'fa' => 'واحد سه‌خوابه نمایشی.',
                            'en' => 'Fictional three-bedroom sample unit.',
                            'ar' => 'وحدة تجريبية افتراضية بثلاث غرف نوم.',
                        ],
                    ],
                    [
                        'number' => 'A-302',
                        'floor' => 3,
                        'area' => 88,
                        'bedrooms' => 2,
                        'bathrooms' => 1,
                        'parking_count' => 1,
                        'storage' => false,
                        'balcony' => true,
                        'orientation' => 'west',
                        'description' => [
                            'fa' => 'واحد دوخوابه نمایشی.',
                            'en' => 'Fictional two-bedroom sample unit.',
                            'ar' => 'وحدة تجريبية افتراضية بغرفتي نوم.',
                        ],
                    ],
                    [
                        'number' => 'C-01',
                        'type' => 'commercial',
                        'floor' => 0,
                        'area' => 54,
                        'bedrooms' => null,
                        'bathrooms' => 1,
                        'parking_count' => 0,
                        'storage' => false,
                        'balcony' => false,
                        'orientation' => null,
                        'description' => [
                            'fa' => 'واحد تجاری نمونه با اطلاعات ساختگی.',
                            'en' => 'Fictional sample commercial unit.',
                            'ar' => 'وحدة تجارية تجريبية ببيانات افتراضية.',
                        ],
                    ],
                ],
            ],
        ];

        foreach ($projects as $data) {
            $project = RealEstateProject::query()
                ->where('slug->fa', $data['slug'])
                ->first() ?? new RealEstateProject();

            $project->setTranslations('title', $data['title']);
            $project->setTranslations('slug', [
                'fa' => $data['slug'],
                'en' => $data['slug'],
                'ar' => $data['slug'],
            ]);
            $project->setTranslations('short_description', $data['short_description']);
            $project->setTranslations('description', $data['description']);
            $project->setTranslations('address', $data['address']);

            $project->fill([
                'property_type' => 'residential',
                'status' => 'under_construction',
                'province' => 'استان نمونه',
                'city' => $data['city'],
                'neighborhood' => $data['neighborhood'],
                'land_area' => $data['land_area'],
                'built_area' => $data['built_area'],
                'floors_count' => $data['floors_count'],
                'construction_progress' => $data['construction_progress'],
                'amenities' => ['آسانسور نمایشی', 'لابی نمایشی'],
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
                    'unit_type' => $unitData['type'] ?? 'apartment',
                    'floor' => $unitData['floor'],
                    'area' => $unitData['area'],
                    'bedrooms' => $unitData['bedrooms'],
                    'bathrooms' => $unitData['bathrooms'],
                    'parking_count' => $unitData['parking_count'],
                    'has_storage' => $unitData['storage'],
                    'has_balcony' => $unitData['balcony'],
                    'orientation' => $unitData['orientation'],
                    'features' => ['نمونه نمایشی'],
                    'status' => 'available',
                    'is_listed' => true,
                    'sort_order' => 0,
                ]);
                $unit->setTranslations('description', $unitData['description']);
                $unit->save();
            }
        }

        $this->command?->info('۲ پروژه و ۵ واحد نمایشی برای نمایش عمومی ثبت/به‌روزرسانی شد؛ ایندکس موتورهای جست‌وجو غیرفعال است.');
    }
}
