<?php

namespace Database\Seeders;

use App\Models\GalleryImage;
use App\Models\RealEstateProject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * One-step, repeatable setup for the public Pardis Meter homepage.
 *
 * It creates/updates the fictional, noindex showcase projects and their units,
 * migrates older panel uploads from the private local disk to the public disk,
 * writes neutral SVG artwork for demo project covers, and assigns those covers
 * only where no real project cover has been uploaded. Slider content itself
 * remains entirely controlled by active admin uploads in the slider collection.
 *
 * This is presentation data only, not real property or investment inventory.
 */
class PardisPropertyHomepageSeeder extends Seeder
{
    public const LABEL = 'راه‌اندازی ویترین صفحه اصلی (پروژه‌ها و اسلایدر)';

    public function run(): void
    {
        $this->call([
            PardisPropertyDemoSeeder::class,
            PardisPropertyShowcaseSeeder::class,
            PardisPropertyPresentationSeeder::class,
        ]);

        // Earlier panel uploads could be saved to the private/local disk. Move both
        // homepage-slider and existing main-gallery uploads to the public disk
        // so old photos become browser-accessible without asking for re-upload.
        $this->publishExistingHomepageUploads();

        $covers = $this->seedSliderImages();
        $this->assignProjectCovers($covers);

        $this->command?->info('پروژه‌های نمایشی و تصاویر جلد آماده شدند؛ عکس‌های اسلایدر صفحه اصلی فقط از تصاویر فعالِ بارگذاری‌شده در پنل خوانده می‌شوند.');
    }

    /**
     * Ensure all already-uploaded homepage slides have browser-accessible URLs.
     * Older GalleryImage forms wrote files to the default local/private disk.
     * Copy only missing files and keep the existing public records untouched.
     */
    private function publishExistingHomepageUploads(): void
    {
        $public = Storage::disk('public');

        GalleryImage::query()
            ->whereIn('collection', ['slider', 'gallery'])
            ->whereNotNull('path')
            ->where('path', '!=', '')
            ->get()
            ->each(function (GalleryImage $image) use ($public): void {
                $path = ltrim((string) $image->path, '/');

                if ($public->exists($path)) {
                    if ($image->disk !== 'public') {
                        $image->disk = 'public';
                        $image->save();
                    }

                    return;
                }

                $sourceDisks = array_values(array_unique(array_filter([
                    filled($image->disk) && $image->disk !== 'public' ? $image->disk : null,
                    'local',
                ])));

                foreach ($sourceDisks as $sourceName) {
                    $source = Storage::disk($sourceName);

                    if (! $source->exists($path)) {
                        continue;
                    }

                    if (! $public->put($path, $source->get($path))) {
                        throw new \RuntimeException('انتقال تصویر اسلایدر به فضای عمومی ناموفق بود: ' . $path);
                    }

                    $image->disk = 'public';
                    $image->save();

                    return;
                }
            });
    }

