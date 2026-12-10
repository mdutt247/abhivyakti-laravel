<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\CategoryPerformance;
use App\Filament\Widgets\EditorialOverview;
use App\Filament\Widgets\PublishingTrendChart;
use App\Filament\Widgets\TopPosts;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->login()
            ->passwordReset()
            ->brandName(fn (): string => __('ui.admin_brand'))
            ->brandLogo(fn () => view('filament.admin.brand'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png').'?v=20261210')
            ->font(
                'Noto Sans Devanagari',
                'https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Serif+Devanagari:wght@500;600;700&display=swap',
                GoogleFontProvider::class,
            )
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('18rem')
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems([
                Action::make('view_site')
                    ->label(fn (): string => __('ui.view_website'))
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url(fn (): string => route('home'))
                    ->openUrlInNewTab()
                    ->sort(1),
                Action::make('language_hi')
                    ->label(fn (): string => app()->isLocale('hi') ? 'हिन्दी ✓' : 'हिन्दी')
                    ->icon(Heroicon::Language)
                    ->url(fn (): string => route('language.switch', 'hi'))
                    ->postToUrl()
                    ->sort(10),
                Action::make('language_en')
                    ->label(fn (): string => app()->isLocale('en') ? 'English ✓' : 'English')
                    ->icon(Heroicon::Language)
                    ->url(fn (): string => route('language.switch', 'en'))
                    ->postToUrl()
                    ->sort(11),
            ])
            ->colors([
                'primary' => Color::hex('#8b1e2d'),
                'gray' => Color::hex('#746960'),
                'info' => Color::hex('#31546d'),
                'success' => Color::hex('#4f6b45'),
                'warning' => Color::hex('#c99a45'),
                'danger' => Color::hex('#9f2436'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                EditorialOverview::class,
                PublishingTrendChart::class,
                TopPosts::class,
                CategoryPerformance::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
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
