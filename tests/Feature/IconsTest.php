<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Program;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Icons are inline SVG (<x-ac-icon>), never emoji or symbol characters, so they look the same on every device. */
class IconsTest extends TestCase
{
    use RefreshDatabase;

    /** Arrows, stars, ticks and emoji pictographs that the templates used to print as icons. */
    private const SYMBOLS = '/[\x{2190}-\x{21FF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{1F000}-\x{1FAFF}]/u';

    public function test_public_pages_draw_their_icons_as_svg(): void
    {
        $this->seed(SiteContentSeeder::class);
        $college = College::create(['name' => 'College of Nursing', 'slug' => 'nursing', 'level' => 'undergraduate', 'status' => 'published', 'sort_order' => 1]);
        Program::create(['college_id' => $college->id, 'name' => 'BS Nursing', 'slug' => 'bs-nursing', 'level' => 'undergraduate', 'degree_type' => 'bachelor', 'status' => 'published']);

        foreach (['/', '/programs', '/programs/bs-nursing', '/colleges/nursing', '/sdgs', '/sdgs/4', '/news', '/global', '/no-such-page'] as $path) {
            $html = $this->get($path)->getContent();
            preg_match_all(self::SYMBOLS, preg_replace('#<script\b.*?</script>#s', '', $html), $found); // not inside scripts (JSON-LD data)
            $this->assertSame([], array_values(array_unique($found[0])), "symbol characters on $path");
        }

        $html = $this->get('/colleges/nursing')->getContent();
        $this->assertMatchesRegularExpression('#<svg class="ac-icon ac-icon-arrow-right" viewBox="0 0 24 24" aria-hidden="true" focusable="false">#', $html);
    }

    public function test_the_icon_component_is_decorative_and_takes_classes(): void
    {
        $svg = Blade::render('<x-ac-icon name="arrow-up-right" class="extra" />');

        $this->assertStringStartsWith('<svg class="ac-icon ac-icon-arrow-up-right extra" viewBox="0 0 24 24" aria-hidden="true" focusable="false">', $svg);
        $this->assertStringContainsString('<path d="M7 17 17 7"/>', $svg);
    }
}
