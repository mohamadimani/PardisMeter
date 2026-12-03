<?php

namespace App\Support;

/**
 * Fluent SEO payload built by controllers and rendered by partials/seo.blade.php.
 * Falls back to global site settings for anything left unset.
 */
class Seo
{
    public ?string $title = null;
    public ?string $description = null;
    public ?string $keywords = null;
    public ?string $image = null;
    public ?string $canonical = null;
    public string $type = 'website';
    public bool $noindex = false;

    /** @var array<string,string> locale => absolute url (for hreflang) */
    public array $alternates = [];

    /** @var array<int,array> JSON-LD graphs */
    public array $schemas = [];

    public static function make(): self
    {
        return new self();
    }

    /** Recursively remove null / empty-array values from a JSON-LD graph. */
    public static function clean(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = static::clean($value);
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    public function title(?string $title): self
    {
        $this->title = $title ? trim($title) : null;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description ? trim(strip_tags($description)) : null;

        return $this;
    }

    public function keywords(string|array|null $keywords): self
    {
        $this->keywords = is_array($keywords) ? implode('، ', array_filter($keywords)) : $keywords;

        return $this;
    }

    public function image(?string $image): self
    {
        $this->image = $image ? $this->toAbsolute($image) : null;

        return $this;
    }

    public function canonical(?string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    public function alternates(array $alternates): self
    {
        $this->alternates = $alternates;

        return $this;
    }

    /** Build hreflang alternates from a named route across every locale. */
    public function alternatesForRoute(string $route, array $params = []): self
    {
        $this->alternates = collect(Locales::enabledCodes())
            ->mapWithKeys(fn ($l) => [$l => route($route, array_merge($params, ['locale' => $l]))])
            ->all();

        return $this;
    }

    public function schema(array $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    /* ---------- resolvers (used by the blade partial) ---------- */

    public function resolvedTitle(): string
    {
        $siteName = SiteSettings::get('site_name', config('app.name'));
        $default = SiteSettings::get('default_meta_title');

        $title = $this->title ?: $default ?: $siteName;

        // Append the site name unless it is already the title.
        if ($siteName && ! str_contains($title, (string) $siteName)) {
            $title .= ' | ' . $siteName;
        }

        return $title;
    }

    public function resolvedDescription(): ?string
    {
        $desc = $this->description ?: SiteSettings::get('default_meta_description');

        return $desc ? \Illuminate\Support\Str::limit($desc, 200) : null;
    }

    public function resolvedKeywords(): ?string
    {
        return $this->keywords ?: SiteSettings::get('site_keywords');
    }

    public function resolvedImage(): ?string
    {
        // Falls back to the logo so the tag is never simply absent: a share
        // card with no image is the difference between a link preview and a
        // bare blue line on Telegram and WhatsApp.
        $image = $this->image
            ?: SiteSettings::get('default_og_image')
            ?: SiteSettings::get('logo');

        return $image ? $this->toAbsolute($image) : null;
    }

    public function resolvedCanonical(): string
    {
        return $this->canonical ?: url()->current();
    }

    protected function toAbsolute(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Already a site path. image() converts once and resolvedImage() runs
        // this again, so without this branch the storage prefix was added
        // twice ("/storage/storage/articles/…") and every article's share
        // image was a 404.
        if (str_starts_with($path, '/')) {
            return url($path);
        }

        // A stored upload path on the public disk. Made absolute: Telegram,
        // WhatsApp and the rest ignore a relative og:image.
        return url(\Illuminate\Support\Facades\Storage::disk('public')->url($path));
    }
}
