{{-- "Visit now" link to a partner's website (partner cards and partner pages). Expects $partner and $class.
     Screen readers also hear whose website it is; the label falls back to the site's address when it is emptied. --}}
@php($visit = \App\Support\Site::text('global.labels.visit_website') ?: parse_url($partner['website'], PHP_URL_HOST))
<a class="{{ $class }}" href="{{ $partner['website'] }}" rel="noopener"><span>{{ $visit }}</span>@if (\App\Support\Site::text('a11y.partner_website', ['name' => $partner['name']]))<span class="sr-only"> {{ \App\Support\Site::text('a11y.partner_website', ['name' => $partner['name']]) }}</span>@endif<span class="ac-visit-end"><x-ac-icon name="chevrons-right" /></span></a>
