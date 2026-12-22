<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSurauMaklumatLengkap
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return $next($request);
        }

        $activeRole = session('active_role')
            ?? auth()->user()->roles->first()?->slug;

        if ($activeRole !== 'surau') {
            return $next($request);
        }

        // Halaman ini mesti sentiasa boleh dicapai supaya pentadbir boleh
        // melengkapkan maklumat surau terlebih dahulu.
        if ($request->routeIs('surau.maklumat.*', 'surau.pilih', '2fa.*', 'logout')) {
            return $next($request);
        }

        $surau = auth()->user()->activeSurau();

        // Jika rekod surau belum wujud, biarkan controller sedia ada menguruskan
        // keadaan tersebut tanpa menambah redirect yang tidak berkesudahan.
        if (!$surau || $surau->status_maklumat === 'DIKEMASKINI_SEPENUHNYA') {
            return $next($request);
        }

        if (!$surau->isSediaAda()) {
            return redirect()
                ->route('surau.maklumat.edit')
                ->with('info', 'Maklumat daripada permohonan pendaftaran anda telah dipindahkan secara automatik. Sila semak ketepatan dan klik "Sahkan Maklumat Surau" untuk meneruskan ke papan pemuka.');
        }

        return redirect()
            ->route('surau.maklumat.edit')
            ->with('warning', 'Sila lengkapkan dan simpan maklumat asas surau sebelum menggunakan menu lain.');
    }
}
