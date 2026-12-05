<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('member')->check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login sebagai member untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
