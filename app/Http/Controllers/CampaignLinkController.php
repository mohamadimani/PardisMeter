<?php

namespace App\Http\Controllers;

use App\Models\CampaignLink;
use App\Support\Analytics\UserAgent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * bamboweb.ir/go/{slug}: counts the click and forwards to the link's page with
 * utm_* tags, so the landing visit is attributed to its source (TrackVisit
 * records utm_source) even when the visitor's app sent no Referer.
 *
 * Bots are forwarded but not counted — link previews in messengers fetch the
 * URL the moment it is shared, and would otherwise inflate every count.
 */
class CampaignLinkController extends Controller
{
    public function __invoke(Request $request, string $slug): RedirectResponse
    {
        try {
            $link = CampaignLink::query()->where('slug', $slug)->where('is_active', true)->first();
        } catch (\Illuminate\Database\QueryException) {
            // The table arrives with a migration run from the panel; until then
            // a shared link still lands somewhere useful.
            $link = null;
        }

        if (! $link) {
            return redirect('/');
        }

        if (! UserAgent::parse($request->userAgent())->toArray()['is_bot']) {
            $link->increment('clicks');
        }

        return redirect()->away($link->destination(), 302);
    }
}
