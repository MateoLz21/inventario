<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $minutos = (int) config('inventario.inactividad_minutos', 30);
        $ultimaActividad = session('ultima_actividad_at');

        if ($ultimaActividad && Carbon::parse($ultimaActividad)->lte(now()->subMinutes($minutos))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('estado', 'La sesión se cerró por inactividad.');
        }

        session(['ultima_actividad_at' => now()]);

        return $next($request);
    }
}
