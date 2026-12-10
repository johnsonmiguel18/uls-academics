<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** University-wide accreditation and rankings: each entry is shown on Academics, Global or both. */
class RecognitionsSiteToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteContentSeeder::class);
    }

    private function items(array $items): void
    {
        $setting = SiteSetting::query()->first();
        $data = $setting->data;
        $data['recognitions']['items'] = $items;
        $setting->update(['data' => $data]);
    }

    public function test_each_entry_shows_only_on_the_sites_it_is_switched_on_for(): void
    {
        $this->items([
            ['name' => 'Global Only Ranking', 'show_academics' => false, 'show_global' => true],
            ['name' => 'Academics Only Award', 'show_academics' => true, 'show_global' => false],
            ['name' => 'Older Entry Without Switches'],
        ]);

        $this->get(route('global.home'))->assertOk()
            ->assertSee('id="recognitions"', false)
            ->assertSee('<h2 id="recognitions-heading">Accreditation, rankings and recognition</h2>', false)
            ->assertSee('Global Only Ranking')->assertSee('Older Entry Without Switches')
            ->assertDontSee('Academics Only Award');

        $this->get(route('academics.index'))->assertOk()
            ->assertSee('id="recognitions"', false)
            ->assertSee('Academics Only Award')->assertSee('Older Entry Without Switches')
            ->assertDontSee('Global Only Ranking');
    }

    public function test_the_section_is_left_out_when_no_entry_is_switched_on_for_the_site(): void
    {
        $this->items([['name' => 'Hidden Everywhere', 'show_academics' => false, 'show_global' => false]]);

        foreach ([route('global.home'), route('academics.index')] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('id="recognitions"', false)
                ->assertDontSee('Hidden Everywhere');
        }
    }

    public function test_existing_sites_get_the_global_section_once_after_opportunities(): void
    {
        $setting = SiteSetting::query()->first();
        $data = $setting->data;
        $data['global']['sections'] = array_values(array_filter($data['global']['sections'], fn ($s) => $s['type'] !== 'recognitions'));
        $setting->update(['data' => $data]);

        $migration = require database_path('migrations/2026_12_11_100000_add_recognitions_to_global_sections.php');
        $migration->up();
        $migration->up(); // already there: no second copy

        $types = array_column(json_decode(DB::table('site_settings')->value('data'), true)['global']['sections'], 'type');
        $this->assertSame(['pathways', 'about', 'partners', 'opportunities', 'recognitions', 'sdg', 'stories', 'faq', 'connect'], $types);

        $migration->down();
        $this->assertNotContains('recognitions', array_column(json_decode(DB::table('site_settings')->value('data'), true)['global']['sections'], 'type'));
    }
}
