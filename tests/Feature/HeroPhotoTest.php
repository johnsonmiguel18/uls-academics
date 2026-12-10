<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Hero photos (home and Global): fill the whole banner when set, a placeholder with the seal when not. */
class HeroPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteContentSeeder::class);
    }

    private function set(array $values): void
    {
        $setting = SiteSetting::query()->first();
        $data = $setting->data;
        foreach ($values as $key => $value) {
            data_set($data, $key, $value);
        }
        $setting->update(['data' => $data]);
    }

    public function test_without_photos_both_heroes_show_the_placeholder(): void
    {
        foreach ([route('academics.index'), route('global.home')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('ac-hero-photo is-placeholder', false)
                ->assertDontSee('has-photo', false)
                ->assertDontSee('ac-hero-bg', false);
        }
    }

    public function test_a_photo_fills_the_banner_with_the_chosen_focus_and_a_sharp_large_copy(): void
    {
        Storage::fake('public');
        // A wide upload: the banner offers it at its own width next to the 480 and 960 px copies.
        $wide = imagecreatetruecolor(2400, 1200);
        ob_start();
        imagejpeg($wide);
        Storage::disk('public')->put('site/hero.jpg', ob_get_clean());

        $this->set(['home.hero_image' => 'site/hero.jpg', 'home.hero_image_alt' => 'Graduates at commencement', 'home.hero_image_position' => 'top',
            'global.hero.image' => 'site/hero.jpg', 'global.hero.image_position' => 'nonsense']);

        $this->get(route('academics.index'))->assertOk()
            ->assertSee('ac-hero ac-hero-home has-photo', false)
            ->assertSee('class="ac-hero-bg is-focus-top"', false)
            ->assertSee('alt="Graduates at commencement"', false)
            ->assertSee('sizes="100vw"', false)
            ->assertSee('thumbs/960/storage/site/hero.jpg.webp 960w', false)
            ->assertSee('storage/site/hero.jpg 2400w', false)
            ->assertDontSee('is-placeholder', false);

        // Global hero: same banner; an unknown focus falls back to the middle; no description means decorative.
        $this->get(route('global.home'))->assertOk()
            ->assertSee('ac-hero gl-hero has-photo', false)
            ->assertSee('class="ac-hero-bg is-focus-center"', false)
            ->assertSee('alt=""', false)
            ->assertDontSee('is-placeholder', false);
    }
}
