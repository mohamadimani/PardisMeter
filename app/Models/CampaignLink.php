<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A tracked link for one place the site is advertised: bamboweb.ir/go/{slug}.
 * See App\Http\Controllers\CampaignLinkController and the migration's note.
 */
class CampaignLink extends Model
{
    protected $fillable = [
        'slug', 'name', 'source', 'medium', 'campaign', 'target_path', 'clicks', 'is_active',
    ];

    protected $casts = [
        'clicks' => 'integer',
        'is_active' => 'boolean',
    ];

    /** The short link to hand out, e.g. https://bamboweb.ir/go/divar */
    public function shortUrl(): string
    {
        return url('go/' . $this->slug);
    }

    /** Where the short link lands, with the utm_* tags attached. */
    public function destination(): string
    {
        $path = '/' . ltrim($this->target_path ?: '/fa', '/');
        $separator = str_contains($path, '?') ? '&' : '?';

        return url($path) . $separator . http_build_query(array_filter([
            'utm_source' => $this->source,
            'utm_medium' => $this->medium ?: 'link',
            'utm_campaign' => $this->campaign ?: $this->slug,
        ]));
    }

    /** Page views that arrived through this link (matched on its utm tags). */
    public function visitsQuery()
    {
        return Visit::query()
            ->where('utm_source', $this->source)
            ->where('utm_campaign', $this->campaign ?: $this->slug);
    }

    /** Messages and requests credited to this link. */
    public function leadCount(): int
    {
        $campaign = $this->campaign ?: $this->slug;

        return collect([ContactMessage::class, QuoteRequest::class, PricingRequest::class])
            ->sum(fn (string $model) => $model::query()
                ->where('source', mb_strtolower($this->source))
                ->where('source_campaign', $campaign)
                ->count());
    }
}
