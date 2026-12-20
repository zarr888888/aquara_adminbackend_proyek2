<?php

namespace App\Providers\Filament;

use App\Http\Middleware\AuthenticateAdminPanel;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\OperationsDashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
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
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('SAMUDERA')
            ->brandLogo(fn (): string => asset('images/samudera-admin-logo.png'))
            ->brandLogoHeight('var(--sam-logo-height, 48px)')
            ->favicon(fn (): string => asset('images/SAMUDERA_FIX_LOGO.jpg'))
            ->login(\App\Filament\Auth\Login::class)
            ->passwordReset(\App\Filament\Auth\RequestPasswordReset::class)
            ->colors([
                'primary' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Red,
                'gray' => Color::Slate,
            ])
            ->plugins([
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make(),
                \BezhanSalleh\FilamentExceptions\FilamentExceptionsPlugin::make()->navigationGroup('PENGELOLAAN SISTEM')->navigationLabel('Kesalahan Sistem'),
                \Rmsramos\Activitylog\ActivitylogPlugin::make()->navigationGroup('PENGELOLAAN SISTEM')
                    ->label('Log Sistem')->pluralLabel('Log Sistem')->isRestoreActionHidden(true)->isRestoreModelActionHidden(true),
                \ShuvroRoy\FilamentSpatieLaravelBackup\FilamentSpatieLaravelBackupPlugin::make()
                    ->usingPage(\App\Filament\Pages\SystemBackups::class)
                    ->authorize(fn () => \Filament\Facades\Filament::auth()->user()?->hasRole('super_admin') ?? false),
            ])
            ->darkMode(true)
            ->navigationGroups(['LAYANAN & OPERASIONAL', 'MONITORING & EVALUASI', 'PENGELOLAAN SISTEM'])
            ->sidebarWidth('17rem')
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.admin-theme'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => view('filament.auth.portal-back'))
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => view('filament.collapsed-brand'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                OperationsDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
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
            ->middleware([\App\Http\Middleware\AdminLocale::class], isPersistent: true)
            ->authMiddleware([
                AuthenticateAdminPanel::class,
            ], isPersistent: true);
    }
}