    /**
     * @return list<string> public storage paths in slide order
     */
    private function seedSliderImages(): array
    {
        $slides = [
            [
                'path' => 'pardis-meter/home-slider/residential-towers.svg',
                'sort_order' => 1,
                'alt' => [
                    'fa' => 'تصویرسازی نمایشی برج‌های مسکونی پردیس متر',
                    'en' => 'Illustrative residential towers for Pardis Meter',
                    'ar' => 'رسم توضيحي للأبراج السكنية في پردیس متر',
                ],
                'title' => [
                    'fa' => 'پروژه‌های مسکونی',
                    'en' => 'Residential projects',
                    'ar' => 'المشاريع السكنية',
                ],
                'caption' => [
                    'fa' => 'تصویر مفهومی نمایشی؛ پروژه‌ها و مشخصات ثبت‌شده نمونه و غیرواقعی‌اند.',
                    'en' => 'Illustrative artwork only; the listed showcase projects and details are fictional.',
                    'ar' => 'رسم توضيحي فقط؛ المشاريع والبيانات المعروضة تجريبية وغير حقيقية.',
                ],
                'svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 900" role="img" aria-labelledby="title desc">
<title id="title">Residential towers illustration</title><desc id="desc">Original blue-toned illustration of modern residential towers and landscaped grounds</desc>
<defs>
 <linearGradient id="sky" x2="0" y2="1"><stop stop-color="#c9e5ff"/><stop offset="1" stop-color="#f4f8ff"/></linearGradient>
 <linearGradient id="tower" x2="1" y2="1"><stop stop-color="#f8fbff"/><stop offset="1" stop-color="#b8d2f4"/></linearGradient>
 <linearGradient id="glass" x2="0" y2="1"><stop stop-color="#70a8df"/><stop offset="1" stop-color="#24558d"/></linearGradient>
 <linearGradient id="ground" x2="0" y2="1"><stop stop-color="#d4e9df"/><stop offset="1" stop-color="#7fb49d"/></linearGradient>
</defs>
<rect width="1200" height="900" fill="url(#sky)"/>
<circle cx="970" cy="155" r="78" fill="#fff" opacity=".7"/>
<g fill="#fff" opacity=".55"><ellipse cx="210" cy="170" rx="115" ry="28"/><ellipse cx="280" cy="155" rx="72" ry="35"/><ellipse cx="760" cy="245" rx="120" ry="24"/></g>
<path d="M0 660Q260 600 500 650T1200 620V900H0Z" fill="url(#ground)"/>
<path d="M0 735Q290 675 540 740T1200 710V900H0Z" fill="#6ea58f" opacity=".45"/>
<g>
 <path d="M145 720V275l205-70v515Z" fill="url(#tower)" stroke="#9dbbdf" stroke-width="7"/>
 <path d="M350 720V160l245-82v642Z" fill="#f5f9ff" stroke="#a9c6e8" stroke-width="7"/>
 <path d="M595 720V330l185-60v450Z" fill="#e4effc" stroke="#a9c6e8" stroke-width="7"/>
 <path d="M780 720V390l140-43v373Z" fill="#f8fbff" stroke="#a9c6e8" stroke-width="7"/>
 <g fill="url(#glass)" opacity=".95">
  <path d="M177 315l145-48v55l-145 49zm0 105l145-48v55l-145 49zm0 105l145-48v55l-145 49zm0 105l145-48v55l-145 49z"/>
  <path d="M387 210l170-57v58l-170 57zm0 105l170-57v58l-170 57zm0 105l170-57v58l-170 57zm0 105l170-57v58l-170 57zm0 105l170-57v58l-170 57z"/>
  <path d="M625 365l125-40v54l-125 40zm0 100l125-40v54l-125 40zm0 100l125-40v54l-125 40z"/>
  <path d="M805 426l90-28v50l-90 28zm0 95l90-28v50l-90 28zm0 95l90-28v50l-90 28z"/>
 </g>
 <g stroke="#fff" stroke-width="5" opacity=".8"><path d="M350 160v560M595 78v642M780 270v450"/></g>
</g>
<g fill="#2f735f"><circle cx="90" cy="755" r="56"/><circle cx="1030" cy="735" r="75"/><circle cx="1110" cy="765" r="52"/></g>
<g fill="#6f9e83"><rect x="78" y="750" width="20" height="90"/><rect x="1020" y="730" width="24" height="115"/><rect x="1102" y="770" width="18" height="78"/></g>
<path d="M0 835Q310 780 600 830T1200 820V900H0Z" fill="#477e6a" opacity=".4"/>
</svg>
SVG,
            ],
            [
                'path' => 'pardis-meter/home-slider/business-district.svg',
                'sort_order' => 2,
                'alt' => [
                    'fa' => 'تصویرسازی نمایشی ساختمان‌های اداری و تجاری',
                    'en' => 'Illustrative office and commercial buildings',
                    'ar' => 'رسم توضيحي للمباني المكتبية والتجارية',
                ],
                'title' => [
                    'fa' => 'پروژه‌های اداری و تجاری',
                    'en' => 'Office and commercial projects',
                    'ar' => 'المشاريع المكتبية والتجارية',
                ],
                'caption' => [
                    'fa' => 'تصویرسازی اختصاصی برای نمایش کاتالوگ؛ اطلاعات پروژه‌ها صرفاً نمونه است.',
                    'en' => 'Original catalogue artwork; project records are fictional showcase content.',
                    'ar' => 'رسم أصلي لدليل المشاريع؛ سجلات المشاريع تجريبية فقط.',
                ],
                'svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 900" role="img" aria-labelledby="title desc">
<title id="title">Commercial district illustration</title><desc id="desc">Original illustration of a modern commercial district with glass office buildings</desc>
<defs>
 <linearGradient id="sky" x2="0" y2="1"><stop stop-color="#c8f0ef"/><stop offset="1" stop-color="#f5fbff"/></linearGradient>
 <linearGradient id="facade" x2="1" y2="1"><stop stop-color="#d9f1f5"/><stop offset="1" stop-color="#6ca6c1"/></linearGradient>
 <linearGradient id="glass" x2="0" y2="1"><stop stop-color="#4b91ad"/><stop offset="1" stop-color="#1c557a"/></linearGradient>
</defs>
<rect width="1200" height="900" fill="url(#sky)"/>
<circle cx="930" cy="150" r="68" fill="#fff" opacity=".6"/>
<path d="M0 675L1200 620V900H0Z" fill="#d7e8e9"/>
<path d="M0 755L1200 700V900H0Z" fill="#a8c9c7" opacity=".7"/>
<g>
 <path d="M95 690V335l260-80v435Z" fill="url(#facade)" stroke="#8bb7c8" stroke-width="7"/>
 <path d="M355 690V170l260-86v606Z" fill="#edf8fa" stroke="#8bb7c8" stroke-width="7"/>
 <path d="M615 690V280l225-70v480Z" fill="#d7edf1" stroke="#8bb7c8" stroke-width="7"/>
 <path d="M840 690V390l170-52v352Z" fill="#f1fafb" stroke="#8bb7c8" stroke-width="7"/>
 <g fill="url(#glass)">
  <path d="M128 365l190-58v50l-190 58zm0 90l190-58v50l-190 58zm0 90l190-58v50l-190 58zm0 90l190-58v50l-190 58z"/>
  <path d="M390 205l190-63v52l-190 63zm0 90l190-63v52l-190 63zm0 90l190-63v52l-190 63zm0 90l190-63v52l-190 63zm0 90l190-63v52l-190 63z"/>
  <path d="M648 315l160-50v52l-160 50zm0 95l160-50v52l-160 50zm0 95l160-50v52l-160 50zm0 95l160-50v52l-160 50z"/>
  <path d="M865 421l118-36v48l-118 36zm0 88l118-36v48l-118 36zm0 88l118-36v48l-118 36z"/>
 </g>
 <g stroke="#fff" stroke-width="5" opacity=".8"><path d="M355 255v435M615 84v606M840 210v480"/></g>
</g>
<path d="M0 715L1200 662" stroke="#fff" stroke-width="12" opacity=".7"/>
<g fill="#397d77"><circle cx="70" cy="755" r="45"/><circle cx="1080" cy="742" r="58"/><circle cx="1160" cy="770" r="38"/></g>
<g fill="#5c9b88"><rect x="62" y="750" width="16" height="86"/><rect x="1072" y="742" width="18" height="100"/><rect x="1153" y="770" width="14" height="75"/></g>
<g fill="#fff" opacity=".72"><path d="M185 770h830v15H185z"/><path d="M285 810h660v9H285z"/></g>
</svg>
SVG,
            ],
            [
                'path' => 'pardis-meter/home-slider/garden-villas.svg',
                'sort_order' => 3,
                'alt' => [
                    'fa' => 'تصویرسازی نمایشی خانه‌های ویلایی در فضای سبز',
                    'en' => 'Illustrative garden villas in a landscaped setting',
                    'ar' => 'رسم توضيحي لفلل حدائق وسط المساحات الخضراء',
                ],
                'title' => [
                    'fa' => 'خانه‌ها و فضاهای ویلایی',
                    'en' => 'Homes and villa communities',
                    'ar' => 'المنازل والمجمعات السكنية',
                ],
                'caption' => [
                    'fa' => 'تصویر مفهومی نمایشی؛ هیچ‌یک از تصاویر به ملک واقعی تعلق ندارد.',
                    'en' => 'Concept artwork for the demo website; no image depicts a real listed property.',
                    'ar' => 'رسم مفاهيمي للموقع التجريبي؛ لا تمثل الصور عقارات حقيقية.',
                ],
                'svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 900" role="img" aria-labelledby="title desc">
<title id="title">Garden villas illustration</title><desc id="desc">Original illustration of modern garden villas, trees and landscaped pathways</desc>
<defs>
 <linearGradient id="sky" x2="0" y2="1"><stop stop-color="#cbe8ff"/><stop offset="1" stop-color="#f7fbff"/></linearGradient>
 <linearGradient id="wall" x2="1" y2="1"><stop stop-color="#fffdf8"/><stop offset="1" stop-color="#e2e8ef"/></linearGradient>
 <linearGradient id="roof" x2="1" y2="1"><stop stop-color="#527b9b"/><stop offset="1" stop-color="#294c6b"/></linearGradient>
 <linearGradient id="lawn" x2="0" y2="1"><stop stop-color="#b9dfc2"/><stop offset="1" stop-color="#6aa87d"/></linearGradient>
</defs>
<rect width="1200" height="900" fill="url(#sky)"/>
<circle cx="980" cy="150" r="72" fill="#fff" opacity=".7"/>
<path d="M0 610Q270 530 540 600T1200 560V900H0Z" fill="url(#lawn)"/>
<path d="M0 740Q330 650 610 720T1200 680V900H0Z" fill="#6eaa80" opacity=".55"/>
<g>
 <path d="M145 590V415L305 300L465 415V590Z" fill="url(#wall)" stroke="#c5d4df" stroke-width="7"/>
 <path d="M120 418L305 280L490 418L463 438L305 320L147 438Z" fill="url(#roof)"/>
 <path d="M540 590V360L720 230L900 360V590Z" fill="url(#wall)" stroke="#c5d4df" stroke-width="7"/>
 <path d="M510 366L720 205L930 366L900 390L720 252L540 390Z" fill="url(#roof)"/>
 <path d="M770 590V430L910 330L1050 430V590Z" fill="#f8fafc" stroke="#c5d4df" stroke-width="7"/>
 <path d="M745 432L910 308L1075 432L1050 452L910 352L770 452Z" fill="#426a88"/>
 <g fill="#6e9ebf"><rect x="190" y="440" width="72" height="92" rx="5"/><rect x="348" y="440" width="72" height="92" rx="5"/><rect x="625" y="395" width="82" height="110" rx="5"/><rect x="755" y="395" width="82" height="110" rx="5"/><rect x="860" y="450" width="50" height="78" rx="5"/><rect x="965" y="450" width="50" height="78" rx="5"/></g>
 <g fill="#f4d7aa"><rect x="280" y="480" width="52" height="110"/><rect x="715" y="500" width="54" height="90"/></g>
 <g stroke="#fff" stroke-width="5" opacity=".8"><path d="M226 440v92m158-92v92M666 395v110m130-110v110"/></g>
</g>
<path d="M0 780Q210 700 430 790T860 780T1200 760V900H0Z" fill="#d1e4d1" opacity=".7"/>
<path d="M430 900Q510 800 600 760Q680 730 770 900Z" fill="#e7e6d9"/>
<g fill="#34765a"><circle cx="80" cy="600" r="75"/><circle cx="90" cy="675" r="58"/><circle cx="1090" cy="580" r="90"/><circle cx="1145" cy="670" r="62"/><circle cx="490" cy="620" r="44"/></g>
<g fill="#5a9a72"><rect x="72" y="650" width="18" height="110"/><rect x="1083" y="640" width="22" height="120"/><rect x="484" y="625" width="12" height="70"/></g>
<g fill="#f5f5e9"><circle cx="160" cy="770" r="9"/><circle cx="200" cy="745" r="7"/><circle cx="1010" cy="780" r="9"/><circle cx="1040" cy="750" r="7"/></g>
</svg>
SVG,
            ],
        ];

        $paths = [];

        foreach ($slides as $slide) {
            if (! Storage::disk('public')->put($slide['path'], $slide['svg'])) {
                throw new \RuntimeException('امکان ذخیره تصویر اسلایدر وجود ندارد: ' . $slide['path']);
            }

            $image = GalleryImage::query()->firstOrNew(['path' => $slide['path']]);

            $image->disk = 'public';
            $image->setTranslations('alt', $slide['alt']);
            $image->setTranslations('title', $slide['title']);
            $image->setTranslations('caption', $slide['caption']);
            $image->fill([
                'collection' => 'general',
                'mime' => 'image/svg+xml',
                'size' => strlen($slide['svg']),
                'width' => 1200,
                'height' => 900,
                'is_active' => false,
                'sort_order' => $slide['sort_order'],
            ]);
            $image->save();

            $paths[$slide['sort_order']] = $slide['path'];
        }

        ksort($paths);

        return array_values($paths);
    }

    /**
     * Add the catalogue artwork to demo records only; preserve real uploaded covers.
     *
     * @param  list<string>  $covers
     */
    private function assignProjectCovers(array $covers): void
    {
        $projectCovers = [
            'demo-sarv-building' => $covers[0],
            'demo-aftab-complex' => $covers[1],
            'demo-niloofar-residence' => $covers[0],
            'demo-atlas-commercial-center' => $covers[1],
            'demo-sadaf-garden' => $covers[2],
            'demo-arman-towers' => $covers[0],
            'demo-roshan-business-park' => $covers[1],
            'demo-mehr-villas' => $covers[2],
        ];

        foreach ($projectCovers as $slug => $path) {
            $project = RealEstateProject::query()
                ->where('slug->fa', $slug)
                ->first();

            if ($project && blank($project->cover_image)) {
                $project->forceFill(['cover_image' => $path])->save();
            }
        }
    }
}
