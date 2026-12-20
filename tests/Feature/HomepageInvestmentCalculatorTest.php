<?php

namespace Tests\Feature;

use App\Models\RealEstateProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageInvestmentCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_a_calculator_between_why_section_and_latest_articles_for_open_priced_projects(): void
    {
        $project = new RealEstateProject();
        $project->setTranslations('title', [
            'fa' => 'پروژه آزمایشی ماشین‌حساب',
            'en' => 'Calculator test project',
            'ar' => 'مشروع اختبار الحاسبة',
        ]);
        $project->setTranslations('slug', [
            'fa' => 'calculator-test-project',
            'en' => 'calculator-test-project',
            'ar' => 'calculator-test-project',
        ]);
        $project->fill([
            'is_published' => true,
            'investment_status' => 'open',
            'base_price_per_meter' => 1500000,
            'min_investment_amount' => 5000000,
            'investable_area' => 120,
        ]);
        $project->save();

        $html = $this->get('/fa')->assertOk()
            ->assertSee('ماشین‌حساب خرید متری')
            ->assertSee('پروژه آزمایشی ماشین‌حساب')
            ->assertSee('محاسبه با مبلغ')
            ->assertSee('محاسبه با متراژ')
            ->assertSee('قیمت مبنا برای هر مترمربع')
            ->getContent();

        $why = strpos($html, 'چرا پردیس متر؟');
        $calculator = strpos($html, 'ماشین‌حساب خرید متری');
        $articles = strpos($html, 'آخرین اخبار و مقالات');

        $this->assertNotFalse($why);
        $this->assertNotFalse($calculator);
        $this->assertNotFalse($articles);
        $this->assertTrue($why < $calculator && $calculator < $articles);
        $this->assertStringContainsString('calculator-test-project', $html);
    }
}
