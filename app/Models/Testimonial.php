<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Testimonial extends Model
{
    use HasTranslations;

    /** The name is not translated — a person is called the same in every language. */
    public $translatable = [
        'role', 'quote',
    ];

    protected $fillable = [
        'name', 'role', 'quote', 'rating', 'project_id', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * First character of the name, shown in place of a photo.
     *
     * Real client photos are rarely available and stock avatars read as fake,
     * which is the opposite of what a testimonial is for. Str::substr is used
     * rather than substr so a Persian first letter is not cut mid-byte.
     */
    public function initial(): string
    {
        return Str::upper(Str::substr(trim($this->name), 0, 1));
    }

    /** Clamped to 1–5 so a bad value cannot render a broken row of stars. */
    public function stars(): int
    {
        return max(1, min(5, (int) $this->rating));
    }
}
