<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\Register;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\CalledCustomersPerDealerChart;
use App\Filament\Widgets\CalledCustomersPerMrasChart;
use App\Filament\Widgets\ForecastCallsBookingPerformanceChart;
use App\Filament\Widgets\GeneratedForecastChart;
use App\Filament\Widgets\MrasMonthlyCallsChart;
use App\Filament\Widgets\MrasPerformanceMetricsChart;
use App\Filament\Widgets\MrasServicePerformanceChart;
use App\Filament\Widgets\UnsuccessfulBookingReasonChart;
use App\Filament\Widgets\UnsuccessfulCallReasonChart;
use App\Filament\Widgets\UserActivityFeedWidget;
use CharrafiMed\GlobalSearchModal\GlobalSearchModalPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Leandrocfe\FilamentApexCharts\FilamentApexChartsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->brandLogo(asset('logo/logos.png'))
            ->brandLogoHeight('7rem')
            ->databaseNotifications()
            ->login(Login::class)
            ->registration(Register::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->plugins([
                FilamentApexChartsPlugin::make(),
                GlobalSearchModalPlugin::make(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Account Management')
                    ->icon(Heroicon::OutlinedUsers),
                NavigationGroup::make()
                    ->label('Forecast Management')
                    ->icon(Heroicon::OutlinedPhone),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                MrasPerformanceMetricsChart::class,
                ForecastCallsBookingPerformanceChart::class,
                GeneratedForecastChart::class,
                UnsuccessfulCallReasonChart::class,
                UnsuccessfulBookingReasonChart::class,
                MrasMonthlyCallsChart::class,
                CalledCustomersPerDealerChart::class,
                CalledCustomersPerMrasChart::class,
                MrasServicePerformanceChart::class,
                UserActivityFeedWidget::class,
            ])
            ->font('Manrope')
            ->topbar(false)
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
