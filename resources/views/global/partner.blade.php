@extends('layouts.app', ['area' => 'global'])

@use('App\Support\Site')
@use('App\Models\Term')

{{-- One partner: its details and the stories, announcements, research and events that mention it
     (App\Support\Partners). Labels: Site settings → Global engagement → labels (partner_*). --}}
@php
    $label = fn (string $key, array $replace = []) => Site::text("global.labels.$key", $replace);
    $scope = Term::label('partner_scope', $partner['scope'] ?? 'local');
    $meta = array_filter([$partner['type'] ?? null, $partner['country'] ?? null, $scope]);
    $headings = ['news' => $label('partner_news'), 'announcements' => $label('partner_announcements'), 'research' => $label('partner_research')];
@endphp

@section('title', $partner['name'] . ' | ' . Site::text('global.meta_title'))

@include('academics.partials.seo', [
    'title' => $partner['name'] . ' | ' . Site::text('global.meta_title'),
    'description' => \Illuminate\Support\Str::limit($partner['description'] ?? $label('partner_empty_text', ['partner' => $partner['name']]), 160),
    'image' => $partner['logo'] ?? null,
])

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/academics-college.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/global.css') }}">
    @if ($groups)<link rel="stylesheet" href="{{ \App\Support\Asset::url('css/news-card.css') }}">@endif
@endpush

@section('content')
<main class="ac-page">
    <section class="ac-hero ac-hero-compact gl-partner-hero">
        <div class="ac-container">
            <nav class="ac-breadcrumb" aria-label="{{ Site::text('a11y.breadcrumb') }}">
                <a href="{{ route('global.home') }}">{{ Site::text('global.brand_label') }}</a>
                <a href="{{ route('global.home') }}#partners">{{ $label('partners_breadcrumb') }}</a>
                <span aria-current="page">{{ $partner['name'] }}</span>
            </nav>
            <div class="gl-partner-head">
                @if (! empty($partner['logo']))
                    <span class="gl-partner-mark"><img src="{{ asset('storage/' . ltrim($partner['logo'], '/')) }}" alt="" width="96" height="96" decoding="async"></span>
                @endif
                <div>
                    @if ($meta)<p class="ac-kicker">{{ implode(' · ', $meta) }}</p>@endif
                    <h1>{{ $partner['name'] }}</h1>
                    @if (! empty($partner['period']))<p class="gl-partner-period">{{ $partner['period'] }}</p>@endif
                </div>
            </div>
            @if (! empty($partner['description']))<p class="ac-lead">{{ $partner['description'] }}</p>@endif
            @if ($partner['colleges']->isNotEmpty() || $partner['university_wide'])
                <p class="gl-partner-colleges">
                    <span>{{ $label('partner_colleges') }}:</span>
                    @foreach ($partner['colleges'] as $college)
                        <a href="{{ route('academics.college', $college) }}#partners">{{ $college->name }}</a>@if (! $loop->last || $partner['university_wide']), @endif
                    @endforeach
                    @if ($partner['university_wide']){{ $label('university_wide') }}@endif
                </p>
            @endif
            @if (! empty($partner['website']) || $partner['links'])
                <div class="ac-hero-actions">
                    @if (! empty($partner['website']))@include('academics.partials.partner-visit', ['class' => 'ac-button ac-button-light'])@endif
                    @foreach ($partner['links'] as $link)
                        @if (! empty($link['url']))<a class="ac-button ac-button-outline-light" href="{{ $link['url'] }}" rel="noopener">{{ $link['label'] ?? $link['url'] }} <x-ac-icon name="arrow-up-right" /></a>@endif
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- News, Announcements, Research and Events side by side as columns of compact rows (one wide column when
         there is only one), so a partner with a few items fills the width instead of leaving it empty --}}
    @if ($groups || $events->isNotEmpty())
        <section class="ac-section gl-partner-feed">
            <div class="ac-container gl-partner-columns">
                @foreach ($groups as $key => $stories)
                    <div class="gl-partner-group">
                        <h2 class="gl-partner-col-head" id="partner-{{ $key }}-heading">{{ $headings[$key] }} <span>{{ $stories->count() }}</span></h2>
                        <div class="news-rows" role="list" aria-labelledby="partner-{{ $key }}-heading">
                            @foreach ($stories as $story)
                                <div role="listitem">@include('partials.news-card', ['story' => $story, 'variant' => 'row'])</div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if ($events->isNotEmpty())
                    <div class="gl-partner-group">
                        <h2 class="gl-partner-col-head" id="partner-events-heading">{{ $label('partner_events') }} <span>{{ $events->count() }}</span></h2>
                        @include('academics.partials.events', ['showCollege' => true])
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if (! $groups && $events->isEmpty())
        <section class="ac-section">
            <div class="ac-container">
                <div class="ac-empty gl-partner-empty">
                    <h2>{{ $label('partner_empty_heading') }}</h2>
                    <p>{{ $label('partner_empty_text', ['partner' => $partner['name']]) }}</p>
                    <a class="ac-button" href="{{ route('global.home') }}#connect">{{ $label('partner_contact') }}</a>
                </div>
            </div>
        </section>
    @endif

    <div class="ac-container gl-partner-back">
        <a class="ac-link" href="{{ route('global.home') }}#partners"><x-ac-icon name="arrow-left" /> {{ $label('partner_back') }}</a>
    </div>
</main>
@endsection
