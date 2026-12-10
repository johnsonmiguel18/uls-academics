<?php

namespace Tests\Feature;

use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/**
 * The mobile menu button must not depend on a separate script file (public/build is not in git and can be missing
 * or stale): its script (resources/js/menu.js) is printed inline with the nonce, obfuscated when the build has it.
 */
class MobileMenuTest extends TestCase
{
    use RefreshDatabase;

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteContentSeeder::class);

        $this->public = sys_get_temp_dir().'/uls-menu-test-public-'.getmypid();
        File::copyDirectory(public_path('css'), $this->public.'/css');
        $this->app->usePublicPath($this->public);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->public);
        parent::tearDown();
    }

    /** A build with the given manifest entries, each file holding the given code. */
    private function build(array $files): void
    {
        $manifest = [];
        foreach ($files as $source => $code) {
            $file = 'assets/'.pathinfo($source, PATHINFO_FILENAME).'-test.js';
            File::ensureDirectoryExists($this->public.'/build/assets');
            File::put($this->public.'/build/'.$file, $code);
            $manifest[$source] = ['file' => $file, 'src' => $source, 'isEntry' => true];
        }
        File::put($this->public.'/build/manifest.json', json_encode($manifest));
    }

    /** The inline script after the header, which must carry this visit's nonce. */
    private function menuScript(): string
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('class="ac-nav-toggle"', $html);
        $this->assertStringNotContainsString('ac-menu-toggle', $html); // an older site.js would toggle it a second time

        preg_match('#</header>\s*(?:\{\{--.*?--\}\}\s*)?<script nonce="'.preg_quote(Vite::cspNonce(), '#').'">(.*?)</script>#s', $html, $match);
        $this->assertNotEmpty($match[1] ?? '', 'no inline menu script with the nonce after the header');

        return $match[1];
    }

    public function test_the_obfuscated_build_is_printed_inline(): void
    {
        $this->build(['resources/js/site.js' => 'site();', 'resources/js/menu.js' => 'obfuscatedMenu();']);

        $script = $this->menuScript();
        $this->assertStringContainsString('obfuscatedMenu();', $script);
        $this->assertStringNotContainsString("querySelector('.ac-nav-toggle')", $script);
        $this->assertStringStartsWith('(() => {', $script); // the obfuscator's helper names stay out of window
    }

    public function test_without_a_build_the_source_is_printed_inline(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('/build/assets/', $html);

        $this->assertStringContainsString("document.querySelector('.ac-nav-toggle')", $this->menuScript());
    }

    public function test_a_build_from_before_the_menu_script_falls_back_to_the_source(): void
    {
        $this->build(['resources/js/site.js' => 'site();']);

        $this->assertStringContainsString("document.querySelector('.ac-nav-toggle')", $this->menuScript());
        $this->assertStringNotContainsString('ac-menu-toggle', File::get(resource_path('js/site.js')));
    }
}
