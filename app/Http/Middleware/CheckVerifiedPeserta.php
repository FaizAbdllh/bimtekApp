<?php

namespace App\Http\Middleware;

use App\Models\Bimtek;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckVerifiedPeserta
{
    /**
     * Memblokir peserta yang belum verified dokumen untuk fitur absensi,
     * tugas, dan sertifikat jika Bimtek butuh verifikasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bimtek = $request->route('bimtek');

        if (! $bimtek instanceof Bimtek) {
            return $next($request);
        }

        if (! $bimtek->butuh_verifikasi_dokumen) {
            return $next($request);
        }

        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        // Bypass untuk selain Peserta Eksternal (Admin, Kepala, PPK, dst.)
        if (($user->role->nama_peran ?? '') !== 'Peserta Eksternal') {
            return $next($request);
        }

        // Bypass untuk PIC/Panitia pada Bimtek ini
        if (in_array($user->getPeranKontekstual($bimtek), ['pic', 'panitia'], true)) {
            return $next($request);
        }

        $pivot = DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $pivot) {
            return redirect()->route('dashboard')
                ->with('error', 'Anda tidak terdaftar di kelas Bimtek ini.');
        }

        $statusVerifikasi = $pivot->status_verifikasi ?? 'invited';

        if ($statusVerifikasi === 'invited') {
            return redirect()
                ->route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id)
                ->with('info', 'Silakan unggah dokumen persyaratan terlebih dahulu.');
        }

        if ($statusVerifikasi === 'pending') {
            return redirect()
                ->route('dashboard')
                ->with('info', 'Dokumen Anda sedang menunggu pemeriksaan panitia.');
        }

        if ($statusVerifikasi === 'rejected') {
            return redirect()
                ->route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id)
                ->with('error', 'Berkas Anda sebelumnya ditolak panitia. Silakan unggah perbaikan dokumen.');
        }

        if ($statusVerifikasi !== 'verified') {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Akses ditolak karena status verifikasi tidak valid.');
        }

        return $next($request);
    }
}