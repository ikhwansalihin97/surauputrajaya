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

        return redirect()
            ->route('surau.maklumat.edit')
            ->with('warning', 'Sila lengkapkan dan simpan maklumat surau sebelum menggunakan menu lain.');
    }
}
