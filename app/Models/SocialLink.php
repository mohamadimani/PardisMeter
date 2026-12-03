<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SocialLink extends Model
{
    protected $fillable = [
        'platform', 'label', 'url', 'icon', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Platforms we ship an SVG icon + default label for. */
    public const PLATFORMS = [
        'instagram' => 'اینستاگرام',
        'telegram' => 'تلگرام',
        'whatsapp' => 'واتساپ',
        'linkedin' => 'لینکدین',
        'x' => 'ایکس (توییتر)',
        'youtube' => 'یوتیوب',
        'aparat' => 'آپارات',
        'facebook' => 'فیس‌بوک',
        'eitaa' => 'ایتا',
        'rubika' => 'روبیکا',
        'bale' => 'بله',
        'email' => 'ایمیل',
        'phone' => 'تلفن',
        'website' => 'وب‌سایت',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function displayLabel(): string
    {
        return $this->label ?: (self::PLATFORMS[$this->platform] ?? ucfirst($this->platform));
    }

    /**
     * URL of the admin-uploaded icon, or null to fall back to the built-in SVG.
     *
     * `icon` was in the schema from the start as an "optional override" but was
     * never wired to the admin form; it now holds the uploaded file's path.
     *
     * The URL is origin-relative so the icon loads whichever host the site is
     * opened on, matching App\Filament\Support\ImagePreview.
     */
    public function iconUrl(): ?string
    {
        if (blank($this->icon)) {
            return null;
        }

        return parse_url(Storage::disk('public')->url($this->icon), PHP_URL_PATH)
            ?: '/storage/' . ltrim($this->icon, '/');
    }
}
