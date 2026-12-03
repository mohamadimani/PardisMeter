<?php

namespace App\Http\Controllers;

use App\Models\PricingFeature;
use App\Models\PricingRequest;
use App\Models\PricingTab;
use App\Support\Seo;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function index(string $locale)
    {
        $tabs = PricingTab::query()
            ->with(['features' => fn ($q) => $q->with('group')->active()])
            ->active()
            // Standalone tabs are priced on their own product page. Guarded: the
            // code reaches the server before the column's migration is run.
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('pricing_tabs', 'is_standalone'), fn ($q) => $q->where('is_standalone', false))
            ->translatedIn()
            ->orderBy('sort_order')
            ->get();

        // The whole calculator runs client-side in Alpine, so the entire
        // catalogue is serialised once here rather than round-tripping to the
        // server on every tick. See resources/views/pages/pricing.blade.php.
        $payload = $tabs->map(fn (PricingTab $tab) => $this->serialiseTab($tab, $locale))->values();

        $seo = Seo::make()
            ->title(__('site.pricing.meta_title'))
            ->description(__('site.pricing.meta_description'))
            ->alternatesForRoute('pricing');

        return view('pages.pricing', compact('tabs', 'payload', 'seo'));
    }

    public function store(Request $request, string $locale): RedirectResponse
    {
        // No email field: the form asks for a name, a phone number and notes only.
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'min:5', 'max:30'],
            'message' => ['nullable', 'string', 'max:3000'],
            'custom_features' => ['nullable', 'string', 'max:2000'],
            'tab_id' => ['required', 'integer', 'exists:pricing_tabs,id'],
            'feature_ids' => ['nullable', 'string', 'max:2000'],
            'return_to' => ['nullable', 'in:matabyar'],
            'website' => ['nullable', 'size:0'],   // honeypot: bots fill it, humans never see it
        ], [
            'name.required' => __('site.contact.v_name_required'),
            'phone.required' => __('site.contact.v_phone_required'),
        ]);

        $tab = PricingTab::query()->active()->findOrFail($data['tab_id']);

        // The totals are recomputed from the database. What the browser posted is
        // only a list of ids — a hidden input holding a price would be a number
        // the visitor can edit, and it would land in the admin inbox as fact.
        $ids = collect(explode(',', $data['feature_ids'] ?? ''))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique();

        /*
         * Included modules are saved too, even though the visitor never ticked
         * them — they are locked on, not optional. Without them the admin's copy
         * of the request lists only the extras and says nothing about the work
         * that is actually in the base package, which is the bulk of the job.
         * They cost nothing, so the total is unaffected.
         */
        $features = $tab->allFeatures()
            ->filter(fn (PricingFeature $f) => $f->is_included || $ids->contains($f->id))
            ->sortByDesc('is_included');

        $selected = $features->map(fn (PricingFeature $f) => [
            'id' => $f->id,
            'title' => $f->displayTitle($locale),
            'price' => $f->effectivePrice(),
            'price_type' => $f->price_type,
            'included' => $f->is_included,
        ])->values()->all();

        $pricingRequest = PricingRequest::create([
            'pricing_tab_id' => $tab->id,
            'tab_title' => $tab->displayTitle($locale),
            'name' => $data['name'],
            'phone' => $data['phone'],
            'message' => $data['message'] ?? null,
            'custom_features' => $data['custom_features'] ?? null,
            'selected_features' => $selected,
            'base_price' => $tab->base_price,
            'total_price' => $tab->base_price + array_sum(array_column($selected, 'price')),
            'locale' => $locale,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);

        if (\App\Support\Bale\BaleNotifier::enabledFor('pricing')) {
            \App\Support\Bale\BaleNotifier::sendAfterResponse(
                \App\Support\Bale\BaleMessage::pricing($pricingRequest)
            );
        }

        if (\App\Support\Rubika\RubikaNotifier::enabledFor('pricing')) {
            \App\Support\Rubika\RubikaNotifier::sendAfterResponse(
                \App\Support\Rubika\RubikaMessage::pricing($pricingRequest)
            );
        }

        // A product page that posts here gets its visitor back, not the calculator.
        return redirect()
            ->to(route($data['return_to'] ?? 'pricing', ['locale' => $locale]) . (isset($data['return_to']) ? '#order' : ''))
            ->with('pricing_sent', true);
    }

    /**
     * One tab, flattened for the browser: grouped modules plus the numbers the
     * calculator needs. Prices are integers in Toman; formatting is the view's job.
     */
    protected function serialiseTab(PricingTab $tab, string $locale): array
    {
        $groups = $tab->allFeatures()
            ->groupBy(fn (PricingFeature $f) => $f->group?->id ?? 0)
            ->map(function ($features, $groupId) use ($locale) {
                $group = $features->first()->group;

                return [
                    'id' => (int) $groupId,
                    'title' => $group?->displayTitle($locale) ?? __('site.pricing.other_group'),
                    'icon' => $group?->icon,
                    'sort' => $group?->sort_order ?? PHP_INT_MAX,
                    'features' => $features->map(fn (PricingFeature $f) => [
                        'id' => $f->id,
                        'title' => $f->displayTitle($locale),
                        'description' => $f->getTranslation('description', $locale, false),
                        'price' => $f->effectivePrice(),
                        'priceType' => $f->price_type,
                        'included' => $f->is_included,
                        'checked' => $f->is_included || $f->is_default_checked,
                        // Smallest ready-made package holding it (1–3); null = none.
                        'tier' => $f->is_included ? null : $f->package_tier,
                    ])->values()->all(),
                ];
            })
            ->sortBy('sort')
            ->values()
            ->all();

        return [
            'id' => $tab->id,
            'slug' => $tab->slug,
            'title' => $tab->displayTitle($locale),
            'tagline' => $tab->getTranslation('tagline', $locale, false),
            'description' => $tab->getTranslation('description', $locale, false),
            'icon' => $tab->icon,
            'basePrice' => $tab->base_price,
            'baseNote' => $tab->getTranslation('base_note', $locale, false),
            'popular' => $tab->is_popular,
            'groups' => $groups,
        ];
    }
}
