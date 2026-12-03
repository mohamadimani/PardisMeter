<?php

namespace App\Providers;

use App\Models\Menu;
use App\Models\Project;
use App\Models\SocialLink;
use Filament\Forms\Components\FileUpload;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<string, ?Menu> */
    protected array $menuCache = [];

    protected $socialCache = null;

    protected ?int $projectCountCache = null;

    public function register(): void
    {
        // Storage time is UTC, always. Every date in the code (forms, reminders,
        // the assistant, LocalizedDate) assumes it, and Tehran is only a display
        // zone (app.display_timezone). On the host app.timezone had become
        // "Asia/Tehran" outside the repository (an edited config or a stale
        // config cache), so stored UTC values were read as Tehran time: the
        // reminder edit form showed times 3.5h early and reminders fired 3.5h
        // early. Pinned here so no server-side setting can change it again.
        config(['app.timezone' => 'UTC']);
        date_default_timezone_set('UTC');
    }

    public function boot(): void
    {
        $this->resetOpcacheAfterDeploy();

        $this->registerActivityLog();

        Paginator::useTailwind();

        // FilePond re-fetches each EXISTING file to render its in-uploader thumbnail.
        // That extra concurrent request hangs on the single-threaded PHP dev server,
        // leaving the admin preview stuck forever on "Waiting for size…". Turning the
        // in-uploader preview off skips that fetch entirely (FilePond then just shows
        // the file name); the current image is shown plainly via App\Filament\Support\
        // ImagePreview instead.
        //
        // NOTE: previewable(false) works here because setUp() doesn't touch it, but the
        // upload-filename normaliser does NOT (setUp() runs AFTER configureUsing and
        // re-sets the default filename closure). So extension normalisation lives
        // per-field via App\Filament\Support\Upload::normalizedName().
        FileUpload::configureUsing(function (FileUpload $component): void {
            $component->previewable(false);
        });

        // Share navigation + social links with the public layout partials.
        // pages.contact is here too: it lists the social accounts beside the
        // phone/email cards. The links are cached per request, so naming a third
        // view costs no extra query.
        View::composer(['partials.header', 'partials.footer', 'pages.contact', 'pages.quote'], function ($view) {
            $view->with('headerMenu', $this->menu('header'));
            $view->with('footerMenu', $this->menu('footer'));
            $view->with('socialLinks', $this->socialLinks());
            $view->with('projectCount', $this->projectCount());
        });

        /*
         * The beacon's key, computed the same way TrackVisit computes it so the
         * two agree on which visitor this is. Recomputed rather than passed
         * along, because the middleware writes its row in terminate() — long
         * after the view has been rendered and sent.
         */
        View::composer('partials.analytics-beacon', function ($view) {
            $request = request();

            $view->with('visitorKey', hash('sha256', implode('|', [
                $request->ip() ?? '',
                $request->userAgent() ?? '',
                now()->toDateString(),
                config('app.key'),
            ])));
        });
    }

    /**
     * Drop OPcache once per deploy.
     *
     * The host can keep serving the previous PHP files from OPcache after an
     * FTP deploy, so a fix could be live on disk yet not running (the reminder
     * edit form kept showing UTC this way). The deploy workflow writes the
     * commit id to bootstrap/deploy-id.txt; the first request that sees a new
     * id resets OPcache. Never allowed to break a request.
     */
    protected function resetOpcacheAfterDeploy(): void
    {
        try {
            $file = base_path('bootstrap/deploy-id.txt');
            if (! is_file($file)) {
                return;
            }

            $id = trim((string) file_get_contents($file));
            if ($id === '' || \Illuminate\Support\Facades\Cache::get('deploy_id') === $id) {
                return;
            }

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            \Illuminate\Support\Facades\Cache::forever('deploy_id', $id);
        } catch (\Throwable) {
            // The cache store may not be ready yet (e.g. before migrations).
        }
    }

    /**
     * The panel's activity log (App\Support\ActivityLogger): sign-ins and
     * sign-outs from Laravel's auth events, and every create/update/delete a
     * signed-in user makes from Eloquent's model events — one wildcard each,
     * so a new resource is logged without anyone remembering to add it.
     */
    protected function registerActivityLog(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event): void {
            \App\Support\ActivityLogger::log('login', user: $event->user instanceof \App\Models\User ? $event->user : null);
        });

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($event): void {
            if ($event->user instanceof \App\Models\User) {
                \App\Support\ActivityLogger::log('logout', user: $event->user);
            }
        });

        // A wrong password on the panel's login form. The typed email is kept
        // as the label (never the password), so guessing shows up even for
        // addresses that are not accounts.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function ($event): void {
            $email = (string) ($event->credentials['email'] ?? '');
            \App\Support\ActivityLogger::log(
                'login_failed',
                label: \Illuminate\Support\Str::limit($email, 120) ?: null,
                user: $event->user instanceof \App\Models\User ? $event->user : null,
            );
        });

        foreach (['created', 'updated', 'deleted'] as $type) {
            \Illuminate\Support\Facades\Event::listen("eloquent.{$type}: *", function (string $eventName, array $payload) use ($type): void {
                if (($model = $payload[0] ?? null) instanceof \Illuminate\Database\Eloquent\Model) {
                    \App\Support\ActivityLogger::modelEvent($type, $model);
                }
            });
        }
    }

    protected function menu(string $key): ?Menu
    {
        if (array_key_exists($key, $this->menuCache)) {
            return $this->menuCache[$key];
        }

        $menu = Menu::query()
            ->with(['items' => fn ($q) => $q->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order'),
                'items.children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->where('key', $key)
            ->first();

        // Language-only links (MenuItem::LOCALE_ONLY_ROUTES) drop out elsewhere.
        $menu?->setRelation('items', $menu->items
            ->filter(fn ($item) => $item->isAvailableIn(app()->getLocale()))
            ->values());

        return $this->menuCache[$key] = $menu;
    }

    protected function socialLinks()
    {
        return $this->socialCache ??= SocialLink::query()->active()->orderBy('sort_order')->get();
    }

    /**
     * Number of live projects, shown as a badge on the portfolio menu item.
     *
     * A count draws the eye without borrowing the styling that already means
     * "current page", and it doubles as proof of volume — which is the reason
     * that item is being emphasised in the first place.
     */
    protected function projectCount(): int
    {
        return $this->projectCountCache ??= Project::query()->active()->count();
    }
}
