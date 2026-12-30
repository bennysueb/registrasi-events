<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Setting;

class PreventAccessDuringMaintenance
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Cek apakah maintenance mode aktif di database (global setting)
        $maintenanceMode = Setting::withoutGlobalScopes()
            ->whereNull('organizer_id')
            ->where('key', 'app_maintenance_mode')
            ->first()?->value === '1';

        if ($maintenanceMode) {
            $user = Auth::user();

            // 2. Jika user sudah login
            if ($user) {
                // Jika Super Admin, izinkan akses
                if ($user->isSuperAdmin()) {
                    return $next($request);
                }

                // Jika bukan Super Admin, keluarkan (logout) secara paksa
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Sistem sedang dalam pemeliharaan (maintenance). Hanya akun Super Admin yang diizinkan masuk.'
                ]);
            }

            // 3. Pengecualian untuk rute-rute penting agar halaman login dan fungsionalitasnya tetap bekerja
            if ($request->is('login') || 
                $request->routeIs('login') || 
                $request->is('logout') || 
                $request->routeIs('logout') ||
                $request->is('livewire/*') ||
                $request->is('media/*') ||
                $request->is('storage/*')
            ) {
                return $next($request);
            }

            // 4. Ambil pesan kustom dari database
            $message = Setting::withoutGlobalScopes()
                ->whereNull('organizer_id')
                ->where('key', 'app_maintenance_message')
                ->first()?->value ?? 'Sistem kami sedang dalam pemeliharaan terjadwal untuk meningkatkan layanan kami. Kami akan segera kembali!';

            // 5. Tampilkan halaman maintenance secara langsung dengan status code 503
            return response()->view('errors.maintenance', compact('message'), 503);
        }

        return $next($request);
    }
}
