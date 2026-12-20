<?php

namespace Tests\\Feature;

use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class FooterLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_contains_only_contact_details_and_social_links(): void
    {
        $html = $this->get('/fa')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<footer class="pm-footer">(.*?)<\\/footer>/s', $html);
        preg_match('/<footer class="pm-footer">(.*?)<\\/footer>/s', $html, $matches);
        $footer = $matches[1] ?? '';

        $this->assertStringContainsString('ارتباط با ما', $footer);
        $this->assertStringContainsString('ما را دنبال کنید', $footer);
        $this->assertStringNotContainsString('خدمات ما', $footer);
        $this->assertStringNotContainsString('لینک‌های سریع', $footer);
        $this->assertStringNotContainsString('پردیس متر', $footer);
        $this->assertStringNotContainsString('پروژه‌های ملکی', $footer);
        $this->assertStringNotContainsString('پنل سرمایه‌گذار', $footer);
        $this->assertStringNotContainsString('اخبار و مقالات', $footer);
    }
}
