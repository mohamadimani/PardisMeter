<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageSliderTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_active_slider_uploads_in_order_with_navigation_controls(): void
    {
        Storage::fake('public');

        $this->makeSlide('gallery/second.jpg', 2, true, 'slider');
        $this->makeSlide('gallery/first.jpg', 1, true, 'slider');
        $this->makeSlide('gallery/inactive.jpg', 3, false, 'slider');
        $this->makeSlide('gallery/not-a-slide.jpg', 4, true, 'gallery');

        $response = $this->get('/fa');

        $response->assertOk()
            ->assertSee('h-[310px] sm:h-[350px] lg:h-[410px]', false)
            ->assertSee('object-cover object-center', false)
            ->assertSee('data-home-slider')
            ->assertSee('data-home-slider-prev')
            ->assertSee('data-home-slider-next')
            ->assertDontSee('pm-laurel')
            ->assertDontSee('pm-stats')
            ->assertSee('pm-why__stats')
            ->assertSee('first.jpg')
            ->assertSee('second.jpg')
            ->assertDontSee('homepage-slider-fallback-02.svg')
            ->assertDontSee('homepage-slider-fallback-03.svg')
            ->assertDontSee('inactive.jpg')
            ->assertDontSee('not-a-slide.jpg');

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, 'second.jpg'),
            strpos($html, 'first.jpg'),
            'Homepage slides should follow the admin-defined sort order.'
        );
    }

    public function test_homepage_uses_existing_active_main_gallery_uploads_when_no_slider_collection_images_exist(): void
    {
        Storage::fake('public');

        $this->makeSlide('gallery/main-first.jpg', 1, true, 'gallery');
        $this->makeSlide('gallery/main-second.jpg', 2, true, 'gallery');
        $this->makeSlide('gallery/main-inactive.jpg', 3, false, 'gallery');

        $this->get('/fa')
            ->assertOk()
            ->assertSee('main-first.jpg')
            ->assertSee('main-second.jpg')
            ->assertSee('data-home-slider-prev')
            ->assertSee('data-home-slider-next')
            ->assertDontSee('main-inactive.jpg');
    }

    public function test_homepage_prefers_the_image_uploaded_for_the_why_pardis_meter_section(): void
    {
        Storage::fake('public');

        $path = 'site-content/why-pardis-meter/custom-image.jpg';
        Storage::disk('public')->put($path, 'test image');

        \App\Support\SiteSettings::set('why_pardis_meter_image', $path, 'content');

        $response = $this->get('/fa');

        $response->assertOk()
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertSee('چرا پردیس متر؟');
    }

    public function test_homepage_displays_one_uploaded_image_as_a_static_hero_without_carousel_controls(): void
    {
        Storage::fake('public');

        $this->makeSlide('gallery/only-slide.jpg', 1, true, 'slider');

        $html = $this->get('/fa')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-home-slide='));
        $this->assertStringNotContainsString('data-home-slider=', $html);
        $this->assertStringNotContainsString('data-home-slider-prev', $html);
        $this->assertStringNotContainsString('data-home-slider-next', $html);
        $this->assertStringNotContainsString('data-home-slider-dot', $html);
        $this->assertStringContainsString('only-slide.jpg', $html);
    }

    public function test_homepage_displays_exactly_four_uploaded_slider_images_without_adding_fallback_slides(): void
    {
        Storage::fake('public');

        $this->makeSlide('gallery/slide-one.jpg', 1, true, 'slider');
        $this->makeSlide('gallery/slide-two.jpg', 2, true, 'slider');
        $this->makeSlide('gallery/slide-three.jpg', 3, true, 'slider');
        $this->makeSlide('gallery/slide-four.jpg', 4, true, 'slider');

        $html = $this->get('/fa')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'data-home-slide='));
        $this->assertSame(4, substr_count($html, 'data-home-slider-dot='));
        $this->assertStringContainsString('data-home-slider-prev', $html);
        $this->assertStringContainsString('data-home-slider-next', $html);
        $this->assertStringNotContainsString('homepage-slider-fallback-02.svg', $html);
        $this->assertStringNotContainsString('homepage-slider-fallback-03.svg', $html);
    }

    public function test_homepage_uses_only_one_static_fallback_when_no_images_are_available(): void
    {
        Storage::fake('public');

        $html = $this->get('/fa')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-home-slide='));
        $this->assertStringNotContainsString('data-home-slider=', $html);
        $this->assertStringNotContainsString('data-home-slider-prev', $html);
        $this->assertStringNotContainsString('data-home-slider-next', $html);
    }

    private function makeSlide(string $path, int $order, bool $active, string $collection): GalleryImage
    {
        $image = new GalleryImage();
        $image->setTranslations('alt', [
            'fa' => 'تصویر آزمایشی ' . $path,
            'en' => 'Test image ' . $path,
            'ar' => 'صورة اختبار ' . $path,
        ]);
        $image->setTranslations('title', ['fa' => '', 'en' => '', 'ar' => '']);
        $image->setTranslations('caption', ['fa' => '', 'en' => '', 'ar' => '']);
        $image->fill([
            'collection' => $collection,
            'path' => $path,
            'disk' => 'public',
            'mime' => 'image/jpeg',
            'is_active' => $active,
            'sort_order' => $order,
        ]);
        $image->save();

        return $image;
    }
}
