<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsLegacyLocaleMapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        SiteSettings::flush();

        parent::tearDown();
    }

    public function test_locale_maps_with_removed_languages_still_resolve_to_the_active_locale(): void
    {
        Setting::query()->create([
            'group' => 'general',
            'key' => 'site_name',
            'value' => [
                'fa' => 'پردیس متر',
                'en' => 'Pardis Meter',
                'ar' => 'بارديس متر',
                'ur' => 'پاردیس میٹر',
                'ps' => 'پردیس متر',
            ],
            'type' => 'translatable',
            'is_translatable' => true,
        ]);

        SiteSettings::flush();
        app()->setLocale('fa');

        $this->assertSame('پردیس متر', SiteSettings::get('site_name'));
        $this->assertSame('Pardis Meter', SiteSettings::get('site_name', null, 'en'));
        $this->assertSame('بارديس متر', SiteSettings::get('site_name', null, 'ar'));
    }

    public function test_homepage_renders_when_site_name_contains_removed_locale_entries(): void
    {
        Setting::query()->create([
            'group' => 'general',
            'key' => 'site_name',
            'value' => [
                'fa' => 'پردیس متر',
                'en' => 'Pardis Meter',
                'ar' => 'بارديس متر',
                'ur' => 'پاردیس میٹر',
                'ps' => 'پردیس متر',
            ],
            'type' => 'translatable',
            'is_translatable' => true,
        ]);

        SiteSettings::flush();

        $this->get('/fa')
            ->assertOk()
            ->assertSee('پردیس متر');
    }
}
