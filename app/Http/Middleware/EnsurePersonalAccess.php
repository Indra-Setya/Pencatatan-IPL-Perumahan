<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePersonalAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredPin = (string) config('ipl.access_pin', '');

        if ($configuredPin === '') {
            return $next($request);
        }

        if ($request->session()->get('ipl_authenticated') === true) {
            return $next($request);
        }

        return redirect()
            ->guest(route('login'))
            ->with('info', 'Masukkan PIN akses pribadi Anda untuk membuka LokaIPL.');
    }
}
