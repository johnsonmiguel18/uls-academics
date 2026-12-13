<?php

namespace App\Support;

use App\Models\AcademicEvent;
use App\Models\College;
use App\Models\News;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Partners of the university: each published college's partner list plus the university-wide list in Site settings
 * (Global engagement → Partners), so a partner is entered once. Each partner has a page (/global/partners/{slug})
 * with the stories and events that mention it: its name, the short name in brackets ("... (UNPAZ)"), or one of its
 * "Also known as" names, in a story's title, summary, text or tags, or in an event's title, place or description.
 */
class Partners
{
    /** Every published partner, with its page slug: college partners first by college order, then university-wide ones. */
    public static function all(): Collection
    {
        return once(function () {
            $colleges = College::query()->published()->orderBy('sort_order')->get(['id', 'name', 'short_name', 'slug', 'sort_order', 'partners']);

            return $colleges
                ->flatMap(fn (College $college) => collect($college->partners ?? [])->map(fn ($p) => $p + ['college' => $college]))
                ->concat(collect(Site::get('global.partners', []))->map(fn ($p) => $p + ['college' => null]))
                ->filter(fn ($p) => filled($p['name'] ?? null) && Str::slug($p['name']) !== '')
                ->map(fn ($p) => ['scope' => $p['scope'] ?? 'local', 'slug' => Str::slug($p['name'])] + $p)
                ->values();
        });
    }

    /**
     * One partner by its slug. A partner listed by several colleges (or also university-wide) is one page:
     * the university-wide entry, or the first one, gives its details; 'colleges' lists every college with it.
     */
    public static function find(string $slug): ?array
    {
        $entries = self::all()->where('slug', $slug)->values();
        if ($entries->isEmpty()) {
            return null;
        }

        $main = $entries->firstWhere('college', null) ?? $entries->first();
        foreach (['logo', 'type', 'country', 'description', 'period', 'aliases', 'website'] as $field) {
            $main[$field] = filled($main[$field] ?? null) ? $main[$field] : $entries->pluck($field)->filter()->first();
        }
        $main['links'] = $entries->pluck('links')->filter()->flatten(1)->unique('url')->values()->all();
        $main['colleges'] = $entries->pluck('college')->filter()->unique('id')->values();
        $main['university_wide'] = $entries->contains(fn ($p) => $p['college'] === null);

        return $main;
    }

    /** Names a story or event may use for the partner: full name, name without the bracket, short name, aliases. */
    public static function terms(array $partner): array
    {
        $name = trim((string) $partner['name']);
        preg_match_all('/\(([^)]+)\)/', $name, $short);

        return collect([$name, trim(preg_replace('/\s*\([^)]*\)/', '', $name)), ...$short[1], ...explode(',', (string) ($partner['aliases'] ?? ''))])
            ->map(fn ($term) => trim($term))
            ->filter(fn ($term) => mb_strlen($term) >= 3) // "UCU" yes; one- or two-letter names would match too much
            ->unique(fn ($term) => mb_strtolower($term))
            ->values()
            ->all();
    }

    /** Published stories that mention the partner, newest first. */
    public static function stories(array $partner, int $limit = 30): Collection
    {
        $terms = self::terms($partner);
        if (! $terms) {
            return collect();
        }

        return News::query()->published()
            ->where(fn (Builder $q) => self::likeAny($q, ['title', 'excerpt', 'content', 'tags', 'keywords'], $terms))
            ->latest('published_at')
            ->take($limit * 3) // the word check below drops loose matches ("Panpacific" inside another word)
            ->get()
            ->filter(fn (News $news) => self::mentions($news->title.' '.$news->excerpt.' '.$news->plainText().' '.implode(' ', $news->tags ?? []), $terms))
            ->take($limit)
            ->values();
    }

    /** Published events that mention the partner: upcoming first (soonest first), then the past year (latest first). */
    public static function events(array $partner, int $limit = 12): Collection
    {
        $terms = self::terms($partner);
        if (! $terms) {
            return collect();
        }

        $events = AcademicEvent::query()->with('college')
            ->where('is_published', true)
            ->where('starts_at', '>=', now()->subYear())
            ->where(fn (Builder $q) => self::likeAny($q, ['title', 'description', 'location'], $terms))
            ->get()
            ->filter(fn (AcademicEvent $event) => self::mentions($event->title.' '.$event->description.' '.$event->location, $terms));

        $now = now();
        [$upcoming, $past] = $events->partition(fn ($e) => ($e->ends_at ?? $e->starts_at->copy()->endOfDay())->gte($now));

        return $upcoming->sortBy('starts_at')->concat($past->sortByDesc('starts_at'))->take($limit)->values();
    }

    private static function likeAny(Builder $query, array $columns, array $terms): void
    {
        foreach ($columns as $column) {
            foreach ($terms as $term) {
                $query->orWhere($column, 'like', '%'.$term.'%');
            }
        }
    }

    /** True when one of the names appears as a whole word or phrase (case-insensitive). */
    private static function mentions(string $text, array $terms): bool
    {
        foreach ($terms as $term) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'(?![\p{L}\p{N}])/iu', $text)) {
                return true;
            }
        }

        return false;
    }
}
