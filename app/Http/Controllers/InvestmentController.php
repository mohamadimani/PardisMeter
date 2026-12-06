<?php

namespace App\Http\Controllers;

use App\Models\RealEstateProject;
use App\Services\InvestmentOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvestmentController extends Controller
{
    public function store(Request $request, string $locale, string $slug, InvestmentOrderService $orders): RedirectResponse
    {
        $project = RealEstateProject::query()
            ->published()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        $input = $request->validate([
            'unit_id' => ['nullable', 'integer'],
            'mode' => ['required', 'in:area,amount'],
            'value' => ['required', 'string', 'max:30'],
        ]);

        // Throws a validation error (shown on the project page) if anything is off.
        $quote = $orders->quote($project, $input['unit_id'] ?? null, $input['mode'], $input['value']);

        $investor = Auth::guard('investor')->user();

        if (! $investor) {
            session(['investment_intent' => [
                'project_id' => $project->id,
                'unit_id' => $input['unit_id'] ?? null,
                'mode' => $input['mode'],
                'value' => $input['value'],
            ]]);

            return redirect()->route('investor.login', ['locale' => $locale]);
        }

        $investment = $orders->createPending($investor, $project, $quote);

        return redirect()->route('investor.investments.show', ['locale' => $locale, 'code' => $investment->code])->with('investment_created', true);
    }
}
