<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBimtekRole
{
    /**
     * Cek apakah user memiliki peran kontekstual tertentu dalam bimtek.
     *
     * @param  string  ...$peranKontekstual  Daftar peran yang diizinkan (pic, panitia, peserta)
     */
    public function handle(Request $request, Closure $next, string ...$peranKontekstual): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Bisa berupa model Bimtek (route model binding) atau ID mentah
        $bimtek = $request->route('bimtek') ?? $request->route('bimtek_id');

        if (! $bimtek) {
            abort(400, 'Bimtek ID tidak ditemukan.');
        }

        $userPeran = $user->getPeranKontekstual($bimtek);

        if (! $userPeran || ! in_array($userPeran, $peranKontekstual, true)) {
            abort(403, 'Anda tidak memiliki akses ke bimtek ini.');
        }

        return $next($request);
    }
}