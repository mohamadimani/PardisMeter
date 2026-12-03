<?php

namespace App\Models;

use App\Support\LocalizedDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * A sales festival (Black Friday, Yalda, Nowruz, …) with its own landing page
 * at /fa/offer/{slug}. Everything on the page is edited in the panel, so the
 * next festival is a new row, not new code.
 *
 * packages: [{key, title, tagline, old_price, price, popular, features}] —
 * features is one item per line. Prices are toman.
 */
class Festival extends Model
{
    protected $fillable = [
        'title', 'slug', 'headline', 'subtitle', 'starts_on', 'ends_on', 'is_active',
        'common_features', 'packages', 'faqs', 'show_banner', 'banner_text',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_active' => 'boolean',
        'show_banner' => 'boolean',
        'packages' => 'array',
        'faqs' => 'array',
    ];

    public const BANNER_CACHE = 'festival.banner';

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::BANNER_CACHE);
        static::saved($forget);
        static::deleted($forget);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(FestivalOrder::class);
    }

    /** Start of the first day, Tehran time (as a UTC instant). */
    public function startsAt(): Carbon
    {
        return Carbon::parse($this->starts_on->format('Y-m-d'), LocalizedDate::displayTimezone())->startOfDay()->utc();
    }

    /** End of the last day, Tehran time (as a UTC instant). */
    public function endsAt(): Carbon
    {
        return Carbon::parse($this->ends_on->format('Y-m-d'), LocalizedDate::displayTimezone())->endOfDay()->utc();
    }

    public function hasStarted(): bool
    {
        return now()->gte($this->startsAt());
    }

    public function hasEnded(): bool
    {
        return now()->gt($this->endsAt());
    }

    /** Open for orders right now. */
    public function isRunning(): bool
    {
        return $this->is_active && $this->hasStarted() && ! $this->hasEnded();
    }

    /** @return list<string> */
    public function commonFeatureList(): array
    {
        return self::lines($this->common_features);
    }

    /** Packages with their feature lines split, in panel order. */
    public function packageList(): array
    {
        return collect($this->packages ?? [])
            ->filter(fn ($p) => filled($p['key'] ?? null) && filled($p['title'] ?? null) && (int) ($p['price'] ?? 0) > 0)
            ->map(fn ($p) => [
                'key' => (string) $p['key'],
                'title' => (string) $p['title'],
                'tagline' => (string) ($p['tagline'] ?? ''),
                'old_price' => (int) ($p['old_price'] ?? 0),
                'price' => (int) $p['price'],
                'popular' => (bool) ($p['popular'] ?? false),
                'features' => self::lines($p['features'] ?? ''),
            ])
            ->values()
            ->all();
    }

    public function package(?string $key): ?array
    {
        return collect($this->packageList())->firstWhere('key', $key);
    }

    /** Lowest festival price, for the banner. */
    public function lowestPrice(): ?int
    {
        return collect($this->packageList())->min('price');
    }

    /**
     * The festival to advertise in the site-wide banner, or null.
     *
     * Runs on every public page, and the code reaches the host before its
     * migration: a missing table (or any database error) means no banner,
     * never a broken page.
     */
    public static function forBanner(): ?self
    {
        try {
            $id = Cache::remember(self::BANNER_CACHE, 300, function () {
                if (! Schema::hasTable('festivals')) {
                    return 0;
                }

                return static::query()->where('is_active', true)->where('show_banner', true)
                    ->whereDate('ends_on', '>=', now()->subDay()->toDateString())
                    ->orderBy('starts_on')->get()
                    ->first(fn (self $f) => $f->isRunning())?->id ?? 0;
            });

            $festival = $id ? static::query()->find($id) : null;

            return $festival?->isRunning() ? $festival : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function lines(?string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($l) => trim($l))->filter()->values()->all();
    }
}
