<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->spa()
            ->spaUrlExceptions([
                '*/admin/orders/*/invoice',
            ])
            ->darkMode(false)
            ->font('DM Sans')
            ->brandName('SKARDU ORCHARDS')
            ->brandLogo(asset('assets/brand/logo-primary.png'))
            ->darkModeBrandLogo(asset('assets/brand/logo-primary-ivory.png'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png'))
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->colors([
                'primary' => [
                    50 => '#FAF6F5',
                    100 => '#F3E9E7',
                    200 => '#E5D0CD',
                    300 => '#CEAEA9',
                    400 => '#9C6963',
                    500 => '#6A3737',
                    600 => '#542C2C',
                    700 => '#452222',
                    800 => '#3B1D1D',
                    900 => '#2B1414',
                    950 => '#1C0D0D',
                ],
                'gray' => Color::Stone,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Sales & Fulfillment'),
                NavigationGroup::make('Catalog & Inventory'),
                NavigationGroup::make('Customers & Communications'),
                NavigationGroup::make('Store Configuration'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<link rel="preconnect" href="https://fonts.googleapis.com">' .
                    '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' .
                    '<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">' .
                    '<link rel="stylesheet" href="' . e(asset('css/skardu-admin.css')) . '?v=20261202">'
                ),
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<a href="' . e(url('/')) . '" target="_blank" rel="noopener" class="so-admin-storefront-link" title="Open Live Storefront">' .
                    '<span>View Storefront</span>' .
                    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>' .
                    '</a>'
                ),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): HtmlString => new HtmlString(
                    '<div class="so-admin-sidebar-footer">' .
                    '<div class="so-admin-sidebar-footer__title">Skardu Orchards</div>' .
                    '<div class="so-admin-sidebar-footer__meta">35°17′N 75°38′E · Baltistan</div>' .
                    '</div>'
                ),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
