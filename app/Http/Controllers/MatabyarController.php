<?php

namespace App\Http\Controllers;

use App\Models\PricingFeature;
use App\Models\PricingTab;
use App\Support\Seo;

/**
 * مطب یار — the product page for the clinic site + booking system, sold to
 * doctors directly (/fa/matabyar).
 *
 * The add-ons a doctor can pick (SMS panel, hosting, support, content
 * changes) are the modules of the standalone pricing tab with this slug, so
 * their prices are edited in the panel's pricing section like any other. A
 * request goes through PricingController::store and lands in «درخواست‌های
 * قیمت» with the picked options. Until a base price is set, the page shows
 * «تماس بگیرید» instead of figures.
 */
class MatabyarController extends Controller
{
    public const TAB_SLUG = 'matabyar';

    /** The public demo, with sample doctor and patients. */
    public const DEMO_URL = 'https://matabyar.tizmiz.com';

    public function show(string $locale)
    {
        // Persian only: the product is built around Iranian gateways and SMS.
        if ($locale !== 'fa') {
            return redirect()->route('matabyar', ['locale' => 'fa'], 301);
        }

        $tab = PricingTab::query()
            ->with(['features' => fn ($q) => $q->with('group')->active()])
            ->active()
            ->where('slug', self::TAB_SLUG)
            ->first();

        $offer = $tab ? [
            'id' => $tab->id,
            'basePrice' => (int) $tab->base_price,
            'options' => $tab->allFeatures()->map(fn (PricingFeature $f) => [
                'id' => $f->id,
                'title' => $f->displayTitle('fa'),
                'description' => $f->getTranslation('description', 'fa', false),
                'price' => $f->effectivePrice(),
                'priceType' => $f->price_type,
                'included' => $f->is_included,
                'checked' => $f->is_included || $f->is_default_checked,
            ])->values()->all(),
        ] : null;

        $url = route('matabyar', ['locale' => 'fa']);

        $seo = Seo::make()
            ->title('مطب یار | سایت اختصاصی پزشک با نوبت‌دهی و پرداخت آنلاین')
            ->description('سایت اختصاصی مطب با نام و برند خود پزشک: نوبت‌دهی و پیش‌پرداخت آنلاین، ورود پیامکی بیمار، پیامک یادآوری، پنل منشی‌ها و سه زبان. دمو را ببینید و برای راه‌اندازی تماس بگیرید.')
            ->image(asset('images/matabyar/main.webp'))
            ->alternates(['fa' => $url]);

        return view('pages.matabyar', [
            'offer' => $offer,
            'demoUrl' => self::DEMO_URL,
            'seo' => $seo,
        ]);
    }
}
