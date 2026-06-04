<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Tenant;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->route('home')
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        // Share tenant data with all views
        view()->share('currentTenant', $tenant);

        return $next($request);
    }
}