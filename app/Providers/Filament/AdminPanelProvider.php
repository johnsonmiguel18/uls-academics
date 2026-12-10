<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatar;
use App\Http\Middleware\ValidateCsrfToken;
use App\Support\Asset;
use App\Support\Site;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\BasePage;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        // Save / Cancel stay visible at the bottom of long forms.
        BasePage::stickyFormActions();

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Every admin page uses the full width of the screen (the sign-in page keeps its own narrow card).
            ->maxContentWidth(Width::Full)
            ->login()
            ->brandName(fn (): string => Site::text('admin.brand_name') ?: config('app.name'))
        // Same seal + wordmark as the website header (resources/views/filament/brand.blade.php).
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.ico'))
            ->colors([
                // Same royal blue as the public site.
                'primary' => Color::hex('#192a8a'),
            ])

            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups(['Academics', 'News & Events', 'Global engagement', 'Site', 'System Administration'])
            // Initials drawn locally for users without a profile picture (no outside avatar service).
            ->defaultAvatarProvider(InitialsAvatar::class)
            // No ->spa(): with it, the browser's Back button could rebuild a page without Filament's
            // stylesheet (unstyled admin). Normal page loads are a little slower but always complete.
            // Light only, like the public site: no System/Light/Dark switcher in the user menu.
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            // Warn before leaving a form with unsaved changes (e.g. jumping to another story in the news editor).
            ->unsavedChangesAlerts()
            // ULS theme: plain CSS through render hooks, no Tailwind build needed.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '
                <link rel="stylesheet" href="'.Asset::url('css/admin.css').'">')
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): string => '
                <a class="uls-sidebar-site" href="'.url('/').'" target="_blank" rel="noopener" title="View public website">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/></svg>
                    <span class="uls-sidebar-site-label">View public website</span>
                </a>')
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn (): string => '
                <p class="uls-login-note">'.e(Site::text('admin.login_subheading')).'</p>')
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_END, fn (): string => '
                <p class="uls-login-footer">&copy; '.date('Y').' '.e(Site::text('contact.university_name')).' · '.e(Site::text('contact.address')).'</p>')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                ValidateCsrfToken::class, // without the XSRF-TOKEN cookie
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
