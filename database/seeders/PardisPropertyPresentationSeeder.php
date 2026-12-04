<?php

namespace Database\Seeders;

use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use Illuminate\Database\Seeder;

/**
 * Additional fictional projects for client presentation and UI review.
 * Run manually only on demo/staging. Records are noindex and clearly labeled.
 */
class PardisPropertyPresentationSeeder extends Seeder
{
    public const LABEL = 'پروژه‌های تکمیلی نمایشی برای ارائه';

    public function run(): void
    {
        $projects = [
            [
                'slug' => 'demo-niloofar-residence',
                'title' => ['fa' => 'رزیدنس نیلوفر', 'en' => 'Niloofar Residence (Demo)', 'ar' => 'إقامة نيلوفر التجريبية'],
                'short' => ['fa' => 'نمونه نمایشی یک ساختمان مسکونی مدرن با طراحی معاصر.', 'en' => 'A fictional showcase of a contemporary residential building.', 'ar' => 'عرض تجريبي لمبنى سكني معاصر.'],
                'description' => ['fa' => 'این پروژه کاملاً ساختگی و صرفاً برای نمایش چیدمان وب‌سایت است؛ اطلاعات آن به ملک واقعی اشاره ندارد.', 'en' => 'This project is fictional and provided only to demonstrate the website layout. It does not represent a real property.', 'ar' => 'هذا المشروع افتراضي بالكامل ومخصص لعرض تصميم الموقع فقط ولا يمثل عقاراً حقيقياً.'],
                'address' => ['fa' => 'نشانی نمونه، شهر نمایشی', 'en' => 'Sample address, Demo City', 'ar' => 'عنوان تجريبي، مدينة افتراضية'],
                'city' => 'شهر نمایشی',
                'neighborhood' => 'محله نیلوفر',
                'land' => 420, 'built' => 1680, 'floors' => 7, 'progress' => 72,
                'status' => 'under_construction',
                'unit' => ['number' => 'N-401', 'floor' => 4, 'area' => 112, 'bedrooms' => 3],
            ],
            [
                'slug' => 'demo-atlas-commercial-center',
                'title' => ['fa' => 'مرکز تجاری اطلس', 'en' => 'Atlas Commercial Center (Demo)', 'ar' => 'مركز أطلس التجاري التجريبي'],
                'short' => ['fa' => 'نمونه نمایشی یک مجموعه تجاری و اداری چندمنظوره.', 'en' => 'A fictional mixed commercial and office development.', 'ar' => 'مشروع افتراضي متعدد الاستخدامات التجاري والمكتبي.'],
                'description' => ['fa' => 'اطلاعات این مجموعه ساختگی است و فقط برای نمایش امکانات کاتالوگ پروژه‌ها ثبت شده است.', 'en' => 'All details are fictional and exist only to showcase the property catalogue.', 'ar' => 'جميع التفاصيل افتراضية ومسجلة فقط لعرض دليل المشاريع.'],
                'address' => ['fa' => 'بلوار نمونه، شهر نمایشی', 'en' => 'Sample Boulevard, Demo City', 'ar' => 'شارع تجريبي، مدينة افتراضية'],
                'city' => 'شهر نمایشی',
                'neighborhood' => 'مرکز شهر',
                'land' => 950, 'built' => 5400, 'floors' => 10, 'progress' => 28,
                'status' => 'under_construction',
                'unit' => ['number' => 'A-105', 'floor' => 1, 'area' => 76, 'bedrooms' => null, 'type' => 'commercial'],
            ],
            [
                'slug' => 'demo-sadaf-garden',
                'title' => ['fa' => 'باغ‌مجتمع صدف', 'en' => 'Sadaf Garden Community (Demo)', 'ar' => 'مجتمع حدائق صدف التجريبي'],
                'short' => ['fa' => 'نمونه نمایشی یک مجتمع مسکونی با فضای سبز و امکانات مشترک.', 'en' => 'A fictional residential community with shared green spaces.', 'ar' => 'مجتمع سكني افتراضي بمساحات خضراء ومرافق مشتركة.'],
                'description' => ['fa' => 'این رکورد نمایشی است و نباید به‌عنوان پروژه واقعی یا پیشنهاد سرمایه‌گذاری تلقی شود.', 'en' => 'This is a demo record and must not be interpreted as a real project or investment offer.', 'ar' => 'هذا سجل تجريبي ولا ينبغي اعتباره مشروعاً حقيقياً أو عرضاً استثمارياً.'],
                'address' => ['fa' => 'خیابان نمونه، شهر نمایشی', 'en' => 'Sample Street, Demo City', 'ar' => 'شارع تجريبي، مدينة افتراضية'],
                'city' => 'شهر نمایشی',
                'neighborhood' => 'باغستان',
                'land' => 1250, 'built' => 3100, 'floors' => 6, 'progress' => 100,
                'status' => 'completed',
                'unit' => ['number' => 'S-203', 'floor' => 2, 'area' => 98, 'bedrooms' => 2],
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
                'property_type' => $data['unit']['type'] ?? 'residential',
                'status' => $data['status'],
                'province' => 'استان نمایشی',
                'city' => $data['city'],
                'neighborhood' => $data['neighborhood'],
                'land_area' => $data['land'],
                'built_area' => $data['built'],
                'floors_count' => $data['floors'],
                'construction_progress' => $data['progress'],
                'amenities' => ['لابی', 'آسانسور', 'فضای مشترک'],
                'is_published' => true,
                'is_featured' => true,
                'is_indexable' => false,
                'sort_order' => 0,
            ]);
            $project->save();

            $unitData = $data['unit'];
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
                'bathrooms' => 1,
                'parking_count' => 1,
                'has_storage' => true,
                'has_balcony' => true,
                'features' => ['امکانات نمایشی'],
                'status' => 'available',
                'is_listed' => true,
                'sort_order' => 0,
            ]);
            $unit->setTranslations('description', [
                'fa' => 'واحد نمایشی؛ اطلاعات ساختگی است.',
                'en' => 'Demo unit; details are fictional.',
                'ar' => 'وحدة تجريبية؛ البيانات افتراضية.',
            ]);
            $unit->save();
        }

        $this->command?->info('۳ پروژه و ۳ واحد نمایشی برای ارائه ثبت/به‌روزرسانی شد؛ ایندکس موتورهای جست‌وجو غیرفعال است.');
    }
}
