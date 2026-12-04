<?php

namespace App\Filament\Pages;

use App\Models\SeederRun;
use App\Support\LocalizedDate;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs pending migrations and approved Pardis Meter real-estate seeders.
 *
 * Legacy Add…Seeder classes contain the previous agency's articles, portfolio,
 * services and Mashhad content. They are intentionally excluded: only new
 * PardisProperty…Seeder and PardisInvestment…Seeder classes are discoverable.
 * DatabaseSeeder and SiteSeeder are separate from this one-off seed list.
 */
class DatabaseTools extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.database-tools';

    /** Super admins only: migrations and seeders change the whole site. */
    public static function canAccess(): bool
    {
        return \App\Support\AdminPermissions::allows(static::class);
    }

    /** Console output of the last run, shown under the buttons. */
    public ?string $lastOutput = null;

    public ?string $lastOutputTitle = null;

    public bool $lastOutputFailed = false;

    /**
     * Only purpose-built real-estate seeders may be launched from this page.
     * Legacy Add… seeders must never import the old agency content again.
     */
    protected const SEEDER_PATTERN = '/^Pardis(?:Property|Investment)[A-Za-z0-9]*Seeder$/';

    public static function getNavigationLabel(): string
    {
        return 'به‌روزرسانی دیتابیس';
    }

    public function getTitle(): string
    {
        return 'به‌روزرسانی دیتابیس (Migration و Seeder)';
    }

    /**
     * Pending migrations plus content seeders that have never run, as a badge:
     * a reminder that a deploy is not finished.
     */
    public static function getNavigationBadge(): ?string
    {
        try {
            $count = count(static::pendingMigrations())
                + collect(static::seederList())->reject(fn (array $seeder) => $seeder['succeeded'])->count();
        } catch (Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /* ------------------------------------------------------------------ */
    /* Migrations                                                          */
    /* ------------------------------------------------------------------ */

    /** @return list<string> file names of migrations that have not run yet */
    public static function pendingMigrations(): array
    {
        $migrator = app('migrator');

        $files = array_keys($migrator->getMigrationFiles(
            array_merge([database_path('migrations')], $migrator->paths())
        ));

        $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];

        return array_values(array_diff($files, $ran));
    }

    public function migrateAction(): Action
    {
        return Action::make('migrate')
            ->label('اجرای Migrationها')
            ->icon('heroicon-o-play')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('اجرای Migrationهای جدید')
            ->modalDescription('ساختار دیتابیس سایت تغییر می‌کند. اگر مطمئن نیستید، قبلش از دیتابیس نسخه‌ی پشتیبان بگیرید.')
            ->modalSubmitActionLabel('بله، اجرا کن')
            ->disabled(fn (): bool => static::pendingMigrations() === [])
            ->action(function (): void {
                $this->runArtisan('Migration', 'migrate', ['--force' => true]);
            });
    }

    /* ------------------------------------------------------------------ */
    /* Caches                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * php artisan optimize:clear, plus PHP's own OPcache.
     *
     * optimize:clear empties Laravel's caches (config, routes, views, events,
     * the application cache). It does not touch OPcache, the compiled PHP the
     * host keeps in memory — and that is the one that can keep serving the old
     * code for a while after a deploy has uploaded new files. Reset here, from
     * a web request, it clears the same memory the site is served from.
     */
    public function clearCacheAction(): Action
    {
        return Action::make('clearCache')
            ->label('پاک کردن کش‌ها')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('پاک کردن کش‌ها')
            ->modalDescription('کش‌های لاراول (optimize:clear) و کش کدهای PHP روی سرور پاک می‌شوند. اولین بازدید بعد از آن کمی کندتر است. چیزی از محتوای سایت پاک نمی‌شود.')
            ->modalSubmitActionLabel('بله، پاک کن')
            ->action(function (): void {
                $this->runArtisan('پاک کردن کش‌ها', 'optimize:clear', []);

                $this->lastOutput .= "\n\nOPcache: " . (function_exists('opcache_reset')
                    ? (@opcache_reset() ? 'reset' : 'not reset (disabled or not permitted)')
                    : 'not available on this server');
            });
    }

    /* ------------------------------------------------------------------ */
    /* Seeders                                                             */
    /* ------------------------------------------------------------------ */

    public function seeders(): array
    {
        return static::seederList();
    }

    /**
     * Approved PardisProperty… / PardisInvestment… seeders with their last recorded run.
     *
     * The ones still waiting come first — never run, or whose last run failed —
     * then the rest; newest file first within each group. Static so the
     * navigation badge can count the waiting ones.
     *
     * @return list<array{name: string, label: string, ran_at: ?string, ran_by: ?string, succeeded: ?bool, runs: int}>
     */
    public static function seederList(): array
    {
        $runs = Schema::hasTable('seeder_runs')
            ? SeederRun::query()->with('user')->latest('id')->get()->groupBy('seeder')
            : collect();

        $files = array_merge(
            glob(database_path('seeders/PardisProperty*Seeder.php')) ?: [],
            glob(database_path('seeders/PardisInvestment*Seeder.php')) ?: [],
        );

        return collect($files)
            ->sortByDesc(fn (string $file) => filemtime($file))
            ->map(fn (string $file) => pathinfo($file, PATHINFO_FILENAME))
            ->filter(fn (string $name) => preg_match(self::SEEDER_PATTERN, $name) && class_exists(static::seederClass($name)))
            ->map(function (string $name) use ($runs): array {
                $class = static::seederClass($name);
                $last = $runs->get($name)?->first();

                return [
                    'name' => $name,
                    'label' => defined("{$class}::LABEL")
                        ? constant("{$class}::LABEL")
                        : Str::headline(preg_replace('/^Pardis/', '', Str::beforeLast($name, 'Seeder')) ?? $name),
                    'ran_at' => $last ? LocalizedDate::toJalaliDateTime($last->created_at) : null,
                    'ran_by' => $last?->user?->name,
                    'succeeded' => $last?->succeeded,
                    'runs' => $runs->get($name)?->count() ?? 0,
                ];
            })
            // Waiting first: false (never run, or failed) sorts before true.
            // The sort is stable, so file order holds within each group.
            ->sortBy(fn (array $seeder) => (bool) $seeder['succeeded'])
            ->values()
            ->all();
    }

    public function seedAction(): Action
    {
        // `ran` only changes how the button looks: a seeder that has already
        // run gets a quiet "run again" so the new ones stand out.
        return Action::make('seed')
            ->label(fn (array $arguments) => ($arguments['ran'] ?? false) ? 'اجرای دوباره' : 'اجرا')
            ->icon(fn (array $arguments) => ($arguments['ran'] ?? false) ? 'heroicon-o-arrow-path' : 'heroicon-o-play')
            ->color(fn (array $arguments) => ($arguments['ran'] ?? false) ? 'gray' : 'primary')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'اجرای ' . ($arguments['seeder'] ?? ''))
            ->modalDescription('محتوای این Seeder وارد سایت می‌شود. اگر قبلاً اجرا شده باشد، همان محتوا به‌روز می‌شود و چیزی تکراری نمی‌شود.')
            ->modalSubmitActionLabel('بله، اجرا کن')
            ->action(function (array $arguments): void {
                $name = (string) ($arguments['seeder'] ?? '');

                // Re-checked server-side: the argument comes from the browser.
                if (! in_array($name, array_column($this->seeders(), 'name'), true)) {
                    Notification::make()->title('این Seeder مجاز نیست.')->danger()->send();

                    return;
                }

                $ok = $this->runArtisan($name, 'db:seed', [
                    '--class' => $this->seederClass($name),
                    '--force' => true,
                ]);

                if (Schema::hasTable('seeder_runs')) {
                    SeederRun::create([
                        'seeder' => $name,
                        'user_id' => auth()->id(),
                        'succeeded' => $ok,
                        'output' => Str::limit((string) $this->lastOutput, 5000),
                    ]);
                }
            });
    }

    protected static function seederClass(string $name): string
    {
        return 'Database\\Seeders\\' . $name;
    }

    /* ------------------------------------------------------------------ */

    /**
     * Runs an Artisan command, captures its output for the page and notifies.
     *
     * A cache lock keeps a double click (or two open tabs) from running two
     * migrations at once.
     */
    protected function runArtisan(string $title, string $command, array $parameters): bool
    {
        $lock = Cache::lock('admin:database-tools', 300);

        if (! $lock->get()) {
            Notification::make()->title('یک اجرای دیگر در جریان است؛ چند لحظه بعد دوباره امتحان کنید.')->warning()->send();

            return false;
        }

        @set_time_limit(300);

        try {
            $exit = Artisan::call($command, $parameters);
            $output = trim(Artisan::output());
            $ok = $exit === 0;
        } catch (Throwable $e) {
            report($e);
            $output = $e->getMessage();
            $ok = false;
        } finally {
            $lock->release();
        }

        // Strip ANSI colour codes the console writes even when not a TTY.
        $this->lastOutput = preg_replace('/\e\[[\d;]*m/', '', $output) ?: ($ok ? 'انجام شد.' : 'خطا');
        $this->lastOutputTitle = $title;
        $this->lastOutputFailed = ! $ok;

        Notification::make()
            ->title($ok ? "{$title} با موفقیت اجرا شد." : "اجرای {$title} با خطا روبه‌رو شد.")
            ->{$ok ? 'success' : 'danger'}()
            ->send();

        return $ok;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'pending' => static::pendingMigrations(),
            'seeders' => $this->seeders(),
            'historyReady' => Schema::hasTable('seeder_runs'),
        ];
    }
}
