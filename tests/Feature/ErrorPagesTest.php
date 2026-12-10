<?php

namespace Tests\Feature;

use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Error pages in the site's design, with text from Site settings, when APP_DEBUG is off. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteContentSeeder::class);
        config(['app.debug' => false]);

        Route::middleware('web')->group(function () {
            Route::get('/_test/broken', fn () => throw new \RuntimeException('Secret database detail'));
            Route::get('/_test/down', fn () => abort(503));
            Route::post('/_test/expired', fn () => throw new TokenMismatchException);
            Route::get('/_test/busy', fn () => throw new ThrottleRequestsException);
        });
    }

    public function test_a_server_error_shows_a_friendly_page_with_a_reference_that_is_in_the_log(): void
    {
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $message) use (&$logged) {
            $logged[] = $message->context['reference'] ?? null;
        });

        $html = $this->get('/_test/broken')->assertStatus(500)
            ->assertSee('<h1>Something went wrong on our side</h1>', false)
            ->assertSee('href="'.url('/_test/broken').'">Try again</a>', false)
            ->assertSee('Academics home')
            ->assertDontSee('Secret database detail')
            ->assertDontSee('RuntimeException')
            ->getContent();

        $this->assertMatchesRegularExpression('/Reference: ([0-9A-F]{8})/', $html);
        preg_match('/Reference: ([0-9A-F]{8})/', $html, $match);
        $this->assertContains($match[1], $logged);
    }

    public function test_maintenance_expired_forms_and_too_many_requests_have_their_own_text(): void
    {
        $this->get('/_test/down')->assertStatus(503)
            ->assertSee('<h1>The site is being updated</h1>', false)
            ->assertDontSee('Reference:');

        // After a form, "Try again" goes back to the page with the form.
        $this->post('/_test/expired', [], ['referer' => url('/global')])->assertStatus(419)
            ->assertSee('<h1>This page has expired</h1>', false)
            ->assertSee('href="'.url('/global').'">Try again</a>', false);

        $this->get('/_test/busy')->assertStatus(429)
            ->assertSee('<h1>Please wait a moment</h1>', false);
    }

    public function test_the_text_comes_from_site_settings(): void
    {
        $setting = \App\Models\SiteSetting::query()->first();
        $data = $setting->data;
        $data['errors']['server']['heading'] = 'Edited in the admin';
        $setting->update(['data' => $data]);

        $this->get('/_test/broken')->assertStatus(500)->assertSee('<h1>Edited in the admin</h1>', false);
    }
}
