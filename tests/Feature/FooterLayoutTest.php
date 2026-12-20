<?php

namespace Tests\Feature;

use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_contains_only_contact_details_and_social_links(): void
    {
        $html = $this->get('/fa')->assertOk()->getContent();

        preg_match('/<footer class="pm-footer">(.*?)<\/footer>/s', $html, $matches);
        $footer = $matches[1] ?? '';

        $this->assertStringContainsString('ارتباط با ما', $footer);
        $this->assertStringContainsString('ما را دنبال کنید', $footer);
        $this->assertStringNotContainsString('mailto:', $footer);
        $this->assertStringNotContainsString('خدمات ما', $footer);
        $this->assertStringNotContainsString('لینک‌های سریع', $footer);
        $this->assertStringNotContainsString('پردیس متر', $footer);
        $this->assertStringNotContainsString('پروژه‌های ملکی', $footer);
        $this->assertStringNotContainsString('پنل سرمایه‌گذار', $footer);
        $this->assertStringNotContainsString('اخبار و مقالات', $footer);
        $this->assertStringContainsString('بامبو وب', $footer);
    }
    public function test_social_links_render_as_platform_logos_instead_of_text_labels(): void
    {
        foreach (['instagram', 'telegram', 'whatsapp'] as $index => $platform) {
            SocialLink::query()->create([
                'platform' => $platform,
                'url' => 'https://' . $platform . '.com/pardismeter',
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }

        $html = $this->get('/fa')->assertOk()->getContent();
        preg_match('/<footer class="pm-footer">(.*?)<\\/footer>/s', $html, $matches);
        $footer = $matches[1] ?? '';

        $this->assertStringContainsString('aria-label="اینستاگرام"', $footer);
        $this->assertStringContainsString('aria-label="تلگرام"', $footer);
        $this->assertStringContainsString('aria-label="واتساپ"', $footer);
        $this->assertStringContainsString('M12 2.2c3.2', $footer);
        $this->assertStringContainsString('M21.9 4.3', $footer);
        $this->assertStringContainsString('M17.5 14.4', $footer);
        $this->assertStringNotContainsString('>اینستاگرام</a>', $footer);
        $this->assertStringNotContainsString('>تلگرام</a>', $footer);
        $this->assertStringNotContainsString('>واتساپ</a>', $footer);
    }

}
