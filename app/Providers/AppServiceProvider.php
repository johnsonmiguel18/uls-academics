<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\News;
use App\Observers\ContentActivityObserver;
use App\Observers\UserActivityObserver;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
use App\Services\ActivityLogger;
use App\Observers\RolePermissionActivityObserver;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Compiled templates: a private temp folder when storage/framework/views cannot be written (App\Support\WritableStorage).
        config(['view.compiled' => \App\Support\WritableStorage::viewsPath(config('view.compiled') ?: storage_path('framework/views'))]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Thumbnails ahead of time: when a save changes a field holding an uploaded JPEG or PNG, its WebP copies are
        // made now (about 0.2 s per image), so the first visitor does not wait for them. Never blocks a save.
        Event::listen('eloquent.saved: *', function (string $event, array $models): void {
            foreach ($models as $model) {
                // New records: every field; updates: only what changed.
                foreach ($model->wasRecentlyCreated ? $model->getAttributes() : $model->getChanges() as $value) {
                    if (is_string($value) && preg_match('/\.(jpe?g|png)$/i', $value) && ! str_contains($value, '..')) {
                        try {
                            \App\Support\Thumb::warm($value);
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                }
            }
        });

        // Proxies in front of the site (TRUSTED_PROXIES), so HTTPS and the visitor's IP are seen correctly.
        if (filled(config('security.trusted_proxies'))) {
            \Illuminate\Http\Middleware\TrustProxies::at(config('security.trusted_proxies') === '*'
                ? '*'
                : array_map('trim', explode(',', config('security.trusted_proxies'))));
        }

        News::observe(ContentActivityObserver::class);
        // Academics content is edited by many college admins: keep an audit trail.
        foreach ([\App\Models\College::class, \App\Models\Department::class, \App\Models\Program::class, \App\Models\FacultyMember::class, \App\Models\Document::class] as $model) {
            $model::observe(ContentActivityObserver::class);
        }
        User::observe(UserActivityObserver::class);

        // Every change to public content refreshes cached pages, menus, lists and settings.
        foreach ([\App\Models\College::class, \App\Models\Department::class, \App\Models\Program::class, \App\Models\Accreditation::class,
            \App\Models\FacultyMember::class, \App\Models\AcademicEvent::class, \App\Models\Document::class, News::class,
            \App\Models\SiteSetting::class, \App\Models\Term::class] as $model) {
            $model::observe(\App\Observers\ContentChangedObserver::class);
        }

        // Catch N+1 queries during development and tests (a missing ->with() fails loudly).
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! $this->app->isProduction());

        // Header and footer both list the published colleges (one small query per page). The header's Offerings menu
        // groups them by level (College, Graduate School, Basic Education), the groups in the order of their first unit
        // in the Colleges list. A group's heading: Site settings (header.offerings_headings), else the level's name.
        View::composer('layouts.app', function ($view) {
            $colleges = \Illuminate\Support\Facades\Cache::rememberForever(
                'nav-colleges:v2:' . \App\Support\ContentVersion::current(),
                fn () => \App\Models\College::published()->get(['name', 'slug', 'level'])->map->only('name', 'slug', 'level')->all(),
            );

            $view->with('navColleges', $colleges)->with('navOfferings', collect($colleges)
                ->groupBy(fn (array $college) => (string) $college['level'])
                ->map(fn ($units, string $level) => [
                    'heading' => \App\Support\Site::text("header.offerings_headings.$level") ?: \App\Models\Term::label('level', $level),
                    'units' => $units->all(),
                ])
                ->values()->all());
        });
        Role::observe(RolePermissionActivityObserver::class);
        Permission::observe(RolePermissionActivityObserver::class);

            Event::listen(Login::class, function (Login $event): void {
    app(ActivityLogger::class)->record(
        'auth.login',
        'User successfully logged in.',
        $event->user instanceof \Illuminate\Database\Eloquent\Model
            ? $event->user
            : null,
        ['guard' => $event->guard]
    );
});

Event::listen(Logout::class, function (Logout $event): void {
    app(ActivityLogger::class)->record(
        'auth.logout',
        'User logged out.',
        $event->user instanceof \Illuminate\Database\Eloquent\Model
            ? $event->user
            : null,
        ['guard' => $event->guard]
    );
});

Event::listen(Failed::class, function (Failed $event): void {
    app(ActivityLogger::class)->record(
        'auth.failed',
        'A login attempt failed.',
        $event->user instanceof \Illuminate\Database\Eloquent\Model
            ? $event->user
            : null,
        ['guard' => $event->guard]
    );
});
    }
}
