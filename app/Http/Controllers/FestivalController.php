<?php

namespace App\Http\Controllers;

use App\Models\Festival;
use App\Models\FestivalOrder;
use App\Support\FestivalOrders;
use App\Support\Payment\ZarinPal;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Festival landing pages: /fa/offer/{slug}. Persian only.
 *
 * An order is paid in full through ZarinPal. Until a merchant id is set in
 * the panel, the same form saves the order as a request (status "request")
 * and the owner calls the buyer, so the page works from day one.
 */
class FestivalController extends Controller
{
    public function show(string $locale, string $slug)
    {
        if ($locale !== 'fa') {
            return redirect()->route('festival.show', ['locale' => 'fa', 'slug' => $slug], 301);
        }

        $festival = $this->find($slug);
        $packages = $festival->packageList();

        $seo = Seo::make()
            ->title($festival->title . ' | بامبو وب')
            ->description($festival->subtitle ?: $festival->headline ?: $festival->title)
            ->alternates(['fa' => route('festival.show', ['locale' => 'fa', 'slug' => $festival->slug])]);

        return view('pages.festival', [
            'festival' => $festival,
            'packages' => $packages,
            'common' => $festival->commonFeatureList(),
            'faqs' => collect($festival->faqs ?? [])->filter(fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null))->values(),
            'gateway' => ZarinPal::isConfigured(),
            'seo' => $seo,
        ]);
    }

    public function order(Request $request, string $locale, string $slug): RedirectResponse
    {
        $festival = $this->find($slug);
        $back = route('festival.show', ['locale' => 'fa', 'slug' => $festival->slug]) . '#order';

        if (! $festival->isRunning()) {
            return redirect()->to($back)->with('festival_error', 'این جشنواره الان فعال نیست.');
        }

        $data = $request->validate([
            'package' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:30', 'regex:/^[\d۰-۹٠-٩+\-\s]+$/u'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'size:0'],   // honeypot
        ], [
            'package.required' => 'یک پکیج انتخاب کن.',
            'name.required' => 'نامت رو بنویس.',
            'phone.required' => 'شماره‌ی موبایلت رو بنویس.',
            'phone.min' => 'شماره‌ی موبایل درست نیست.',
            'phone.regex' => 'شماره‌ی موبایل درست نیست.',
        ]);

        // The price comes from the database, never from the form.
        $package = $festival->package($data['package']);
        if (! $package) {
            return redirect()->to($back)->withInput()->withErrors(['package' => 'یک پکیج انتخاب کن.']);
        }

        $order = FestivalOrder::create([
            'festival_id' => $festival->id,
            'package_key' => $package['key'],
            'package_title' => $package['title'],
            'amount' => $package['price'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'business_name' => $data['business_name'] ?? null,
            'domain' => $data['domain'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => ZarinPal::isConfigured() ? 'pending' : 'request',
            'ip_address' => $request->ip(),
        ]);

        if ($order->status === 'request') {
            FestivalOrders::recordRequest($order);

            return redirect()->to($back)->with('festival_result', ['status' => 'request', 'code' => $order->code]);
        }

        $payment = ZarinPal::request(
            $order->amount,
            route('festival.callback', ['locale' => 'fa', 'slug' => $festival->slug, 'order' => $order->code]),
            $festival->title . ' — ' . $package['title'] . ' — ' . $order->code,
            $order->phone,
        );

        if (! $payment['ok']) {
            $order->update(['status' => 'failed']);

            return redirect()->to($back)->withInput()
                ->with('festival_error', 'اتصال به درگاه پرداخت انجام نشد. چند دقیقه‌ی دیگه دوباره امتحان کن یا با ما تماس بگیر.');
        }

        $order->update(['authority' => $payment['authority']]);

        return redirect()->away($payment['url']);
    }

    public function callback(Request $request, string $locale, string $slug): RedirectResponse
    {
        abort_unless(Schema::hasTable('festivals') && Schema::hasTable('festival_orders'), 404);

        $festival = Festival::query()->where('slug', $slug)->firstOrFail();
        $back = route('festival.show', ['locale' => 'fa', 'slug' => $festival->slug]) . '#order';

        $order = FestivalOrder::query()->where('festival_id', $festival->id)
            ->where('code', (string) $request->query('order'))->firstOrFail();

        if ($order->status === 'paid') {
            return redirect()->to($back)->with('festival_result', ['status' => 'paid', 'code' => $order->code, 'ref' => $order->ref_id]);
        }

        $authority = (string) $request->query('Authority');

        if ($request->query('Status') !== 'OK' || $authority === '' || $authority !== $order->authority) {
            return redirect()->to($back)->with('festival_result', ['status' => 'failed', 'code' => $order->code]);
        }

        $result = ZarinPal::verify($order->amount, $authority);

        if (! $result['ok']) {
            // Keep the order pending so a temporary verification failure can be retried.
            return redirect()->to($back)->with('festival_result', ['status' => 'failed', 'code' => $order->code]);
        }

        $order = FestivalOrders::markPaid($order, $result['ref_id'], $result['card_pan'] ?? null);

        return redirect()->to($back)->with('festival_result', ['status' => 'paid', 'code' => $order->code, 'ref' => $order->ref_id]);
    }

    protected function find(string $slug): Festival
    {
        abort_unless(Schema::hasTable('festivals'), 404);

        // A switched-off festival is gone for visitors; an ended one still
        // shows, with a "finished" note instead of the order form.
        return Festival::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
    }
}
