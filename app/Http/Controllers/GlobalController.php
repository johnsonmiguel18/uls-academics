<?php

namespace App\Http\Controllers;

use App\Models\College;
use App\Models\News;
use App\Models\PartnershipInquiry;
use App\Support\Partners;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Global Engagement & Linkages (global.<domain>, or /global without GLOBAL_DOMAIN).
 * Texts and sections: Site settings → Global engagement. Partners: each college's partner list
 * plus the university-wide list in those settings, so a partner is entered once.
 */
class GlobalController extends Controller
{
    public function index()
    {
        $sections = Site::sections('global');
        $partners = isset($sections['partners']) ? self::partners() : collect();

        $stories = isset($sections['stories'])
            ? News::query()->published()
                ->when(Site::get('global.story_categories'), fn ($q, $categories) => $q->whereIn('category', $categories))
                ->latest('published_at')
                ->take((int) ($sections['stories']['limit'] ?? 3))
                ->get()
            : collect();

        return view('global.index', [
            'sections' => $sections,
            'partners' => $partners,
            'stats' => [
                'partners' => $partners->count(),
                'local' => $partners->where('scope', 'local')->count(),
                'international' => $partners->where('scope', 'international')->count(),
                'colleges' => $partners->pluck('college')->filter()->unique('id')->count(),
            ],
            'colleges' => $partners->pluck('college')->filter()->unique('id')->sortBy('sort_order')->values(),
            'stories' => $stories,
            'recognitions' => isset($sections['recognitions'])
                ? array_slice(AcademicsController::recognitions('global'), 0, (int) ($sections['recognitions']['limit'] ?? 6))
                : [],
        ]);
    }

    public function inquire(Request $request)
    {
        // Bots fill the hidden "website" field; pretend success so they move on.
        if ($request->filled('website')) {
            return redirect(route('global.home').'#connect')->with('inquiry_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'organization' => ['nullable', 'string', 'max:190'],
            'interest' => ['nullable', 'string', 'in:'.implode(',', array_keys(Site::get('global.interests', [])))],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        PartnershipInquiry::create($data);

        return redirect(route('global.home').'#connect')->with('inquiry_sent', true);
    }

    /** One partner's page: its details and the stories and events that mention it (App\Support\Partners). */
    public function partner(string $slug)
    {
        $partner = Partners::find($slug);
        abort_unless($partner, 404);

        // Announcements and research get their own lists; every other category counts as news.
        $stories = Partners::stories($partner);

        return view('global.partner', [
            'partner' => $partner,
            'groups' => array_filter([
                'news' => $stories->reject(fn ($s) => in_array($s->category, ['announcement', 'research'], true))->values(),
                'announcements' => $stories->where('category', 'announcement')->values(),
                'research' => $stories->where('category', 'research')->values(),
            ], fn ($group) => $group->isNotEmpty()),
            'events' => Partners::events($partner),
        ]);
    }

    /** Every published partner (App\Support\Partners). */
    public static function partners(): Collection
    {
        return Partners::all();
    }
}
