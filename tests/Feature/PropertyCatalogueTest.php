<?php

namespace Tests\Feature;

use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpublished_projects_are_not_shown_in_the_public_catalogue(): void
    {
        $this->makeProject('draft-property', 'پروژه پیش‌نویس', false);

        $this->get('/fa/projects')
            ->assertOk()
            ->assertDontSee('پروژه پیش‌نویس');
    }

    public function test_homepage_shows_published_projects_even_when_none_is_marked_featured(): void
    {
        $this->makeProject('homepage-project', 'پروژه صفحه اصلی', true);

        $this->get('/fa')
            ->assertOk()
            ->assertSee('پروژه صفحه اصلی');
    }

    public function test_project_detail_only_shows_units_selected_for_public_display(): void
    {
        $project = $this->makeProject('published-property', 'ساختمان منتشرشده', true);

        $this->makeUnit($project, '101', true);
        $this->makeUnit($project, '102', false);

        $this->get('/fa/projects/published-property')
            ->assertOk()
            ->assertSee('ساختمان منتشرشده')
            ->assertSee('101')
            ->assertDontSee('102');
    }

    public function test_project_type_is_displayed_in_a_yellow_image_badge_on_homepage_and_catalogue(): void
    {
        $this->makeProject('residential-badge-project', 'ساختمان نشان مسکونی', true);

        foreach (['/fa', '/fa/projects'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('bg-[#f5b83d]', $html);
            $this->assertStringContainsString('مسکونی', $html);
            $this->assertStringNotContainsString('home-project-card__kind', $html);
        }
    }

    private function makeProject(string $slug, string $title, bool $published): RealEstateProject
    {
        $project = new RealEstateProject();
        $project->setTranslations('title', ['fa' => $title, 'en' => 'Published property', 'ar' => 'عقار منشور']);
        $project->setTranslations('slug', ['fa' => $slug, 'en' => $slug, 'ar' => $slug]);
        $project->setTranslations('short_description', [
            'fa' => 'توضیحات کوتاه',
            'en' => 'Short description',
            'ar' => 'وصف قصير',
        ]);
        $project->setTranslations('description', ['fa' => '', 'en' => '', 'ar' => '']);
        $project->setTranslations('address', ['fa' => '', 'en' => '', 'ar' => '']);
        $project->fill([
            'property_type' => 'residential',
            'status' => 'under_construction',
            'is_published' => $published,
            'is_featured' => false,
            'is_indexable' => false,
        ]);
        $project->save();

        return $project;
    }

    private function makeUnit(RealEstateProject $project, string $number, bool $listed): PropertyUnit
    {
        $unit = new PropertyUnit();
        $unit->fill([
            'real_estate_project_id' => $project->id,
            'unit_number' => $number,
            'unit_type' => 'apartment',
            'area' => 80,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'parking_count' => 1,
            'has_storage' => false,
            'has_balcony' => false,
            'status' => 'available',
            'is_listed' => $listed,
        ]);
        $unit->setTranslations('description', ['fa' => '', 'en' => '', 'ar' => '']);
        $unit->save();

        return $unit;
    }
}
