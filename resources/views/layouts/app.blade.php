@use('App\Support\Site')
@php
    // Global Engagement pages pass ['area' => 'global'] to get their own name, menu and button.
    $isGlobal = ($area ?? null) === 'global';
    // The logo always goes to the Academics home, also on Global pages (their menu only links within the page).
    $homeUrl = route('academics.index');
    $homeLabel = Site::text('a11y.home_link', ['name' => Site::text('header.brand_label') ?: Site::text('contact.site_name')]);
    $brandLabel = Site::text($isGlobal ? 'global.brand_label' : 'header.brand_label');
    $menuLinks = Site::get($isGlobal ? 'global.menu' : 'header.menu', []);
    // Relative links ("/programs") belong to the Academics site, also when shown on the Global subdomain.
    $linkUrl = fn (?string $u) => match (true) {
        str_starts_with((string) $u, '#'), (bool) preg_match('#^[a-z]+:#i', (string) $u) => $u,
        (bool) config('app.global_domain') => rtrim(config('app.url'), '/') . '/' . ltrim((string) $u, '/'),
        default => url($u ?: '/'),
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', Site::text('contact.site_name'))</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @if (config('app.asset_url'))
        <link rel="preconnect" href="{{ config('app.asset_url') }}" crossorigin>
    @endif

    {{-- Core styles on every page. Pages add their own: 'base-styles' load before the core (news pages
         reuse the main website's styles), 'styles' after it. --}}
    @stack('base-styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/academics.css') }}">
    @stack('styles')
    {{-- Colors from the admin (colleges, SDGs) and page photos as classes, with the CSP nonce: no style="..."
         attributes, so the Content-Security-Policy needs no 'unsafe-inline' (App\Support\Theme). --}}
    <style nonce="{{ Vite::cspNonce() }}">{!! \App\Support\Theme::css() !!}@stack('inline-styles')</style>
    {{-- Site scripts (resources/js/site.js), built and obfuscated by "npm run build". --}}
    @if (\App\Support\Asset::viteReady())
        @vite('resources/js/site.js')
    @endif
    @stack('head')
</head>
<body class="ac-body" @if ((int) Site::get('performance.vitals_sample_rate', 0) > 0) data-vitals-rate="{{ (int) Site::get('performance.vitals_sample_rate') }}" data-vitals-url="{{ route('vitals') }}" @endif>
    <a class="ac-skip" href="#content">{{ Site::text('a11y.skip_link') }}</a>

    <header class="ac-site-header">
        @if (Site::text('header.topbar_link_label') || Site::get('header.show_contact') || $isGlobal)
            <div class="ac-topbar">
                <div class="ac-container">
                    {{-- Global pages: ways back to the previous page (menu.js shows it when there is one), the Academics
                         home and the main website. Labels: Site settings, Global engagement, Labels (back_*). --}}
                    @if ($isGlobal)<nav class="ac-topbar-back" aria-label="{{ Site::text('global.labels.back_nav') }}">
                        <button type="button" data-back hidden><span aria-hidden="true">←</span> {{ Site::text('global.labels.back_previous') }}</button>
                        <a href="{{ route('academics.index') }}"><span aria-hidden="true">←</span> {{ Site::text('global.labels.back_academics') }}</a>
                    @endif
                    @if (Site::text('header.topbar_link_label') && Site::text('contact.main_site_url'))
                        <a href="{{ Site::text('contact.main_site_url') }}">{{ Site::text('header.topbar_link_label') }} <span aria-hidden="true">↗</span></a>
                    @endif
                    @if ($isGlobal)</nav>@endif
                    @if (Site::get('header.show_contact'))
                        <span>
                            {{ Site::text('contact.address') }}
                            @if (Site::text('contact.phone')) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', Site::text('contact.phone')) }}">{{ Site::text('contact.phone') }}</a>@endif
                        </span>
                    @endif
                </div>
            </div>
        @endif
        <div class="ac-container ac-masthead">
            <a class="ac-brand" href="{{ $homeUrl }}" @if ($homeLabel) aria-label="{{ $homeLabel }}" @endif>
                <img src="{{ Site::logo() }}" alt="" width="48" height="48">
                @include('partials.wordmark', ['class' => 'ac-wordmark'])
                @if ($brandLabel && ! $isGlobal)<span class="ac-brand-label">{{ $brandLabel }}</span>@endif
            </a>
            {{-- On Global pages the section name sits next to the logo, outside the link to the Academics home. --}}
            @if ($brandLabel && $isGlobal)<span class="ac-brand-label">{{ $brandLabel }}</span>@endif

            <button class="ac-nav-toggle" type="button" aria-expanded="false" aria-controls="acNav" aria-label="{{ Site::text('a11y.open_menu') }}">
                <span></span>
            </button>

            <nav class="ac-nav" id="acNav" aria-label="{{ Site::text('a11y.main_navigation') }}">
                {{-- Offerings: every published unit, grouped by level. A level with one unit (Graduate School, Basic
                     Education) is a plain link; one with several (the colleges) gets its heading. --}}
                @if (! $isGlobal && Site::text('header.colleges_menu_label') && $navOfferings)
                    <details class="ac-nav-colleges">
                        <summary>{{ Site::text('header.colleges_menu_label') }}</summary>
                        <ul>
                            @foreach ($navOfferings as $group)
                                @if (count($group['units']) === 1)
                                    <li><a href="{{ route('academics.college', $group['units'][0]['slug']) }}">{{ $group['units'][0]['name'] }}</a></li>
                                @else
                                    <li class="ac-nav-group">
                                        <span class="ac-nav-group-heading" id="acNavGroup{{ $loop->index }}">{{ $group['heading'] }}</span>
                                        <ul aria-labelledby="acNavGroup{{ $loop->index }}">
                                            @foreach ($group['units'] as $navCollege)
                                                <li><a href="{{ route('academics.college', $navCollege['slug']) }}">{{ $navCollege['name'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </details>
                @endif
                @foreach ($menuLinks as $link)
                    <a href="{{ $linkUrl($link['url'] ?? '/') }}" @if ($linkUrl($link['url'] ?? '/') === url()->current()) aria-current="page" @endif>{{ $link['label'] ?? '' }}</a>
                @endforeach
                @if ($isGlobal && Site::text('global.menu_button'))
                    <a class="ac-button ac-button-light ac-nav-enroll" href="#connect">{{ Site::text('global.menu_button') }}</a>
                @endif
                @if (! $isGlobal && Site::text('header.search_placeholder'))
                    <form class="ac-nav-search" action="{{ route('academics.programs') }}" method="get" role="search" aria-label="{{ Site::text('header.search_placeholder') }}">
                        <label class="sr-only" for="acNavSearch">{{ Site::text('header.search_placeholder') }}</label>
                        <input id="acNavSearch" type="search" name="q" placeholder="{{ Site::text('header.search_placeholder') }}" autocomplete="off" data-suggest="{{ route('search.suggestions') }}" data-suggest-label="{{ \App\Support\Site::text('a11y.search_suggestions') }}" data-suggest-results="{{ \App\Support\Site::text('a11y.search_results') }}" data-suggest-none="{{ \App\Support\Site::text('a11y.search_none') }}">
                    </form>
                @endif
                @if (! $isGlobal && Site::text('header.enroll_label') && Site::text('contact.enroll_url'))
                    <a class="ac-button ac-button-light ac-nav-enroll" href="{{ Site::text('contact.enroll_url') }}" rel="noopener">{{ Site::text('header.enroll_label') }} <span aria-hidden="true">↗</span></a>
                @endif
            </nav>

        </div>
    </header>
    {{-- Mobile menu (resources/js/menu.js, obfuscated by the build): inline so it works while site.js is missing, stale
         or still loading. The button's class is not the old ".ac-menu-toggle", so an older site.js cannot toggle it twice. --}}
    <script nonce="{{ Vite::cspNonce() }}">{!! \App\Support\Asset::inlineScript('resources/js/menu.js') !!}</script>

    {{-- tabindex="-1": "Skip to content" moves keyboard focus here in every browser --}}
    <div id="content" tabindex="-1">
        @yield('content')
    </div>

    <footer class="ac-footer">
        <div class="ac-container ac-footer-grid">
            <div>
                <a class="ac-brand" href="{{ $homeUrl }}" @if ($homeLabel) aria-label="{{ $homeLabel }}" @endif>
                    <img src="{{ Site::logo() }}" alt="" width="48" height="48" loading="lazy">
                    @include('partials.wordmark', ['class' => 'ac-wordmark'])
                </a>
                @if (Site::text('footer.about'))<p>{{ Site::text('footer.about') }}</p>@endif
            </div>
            @if (Site::text('footer.colleges_heading') && $navColleges)
                <div>
                    <h2>{{ Site::text('footer.colleges_heading') }}</h2>
                    <ul>
                        @foreach ($navColleges as $navCollege)
                            <li><a href="{{ route('academics.college', $navCollege['slug']) }}">{{ $navCollege['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @foreach (Site::get('footer.columns', []) as $column)
                <div>
                    <h2>{{ $column['heading'] ?? '' }}</h2>
                    <ul>
                        @foreach ($column['links'] ?? [] as $link)
                            <li><a href="{{ $linkUrl($link['url'] ?? '/') }}">{{ $link['label'] ?? '' }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        @if (Site::text('footer.copyright'))
            <div class="ac-container ac-footer-bottom">
                <span>{{ Site::text('footer.copyright', ['year' => date('Y')]) }}</span>
            </div>
        @endif
    </footer>

    <button type="button" class="back-to-top" id="backToTop" aria-label="{{ Site::text('header.back_to_top') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    </button>

    @stack('scripts')

</body>
</html>
