<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureInvestor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('investor')->check()) {
            return redirect()->route('investor.login', ['locale' => $request->route('locale')]);
        }

        return $next($request);
    }
}
