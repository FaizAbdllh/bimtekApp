<?php

namespace App\Http\Controllers;

use App\Mail\DokumenVerifiedRejectedMail;
use App\Models\Bimtek;
use App\Models\DokumenPersyaratanPeserta;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class VerifikasiDokumenController extends Controller
{
    /**
     * Tampilkan halaman form unggah berkas persyaratan bagi peserta (Untuk perbaikan berkas).
     */
    public function uploadForm(Bimtek $bimtek): View
    {
        $this->ensureDocumentVerificationEnabled($bimtek);

        $user = Auth::user();

        $isPeserta = $bimtek->peserta()->where('user_id', $user->id)->exists();
        if (! $isPeserta) {
            abort(403, 'Anda bukan peserta resmi dari kegiatan bimtek ini.');
        }

        $assignment = DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->first();

        $syaratDokumens = $bimtek->syaratDokumens;

        $userDokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->latest('uploaded_at')
            ->get();

        $dokumenMap = $userDokumen->keyBy('syarat_dokumen_id');

        return view('verifikasi-dokumen.upload', compact(
            'bimtek',
            'assignment',
            'dokumenMap',
            'syaratDokumens'
        ));
    }

    /**
     * Simpan dokumen persyaratan yang diunggah oleh peserta.
     */
    public function upload(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->ensureDocumentVerificationEnabled($bimtek);

        $user = Auth::user();
        $isPeserta = $bimtek->peserta()
            ->where('user_id', $user->id)
            ->exists();

        if (! $isPeserta) {
            abort(403, 'Anda bukan peserta resmi dari kegiatan bimtek ini.');
        }

        $syaratRule = Rule::exists('syarat_dokumens', 'id')
            ->where(fn ($query) => $query->where('bimtek_id', $bimtek->id));
        $fileRule = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';

        if ($request->has('syarat_dokumen_id') || $request->hasFile('file')) {
            $validated = $request->validate([
                'syarat_dokumen_id' => ['required', $syaratRule],
                'file' => $fileRule,
            ], [
                'file.max' => 'Ukuran file maksimal 5MB.',
                'file.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            ]);
            $files = [$validated['syarat_dokumen_id'] => $validated['file']];
        } else {
            $input = $request->all();
            if (isset($input['dokumen']) && is_array($input['dokumen'])) {
                $input['dokumen'] = array_filter($input['dokumen'], fn ($file) => $file !== null);
            }

            $validated = Validator::make($input, [
                'dokumen' => 'required|array|min:1',
                'dokumen.*' => $fileRule,
            ], [
                'dokumen.required' => 'Pilih setidaknya satu dokumen untuk diunggah.',
                'dokumen.*.max' => 'Ukuran file maksimal 5MB.',
                'dokumen.*.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            ])->validate();
            $files = $validated['dokumen'];

            Validator::make(['syarat_dokumen_ids' => array_keys($files)], [
                'syarat_dokumen_ids.*' => ['required', $syaratRule],
            ], [
                'syarat_dokumen_ids.*.exists' => 'Dokumen yang dipilih tidak sesuai dengan kegiatan ini.',
            ])->validate();
        }

        foreach ($files as $syaratId => $file) {
            $oldDokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
                ->where('user_id', $user->id)
                ->where('syarat_dokumen_id', $syaratId)
                ->first();
            $oldPath = $oldDokumen?->file_path;

            $filePath = $file->store("dokumen-persyaratan/{$bimtek->id}", config('filesystems.upload_disk'));
            if ($filePath === false) {
                abort(500, 'Gagal menyimpan dokumen. Silakan coba lagi.');
            }

            DokumenPersyaratanPeserta::updateOrCreate(
                [
                    'bimtek_id' => $bimtek->id,
                    'user_id' => $user->id,
                    'syarat_dokumen_id' => $syaratId,
                ],
                [
                    'file_path' => $filePath,
                    'file_name' => $file->getClientOriginalName(),
                    'status' => 'pending',
                    'uploaded_at' => now(),
                ]
            );

            if ($oldPath && ! DokumenPersyaratanPeserta::where('file_path', $oldPath)->exists()) {
                Storage::disk(config('filesystems.upload_disk'))->delete($oldPath);
            }
        }

        DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->whereIn('status_verifikasi', ['invited', 'rejected'])
            ->update(['status_verifikasi' => 'pending']);

        return redirect()
            ->route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id)
            ->with('success', 'Dokumen berhasil diunggah. Menunggu pemeriksaan panitia.');
    }

    /**
     * Tampilkan dasbor meja verifikasi berkas bagi kelompok kerja panitia.
     */
    public function index(Bimtek $bimtek): View
    {
        $this->authorizePicPanitia($bimtek);
        $this->ensureDocumentVerificationEnabled($bimtek);
        
        $syaratDokumens = $bimtek->syaratDokumens;

        $pesertaList = $bimtek->peserta()
            ->with(['dokumenPersyaratan' => function ($query) use ($bimtek) {
                $query->where('bimtek_id', $bimtek->id)->latest('uploaded_at');
            }])
            ->get()
            ->map(function ($peserta) use ($bimtek) {
                $assignment = DB::table('bimtek_pesertas')
                    ->where('bimtek_id', $bimtek->id)
                    ->where('user_id', $peserta->id)
                    ->first();

                $dokumenBySyaratId = $peserta->dokumenPersyaratan->keyBy('syarat_dokumen_id');

                return [
                    'user' => $peserta,
                    'status_verifikasi' => $assignment->status_verifikasi ?? 'invited',
                    'dokumen' => $dokumenBySyaratId,
                ];
            });

        return view('verifikasi-dokumen.index', compact('bimtek', 'pesertaList', 'syaratDokumens'));
    }

    /**
     * Aksi Persetujuan Dokumen oleh Panitia.
     */
    public function approve(Request $request, Bimtek $bimtek, string $userId, string $syaratId): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);
        $this->ensureDocumentVerificationEnabled($bimtek);

        $dokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $userId)
            ->where('syarat_dokumen_id', $syaratId)
            ->firstOrFail();

        $dokumen->update([
            'status' => 'approved',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'catatan_verifikasi' => $request->input('catatan_verifikasi') ?? $request->input('catatan'),
        ]);

        $this->updatePesertaStatusVerifikasi($bimtek, $dokumen->user_id);

        return $this->redirectSetelahAksi(
            $bimtek,
            $dokumen->user_id,
            'Dokumen dinyatakan sah dan disetujui.'
        );
    }

    public function reject(Request $request, Bimtek $bimtek, string $userId, string $syaratId): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);
        $this->ensureDocumentVerificationEnabled($bimtek);

        $validated = $request->validate([
            'catatan_verifikasi' => 'required|string|max:1000',
        ]);

        $dokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $userId)
            ->where('syarat_dokumen_id', $syaratId)
            ->firstOrFail();

        $dokumen->update([
            'status' => 'rejected',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'catatan_verifikasi' => $validated['catatan_verifikasi'],
        ]);

        DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $dokumen->user_id)
            ->update(['status_verifikasi' => 'rejected']);

        try {
            $peserta = User::find($dokumen->user_id);
            $uploadUrl = route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id);
            Mail::to($peserta->email)->send(
                new DokumenVerifiedRejectedMail($bimtek, $peserta, 'rejected', $validated['catatan_verifikasi'], $uploadUrl)
            );
        } catch (\Exception $e) {
            Log::error('Gagal mengirim email notifikasi penolakan dokumen: '.$e->getMessage());
        }

        return $this->redirectSetelahAksi(
            $bimtek,
            $dokumen->user_id,
            'Dokumen ditolak. Sistem telah mengirimkan email instruksi perbaikan kepada peserta.'
        );
    }

    /**
     * Kembali ke halaman index. Modal peserta dibuka lagi selama
     * masih ada dokumen berstatus pending; tertutup jika semuanya sudah ditindak.
     */
    private function redirectSetelahAksi(Bimtek $bimtek, int|string $userId, string $message): RedirectResponse
    {
        $masihPending = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->exists();

        $redirect = redirect()
            ->route('bimtek.verifikasi-dokumen.index', $bimtek->id)
            ->with('success', $message);

        return $masihPending
            ? $redirect->with('open_modal', $userId)
            : $redirect;
    }

    /**
     * Mesin Otomatisasi Kelulusan Verifikasi Berkas BBPMP Sumbar.
     */
    protected function updatePesertaStatusVerifikasi(Bimtek $bimtek, string $userId): void
    {
        $jumlahDokumenWajib = DB::table('syarat_dokumens')
            ->where('bimtek_id', $bimtek->id)
            ->where('is_wajib', 1)
            ->count();

        $jumlahApproved = DB::table('dokumen_persyaratan_peserta')
            ->join('syarat_dokumens', 'dokumen_persyaratan_peserta.syarat_dokumen_id', '=', 'syarat_dokumens.id')
            ->where('dokumen_persyaratan_peserta.bimtek_id', $bimtek->id)
            ->where('dokumen_persyaratan_peserta.user_id', $userId)
            ->where('syarat_dokumens.is_wajib', 1)
            ->where('dokumen_persyaratan_peserta.status', 'approved')
            ->count();

                if ($jumlahDokumenWajib > 0 && $jumlahDokumenWajib === $jumlahApproved) {
            $statusSekarang = DB::table('bimtek_pesertas')
                ->where('bimtek_id', $bimtek->id)
                ->where('user_id', $userId)
                ->value('status_verifikasi');

            // Sudah verified: jangan proses dan kirim email lagi
            if ($statusSekarang === 'verified') {
                return;
            }

            DB::table('bimtek_pesertas')
                ->where('bimtek_id', $bimtek->id)
                ->where('user_id', $userId)
                ->update(['status_verifikasi' => 'verified', 'updated_at' => now()]);

            try {
                $peserta = User::find($userId);
                Mail::to($peserta->email)->send(
                    new DokumenVerifiedRejectedMail($bimtek, $peserta, 'verified')
                );
            } catch (\Exception $e) {
                Log::error('Gagal memproses pengiriman email kelulusan dokumen: '.$e->getMessage());
            }
        }
    }

    /**
     * Unduh berkas fisik dokumen persyaratan.
     */
    public function download(Bimtek $bimtek, string $userId, string $syaratId)
    {
        $this->ensureDocumentVerificationEnabled($bimtek);

        $user = Auth::user();
        $isPicPanitia = $bimtek->pic_user_id === $user->id || $bimtek->panitia()->where('user_id', $user->id)->exists();
        $isOwner = $userId === (string) $user->id;

        if (! $isPicPanitia && ! $isOwner && ! $user->isAdminIt()) {
            abort(403, 'Akses ditolak.');
        }

        $dokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $userId)
            ->where('syarat_dokumen_id', $syaratId)
            ->firstOrFail();

        return Storage::disk(config('filesystems.upload_disk'))->download($dokumen->file_path, $dokumen->file_name);
    }

    /**
     * Pratinjau berkas persyaratan PDF atau gambar.
     */
    public function preview(Bimtek $bimtek, string $userId, string $syaratId)
    {
        $this->ensureDocumentVerificationEnabled($bimtek);

        $user = Auth::user();
        $isPicPanitia = $bimtek->pic_user_id === $user->id || $bimtek->panitia()->where('user_id', $user->id)->exists();
        $isOwner = $userId === (string) $user->id;

        if (! $isPicPanitia && ! $isOwner && ! $user->isAdminIt()) {
            abort(403, 'Anda tidak memiliki hak otoritas untuk melihat berkas dokumen ini.');
        }

        $dokumen = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $userId)
            ->where('syarat_dokumen_id', $syaratId)
            ->firstOrFail();

        $filePath = Storage::disk(config('filesystems.upload_disk'))->path($dokumen->file_path);
        $mimeType = Storage::disk(config('filesystems.upload_disk'))->mimeType($dokumen->file_path);

        if (! in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            abort(415, 'Format berkas tidak mendukung pratinjau. Silakan gunakan tombol unduh.');
        }

        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition('inline', $dokumen->file_name);
    }

    protected function authorizePicPanitia(Bimtek $bimtek): void
    {
        $user = Auth::user();
        $isPic = $bimtek->pic_user_id === $user->id;
        $isPanitia = $bimtek->panitia()->where('user_id', $user->id)->exists();

        if (! $isPic && ! $isPanitia) {
            abort(403, 'Wewenang terbatas! Modul ini dikunci khusus bagi PIC atau jajaran Panitia Pokja.');
        }
    }

    protected function ensureDocumentVerificationEnabled(Bimtek $bimtek): void
    {
        if (! $bimtek->isEksternal() || ! $bimtek->butuh_verifikasi_dokumen) {
            abort(403, 'Verifikasi dokumen hanya tersedia untuk kegiatan eksternal yang mengaktifkan pemeriksaan berkas.');
        }
    }
}