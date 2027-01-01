<?php

namespace App\Providers\Filament;

use App\Filament\Auth\PortalRedirectLogin;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\LoginCodes\Livewire\LoginCodeRequestAlert;
use App\Filament\Resources\LoginCodes\LoginCodeResource;
use App\Http\Middleware\AuthenticateAdminPanel;
use App\Support\DesignTokens;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Livewire;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('KUK')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth(DesignTokens::sidebarWidth())
            ->collapsedSidebarWidth(DesignTokens::collapsedSidebarWidth())
            ->login(PortalRedirectLogin::class)
            ->colors([
                'primary' => Color::hex('#7367F0'),
            ])
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.components.global-import-dock'),
            )
            ->livewireComponents([LoginCodeRequestAlert::class])
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => LoginCodeResource::canViewAny() ? Livewire::mount(LoginCodeRequestAlert::class) : '',
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                'Ringkasan',
                'Ujian',
                'Hasil & Distribusi',
                'Kuesioner',
                'Bantuan',
                'Monitoring',
                'Keamanan',
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationLabel('Role & Permission')
                    ->navigationGroup('Keamanan')
                    ->navigationSort(2),
            ])
            ->authMiddleware([
                AuthenticateAdminPanel::class,
            ]);
    }
}
