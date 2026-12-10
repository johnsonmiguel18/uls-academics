@extends('layouts.app')

@use('App\Support\Site')

{{-- Error pages other than 404 (500, 503, 419, 429), one per errors/<code>.blade.php. Shown when APP_DEBUG is off.
     Text: Site settings → Finder, news, error pages → Other error pages. --}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    $page = [503 => 'maintenance', 419 => 'expired', 429 => 'too_many'][$code] ?? 'server';
    $text = fn (string $key, array $replace = []) => Site::text("errors.$page.$key", $replace);
    // "Try again" reloads the page; after a form (POST) it goes back to the page with the form.
    $retry = request()->isMethod('GET') ? request()->fullUrl() : url()->previous();
@endphp

@section('title', $text('heading') . ' | ' . Site::text('contact.site_name'))

@section('content')
<main class="ac-page">
    <section class="ac-hero ac-hero-compact">
        <div class="ac-container">
            @if ($text('kicker'))<p class="ac-kicker">{{ $text('kicker') }}</p>@endif
            <h1>{{ $text('heading') }}</h1>
        </div>
    </section>
    <section class="ac-section">
        <div class="ac-container ac-error-body">
            @if ($text('text'))<p class="ac-prose">{{ $text('text') }}</p>@endif
            <div class="ac-hero-actions">
                @if (Site::text('errors.labels.retry'))<a class="ac-button" href="{{ $retry }}">{{ Site::text('errors.labels.retry') }}</a>@endif
                @if (Site::text('errors.labels.home') && rtrim($retry, '/') !== rtrim(route('academics.index'), '/'))<a class="ac-button ac-button-ghost" href="{{ route('academics.index') }}">{{ Site::text('errors.labels.home') }}</a>@endif
            </div>
            @if ($page === 'server' && Site::text('errors.labels.reference'))
                <p class="ac-small ac-muted">{{ Site::text('errors.labels.reference', ['reference' => \App\Support\ErrorReference::current()]) }}</p>
            @endif
        </div>
    </section>
</main>
@endsection
