<?php

namespace App\Providers\Filament;

use App\Support\Locales;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\SpatieLaravelTranslatablePlugin;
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
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->brandName('پردیس متر')
            // Passed as a view (an Htmlable) rather than set through ->homeUrl(),
            // because the sidebar renders the home link without the new-tab
            // argument — see resources/views/filament/brand.blade.php.
            ->brandLogo(fn (): \Illuminate\Contracts\Support\Htmlable => view('filament.brand'))
            ->favicon(asset('images/pardis-meter-mark.svg'))
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
                'danger' => Color::Rose,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'info' => Color::Sky,
            ])
            // Self-hosted Vazirmatn font (Persian typography). RTL is driven by the
            // fa locale. Custom panel polish is injected via render hooks (see below).
            ->font('Vazirmatn', url: asset('css/vazirmatn.css'), provider: \Filament\FontProviders\LocalFontProvider::class)
            // The panel opens light. In dark mode the sidebar and the body were
            // both near-black and the border between them disappeared; the
            // theme below keeps the sidebar navy in either mode instead.
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->collapsibleNavigationGroups()
            ->maxContentWidth('screen-2xl')
            /*
             * Order matters here — Filament renders groups in exactly this
             * sequence. ارتباطات sits first, directly under the dashboard,
             * because it is the only group with unread work waiting in it: the
             * things that arrive on their own and need answering. The rest are
             * places you go when you have decided to change something.
             */
            ->navigationGroups([
                NavigationGroup::make('مدیریت پروژه‌های ملکی')->icon('heroicon-o-building-office-2')->collapsed(),
                NavigationGroup::make('سرمایه‌گذاران')->icon('heroicon-o-users')->collapsed(),
                NavigationGroup::make('پیگیری و عملیات')->icon('heroicon-o-clipboard-document-check')->collapsed(),
                NavigationGroup::make('ارتباط با مخاطبان')->icon('heroicon-o-inbox')->collapsed(),
                NavigationGroup::make('محتوا')->icon('heroicon-o-document-text')->collapsed(),
                NavigationGroup::make('گزارش‌ها')->icon('heroicon-o-chart-bar-square')->collapsed(),
                NavigationGroup::make('تنظیمات')->icon('heroicon-o-cog-6-tooth')->collapsed(),
            ])
            ->plugins([
                // Only the languages switched on in Settings → Languages get a
                // tab in the edit forms. Content already saved in a disabled
                // language is kept: the plugin writes one locale at a time, so
                // saving a record never touches locales it does not list.
                SpatieLaravelTranslatablePlugin::make()
                    ->defaultLocales(Locales::enabledCodes()),
            ])
            // The user menu in the topbar points here. isSimple: false keeps the
            // page inside the panel layout, with the sidebar still there.
            ->profile(\App\Filament\Pages\Profile::class, isSimple: false)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            // AccountWidget is deliberately not registered: it takes the top of
            // the dashboard, which belongs to the day's actual work.
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->databaseNotifications()
            // The theme and the accordion sidebar are injected as plain files
            // rather than a compiled Filament theme, so deploying to the shared
            // host needs no Node build step.
            ->renderHook(
                \Filament\View\PanelsRenderHook::STYLES_AFTER,
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    '<link rel="stylesheet" href="' . self::versioned('css/admin-theme.css') . '">'
                    . '<link rel="stylesheet" href="' . self::versioned('css/work-manager.css') . '">'
                ),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::SCRIPTS_BEFORE,
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    '<script src="' . self::versioned('js/admin-sidebar.js') . '"></script>'
                    . '<script src="' . self::versioned('js/jalali-picker.js') . '"></script>'
                    . '<script src="' . self::versioned('js/admin-confetti.js') . '"></script>'
                    . '<script src="' . self::versioned('js/assistant-chat.js') . '"></script>'
                    . '<script src="' . self::versioned('js/toman-words.js') . '"></script>'
                ),
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::SCRIPTS_AFTER,
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    '<script src="' . self::versioned('js/translatable-editors.js') . '"></script>'
                ),
            )
            // While a super admin is logged in as a colleague: a "back" entry in
            // the account menu, and a bar across the top so it is never
            // forgotten. Both lead to the same route, which can only return to
            // the account that started the switch.
            ->userMenuItems([
                \Filament\Navigation\MenuItem::make()
                    ->label(fn (): string => 'بازگشت به پنل مدیریت')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->url(fn (): string => route('admin.impersonate.leave'))
                    ->visible(fn (): bool => \App\Support\Impersonation::active()),
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_START,
                fn (): string => \App\Support\Impersonation::active()
                    ? view('filament.impersonation-banner', [
                        'impersonator' => \App\Support\Impersonation::impersonator(),
                    ])->render()
                    : '',
            )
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

    /**
     * asset() plus the file's modification time as a query string.
     *
     * These files are served straight from public/ rather than through Vite, so
     * nothing hashes their names and the browser is free to hold on to an old
     * copy indefinitely. Every previous "the panel change did not apply" turned
     * out to be exactly that — the file on the server was new, the file in the
     * browser was not.
     *
     * filemtime() is a stat call on a local file; cached for a day so it is not
     * repeated on every panel request.
     */
    protected static function versioned(string $path): string
    {
        // Keyed by the deploy id too (bootstrap/deploy-id.txt, written by the
        // deploy workflow): otherwise a file changed by a deploy kept its old
        // ?v= for up to a day and browsers went on using the cached copy.
        $deploy = trim((string) @file_get_contents(base_path('bootstrap/deploy-id.txt')));

        $version = \Illuminate\Support\Facades\Cache::remember(
            'asset-version:' . $deploy . ':' . $path,
            now()->addDay(),
            function () use ($path) {
                $full = public_path($path);

                return is_file($full) ? (string) filemtime($full) : '0';
            }
        );

        return asset($path) . '?v=' . $version;
    }
}
