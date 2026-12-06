<?php

namespace App\Http\Controllers;

use App\Models\Investment;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class InvestorPanelController extends Controller
{
    public function index(string $locale)
    {
        $investor = Auth::guard('investor')->user();

        $investments = $investor->investments()->with(['project', 'unit'])->latest()->get();

        $totals = [
            'count' => $investments->count(),
            'pending_amount' => (int) $investments->where('status', Investment::STATUS_PENDING_PAYMENT)->sum('amount'),
            'paid_amount' => (int) $investments->where('status', Investment::STATUS_PAID)->sum('amount'),
            'paid_area' => (float) $investments->where('status', Investment::STATUS_PAID)->sum('area'),
        ];

        // Projects with a PAID stake only, grouped for the "my projects" cards.
        $projects = $investments->where('status', Investment::STATUS_PAID)->filter(fn ($i) => $i->project)
            ->groupBy('real_estate_project_id')
            ->map(fn ($group) => [
                'project' => $group->first()->project,
                'area' => (float) $group->sum('area'),
                'amount' => (int) $group->sum('amount'),
            ])->values();

        $seo = $this->seo($this->t('پنل سرمایه‌گذار | پردیس متر', 'Investor panel | Pardis Meter', 'لوحة المستثمر | پردیس متر'));

        return view('pages.investor.panel', compact('investor', 'investments', 'projects', 'totals', 'locale', 'seo'));
    }

    public function show(string $locale, string $code)
    {
        $investment = $this->findOwned($code)->load(['project', 'unit']);

        $seo = $this->seo($this->t('جزئیات سرمایه‌گذاری | پردیس متر', 'Investment details | Pardis Meter', 'تفاصيل الاستثمار | پردیس متر'));

        return view('pages.investor.investment', compact('investment', 'locale', 'seo'));
    }

    /** Only an unpaid order can be cancelled; paid orders are never touched here. */
    public function cancel(string $locale, string $code): RedirectResponse
    {
        $investment = $this->findOwned($code);

        if ($investment->status === Investment::STATUS_PENDING_PAYMENT) {
            $investment->update(['status' => Investment::STATUS_CANCELLED]);
        }

        return redirect()->route('investor.investments.show', ['locale' => $locale, 'code' => $investment->code])
            ->with('investment_cancelled', true);
    }

    private function findOwned(string $code): Investment
    {
        return Auth::guard('investor')->user()
            ->investments()
            ->where('code', $code)
            ->firstOrFail();
    }

    private function seo(string $title)
    {
        return Seo::make()->title($title)->noindex(true);
    }

    private function t(string $fa, string $en, string $ar): string
    {
        return match (app()->getLocale()) {
            'fa' => $fa,
            'ar' => $ar,
            default => $en,
        };
    }
}
