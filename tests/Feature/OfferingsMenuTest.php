<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\SiteSetting;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The header's Offerings menu: every published unit, grouped by level, in the order of the Colleges list. */
class OfferingsMenuTest extends TestCase
{
    use RefreshDatabase;

    private function units(): void
    {
        foreach ([
            ['College of Nursing', 'nursing', 'undergraduate', 1],
            ['College of Law', 'law', 'undergraduate', 2],
            ['Graduate School', 'graduate-school', 'graduate', 3],
            ['Basic Education', 'basic-education', 'basic', 4],
            ['ETEEAP', 'eteeap', 'undergraduate', 5],
        ] as [$name, $slug, $level, $order]) {
            College::create(['name' => $name, 'slug' => $slug, 'level' => $level, 'status' => 'published', 'sort_order' => $order]);
        }
        College::create(['name' => 'Draft College', 'slug' => 'draft', 'level' => 'undergraduate', 'status' => 'draft']);
    }

    /** The menu's text, in order, one entry per line. */
    private function menu(): string
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<details class="ac-nav-colleges">(.*?)</details>#s', $html, $menu));

        return trim(preg_replace('/\s*\n\s*/', "\n", strip_tags($menu[1])));
    }

    public function test_colleges_get_a_heading_and_single_units_are_plain_links(): void
    {
        $this->seed(SiteContentSeeder::class);
        $this->units();

        $this->assertSame(
            "Offerings\nCollege\nCollege of Nursing\nCollege of Law\nETEEAP\nGraduate School\nBasic Education",
            $this->menu(),
        );

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('<span class="ac-nav-group-heading" id="acNavGroup0">College</span>', $html);
        $this->assertStringContainsString('<ul aria-labelledby="acNavGroup0">', $html);
        $this->assertStringContainsString('<li><a href="'.route('academics.college', 'graduate-school').'">Graduate School</a></li>', $html);
        $this->assertStringNotContainsString('Draft College', $html);
    }

    public function test_a_level_without_a_heading_uses_its_name_from_the_lists(): void
    {
        $this->seed(SiteContentSeeder::class);
        $this->units();
        College::create(['name' => 'Institute of Theology', 'slug' => 'theology', 'level' => 'graduate', 'status' => 'published', 'sort_order' => 6]);

        $setting = SiteSetting::first();
        $data = $setting->data;
        unset($data['header']['offerings_headings']['graduate']);
        $setting->update(['data' => $data]);

        // Two graduate units now: they get a heading, the level's name from Lists and categories.
        $this->assertStringContainsString("Graduate\nGraduate School\nInstitute of Theology", $this->menu());
    }

    public function test_the_old_default_label_becomes_offerings_and_an_edited_one_stays(): void
    {
        $migration = require database_path('migrations/2026_12_12_100000_rename_colleges_menu_to_offerings.php');

        SiteSetting::create(['data' => ['header' => ['colleges_menu_label' => 'Colleges']]]);
        $migration->up();
        $this->assertSame('Offerings', SiteSetting::first()->data['header']['colleges_menu_label']);
        $migration->down();
        $this->assertSame('Colleges', SiteSetting::first()->data['header']['colleges_menu_label']);

        SiteSetting::first()->update(['data' => ['header' => ['colleges_menu_label' => 'Our schools']]]);
        $migration->up();
        $this->assertSame('Our schools', SiteSetting::first()->data['header']['colleges_menu_label']);
    }
}
