<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Confirms that a real browser rendered the page.
 *
 * The server-side log records everything, including anything that forged a
 * browser user agent. This endpoint is only reached by a client that parsed the
 * HTML, ran JavaScript and fired a request — which almost no crawler does.
 * The gap between the two counts is the honest answer to "how many of these
 * were actually people".
 */
class AnalyticsBeaconController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'size:64'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'width' => ['nullable', 'integer', 'min:0', 'max:20000'],
        ]);

        $visitId = Cache::get('visit:last:' . $data['key']);

        if (! $visitId) {
            // Expired, or a key that never belonged to a page view. Nothing to
            // confirm — answered 204 rather than an error, because this is
            // fire-and-forget from the browser's point of view.
            return response()->json([], 204);
        }

        $update = ['is_human_verified' => true];

        if (isset($data['seconds'])) {
            $update['time_on_page'] = $data['seconds'];
        }

        if (isset($data['width'])) {
            $update['screen_width'] = $data['width'];
        }

        // Updated directly rather than through the model: Visit has UPDATED_AT
        // disabled and there is nothing here worth firing events for.
        Visit::whereKey($visitId)->update($update);

        return response()->json([], 204);
    }
}
