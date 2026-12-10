<?php

namespace Tests\Feature;

use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/** The mobile menu button must not depend on the Vite build (public/build is not in git and can be missing or stale). */
class MobileMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_menu_script_is_inline_with_the_nonce_even_without_the_build(): void
    {
        $this->seed(SiteContentSeeder::class);

        $public = sys_get_temp_dir().'/uls-menu-test-public-'.getmypid();
        File::copyDirectory(public_path('css'), $public.'/css');
        $this->app->usePublicPath($public); // no build/manifest.json here

        try {
            $html = $this->get('/')->assertOk()->getContent();
        } finally {
            File::deleteDirectory($public);
        }

        $this->assertStringNotContainsString('/build/assets/', $html);
        $this->assertStringContainsString('class="ac-nav-toggle"', $html);
        $this->assertMatchesRegularExpression(
            '#<script nonce="'.preg_quote(Vite::cspNonce(), '#').'">\s*\(\(\) => \{\s*const toggle = document\.querySelector\(\'\.ac-nav-toggle\'\)#',
            $html,
        );
        // The old class would let an older site.js build toggle the menu a second time (open, then shut again).
        $this->assertStringNotContainsString('ac-menu-toggle', $html);
        $this->assertStringNotContainsString('ac-menu-toggle', File::get(resource_path('js/site.js')));
    }
}
