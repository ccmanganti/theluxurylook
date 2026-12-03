<?php
namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()->id('admin')->path('admin')->login()
            ->brandName('The Luxury Look | Studio CMS')
            ->colors(['primary' => Color::hex('#746044')])
            ->unsavedChangesAlerts()
            ->renderHook('panels::head.end',fn()=>view('filament.studio-style'))
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15.5rem')
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()->label('Portfolio & case studies'),
                \Filament\Navigation\NavigationGroup::make()->label('Journal'),
                \Filament\Navigation\NavigationGroup::make()->label('Website')->collapsed(),
                \Filament\Navigation\NavigationGroup::make()->label('Client inquiries'),
                \Filament\Navigation\NavigationGroup::make()->label('Technical settings')->collapsed(),
            ])
            ->widgets([\App\Filament\Widgets\ContentOverview::class])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class])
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
            ->authMiddleware([Authenticate::class]);
    }
}
