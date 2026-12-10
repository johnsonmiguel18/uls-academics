<?php

namespace Tests\Feature;

use App\Models\AcademicEvent;
use App\Models\College;
use App\Models\News;
use App\Models\SiteSetting;
use App\Support\Partners;
use Database\Seeders\GlobalPartnersSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Each partner's page (/global/partners/{name}): its stories, announcements, research and events. */
class PartnerPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteContentSeeder::class);

        $setting = SiteSetting::query()->first();
        $data = $setting->data;
        $data['global']['partners'] = [
            ['name' => 'Universidade da Paz (UNPAZ)', 'type' => 'Partner university', 'scope' => 'international', 'country' => 'Timor-Leste'],
            ['name' => 'Panpacific University', 'aliases' => 'Panpacific, PU Urdaneta', 'scope' => 'local'],
        ];
        $setting->update(['data' => $data]);
    }

    private function story(string $slug, string $category, array $extra = []): News
    {
        return News::create($extra + ['title' => "Story $slug", 'slug' => $slug, 'category' => $category, 'content' => 'Body',
            'status' => 'published', 'published_at' => now()->subDay()]);
    }

    public function test_cards_link_to_the_partner_page(): void
    {
        $this->get(route('global.home'))->assertOk()
            ->assertSee('class="ac-partner-link" href="'.route('global.partner', 'universidade-da-paz-unpaz').'"', false)
            ->assertSee('News and events');
    }

    public function test_the_page_lists_stories_by_kind_and_events_that_mention_the_partner(): void
    {
        $this->story('exchange', 'linkages', ['title' => 'Faculty exchange with UNPAZ begins']);         // short name in brackets
        $this->story('notice', 'announcement', ['excerpt' => 'Visitors from Universidade da Paz arrive.']); // name without the bracket
        $this->story('paper', 'research', ['tags' => ['Universidade da Paz (UNPAZ)']]);                   // tagged
        $this->story('unrelated', 'research', ['title' => 'UNPAZZLE puzzle club']);                          // not a whole word
        $this->story('draft', 'linkages', ['title' => 'UNPAZ draft', 'status' => 'draft']);                 // not published
        AcademicEvent::create(['title' => 'MOA signing with UNPAZ', 'starts_at' => now()->addWeek(), 'is_published' => true]);
        AcademicEvent::create(['title' => 'UNPAZ visit (hidden)', 'starts_at' => now()->addWeek(), 'is_published' => false]);

        $response = $this->get(route('global.partner', 'universidade-da-paz-unpaz'))->assertOk();
        $groups = $response->viewData('groups');
        $this->assertSame(['news', 'announcements', 'research'], array_keys($groups));
        $this->assertSame(['exchange'], $groups['news']->pluck('slug')->all());
        $this->assertSame(['notice'], $groups['announcements']->pluck('slug')->all());
        $this->assertSame(['paper'], $groups['research']->pluck('slug')->all());
        $this->assertSame(['MOA signing with UNPAZ'], $response->viewData('events')->pluck('title')->all());
        $response->assertSee('<h1>Universidade da Paz (UNPAZ)</h1>', false)
            ->assertSee('Partner university · Timor-Leste · International')
            ->assertDontSee('UNPAZZLE')->assertDontSee('UNPAZ draft');
    }

    public function test_also_known_as_names_match_and_an_empty_page_points_to_the_inquiry_form(): void
    {
        $this->get(route('global.partner', 'panpacific-university'))->assertOk()
            ->assertSee('Nothing posted about this partnership yet')
            ->assertSee(route('global.home').'#connect', false);

        $this->story('pu', 'linkages', ['title' => 'Students visit PU Urdaneta']);
        $this->assertSame(['pu'], Partners::stories(Partners::find('panpacific-university'))->pluck('slug')->all());
    }

    public function test_a_partner_of_several_colleges_is_one_page_and_unknown_names_are_not_found(): void
    {
        foreach (['cit' => 'College of IT', 'cba' => 'College of Business'] as $slug => $name) {
            College::create(['name' => $name, 'slug' => $slug, 'status' => 'published',
                'partners' => [['name' => 'Isabela Chamber of Commerce', 'type' => $slug === 'cit' ? 'Industry partner' : null]]]);
        }

        $partner = Partners::find('isabela-chamber-of-commerce');
        $this->assertSame(['cba', 'cit'], $partner['colleges']->pluck('slug')->all()); // in college order (then name)
        $this->assertSame('Industry partner', $partner['type']);
        $this->get(route('global.partner', 'isabela-chamber-of-commerce'))->assertOk()
            ->assertSee('College of IT')->assertSee('College of Business');

        $this->get('/global/partners/no-such-partner')->assertNotFound();
        $this->get('/global/partners/Bad_Slug')->assertNotFound();
    }

    public function test_seeded_partners_without_a_logo_get_a_card_and_a_page(): void
    {
        Storage::fake('public');
        $this->seed(GlobalPartnersSeeder::class);
        $this->seed(GlobalPartnersSeeder::class); // adds missing names only

        $names = collect(SiteSetting::query()->first()->data['global']['partners'])->pluck('name');
        $this->assertSame(1, $names->filter(fn ($n) => $n === 'Quantum Computing Society of the Philippines (QCSP)')->count());
        $this->assertSame(1, $names->filter(fn ($n) => $n === 'Panpacific University')->count()); // existing entry kept, not doubled

        $url = route('global.partner', 'quantum-computing-society-of-the-philippines-qcsp');
        $this->get(route('global.home'))->assertOk()
            ->assertSee('Quantum Computing Society of the Philippines (QCSP)')
            ->assertSee('class="ac-partner-link" href="'.$url.'"', false);
        $this->get($url)->assertOk()
            ->assertSee('<h1>Quantum Computing Society of the Philippines (QCSP)</h1>', false)
            ->assertSee('Professional organization · Philippines · Local');
    }
}
