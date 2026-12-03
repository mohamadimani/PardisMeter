<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class TeamMember extends Model
{
    use HasTranslations;

    public $translatable = [
        'name', 'role', 'bio',
    ];

    protected $fillable = [
        'name', 'role', 'bio', 'photo', 'skills', 'experience_years',
        'links', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'skills' => 'array',
        'links' => 'array',
        'experience_years' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * A translated field in the given locale, falling back to the site's
     * default language and then the configured fallback.
     *
     * Most members will only be filled in Persian at first; without this they
     * would show up nameless on every other language's About page.
     */
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();

        foreach (array_unique([$locale, Locales::default(), Locales::fallback()]) as $l) {
            $value = $this->getTranslation($field, $l, false);

            if (filled($value)) {
                return $value;
            }
        }

        return null;
    }

    /** Origin-relative, matching SocialLink::iconUrl(), so it loads on any host. */
    public function photoUrl(): ?string
    {
        if (blank($this->photo)) {
            return null;
        }

        return parse_url(Storage::disk('public')->url($this->photo), PHP_URL_PATH)
            ?: '/storage/' . ltrim($this->photo, '/');
    }

    /** Shown in place of a missing photo. Str::substr so a Persian letter is not cut mid-byte. */
    public function initial(): string
    {
        return Str::upper(Str::substr(trim((string) $this->localized('name')), 0, 1));
    }

    /** @return list<string> */
    public function skillList(): array
    {
        return array_values(array_filter(array_map('trim', (array) $this->skills)));
    }

    /**
     * Links with a usable URL. Email and phone entries are stored as the bare
     * address/number and turned into mailto:/tel: here, so the admin does not
     * have to know the scheme.
     *
     * @return list<array{platform: string, url: string, label: string}>
     */
    public function linkList(): array
    {
        return collect((array) $this->links)
            ->filter(fn ($l) => is_array($l) && filled($l['url'] ?? null) && filled($l['platform'] ?? null))
            ->map(function (array $l): array {
                $url = trim($l['url']);

                $url = match ($l['platform']) {
                    'email' => str_starts_with($url, 'mailto:') ? $url : 'mailto:' . $url,
                    'phone' => str_starts_with($url, 'tel:') ? $url : 'tel:' . preg_replace('/[^\d+]/', '', $url),
                    default => $url,
                };

                return [
                    'platform' => $l['platform'],
                    'url' => $url,
                    'label' => SocialLink::PLATFORMS[$l['platform']] ?? ucfirst($l['platform']),
                ];
            })
            ->values()
            ->all();
    }
}
