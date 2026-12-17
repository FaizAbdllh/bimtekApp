<?php

namespace App\Http\Controllers;

use App\Models\Bimtek;
use App\Models\LogSistem;
use App\Models\User;
use App\Models\BimtekPemateri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class BimtekController extends Controller
{
    /**
     * Display a listing of bimtek.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        // Mengapus pengajuan.user karena data pengaju kini melekat langsung di relasi pic
        $query = Bimtek::with(['pic', 'peserta', 'panitia']);

        // Admin IT, Kepala, PPK bisa melihat semua riwayat bimtek
        if (! $user->isAdminIt() && ! $user->isKepala() && ! $user->isPpk()) {
            // Pegawai/Peserta hanya melihat kelas di mana dia terlibat secara kontekstual
            $query->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                  ->orWhereHas('panitia', function ($subQ) use ($user) {
                      $subQ->where('user_id', $user->id);
                  })
                  ->orWhereHas('peserta', function ($subQ) use ($user) {
                      $subQ->where('user_id', $user->id);
                  });
            });
        }

        // Filter berdasarkan status alur (State Machine)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Pencarian judul atau lokasi
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul_final', 'like', "%{$search}%")
                    ->orWhere('judul_rencana', 'like', "%{$search}%")
                    ->orWhere('lokasi_aktual', 'like', "%{$search}%");
            });
        }

        $bimteks = $query->latest()->paginate(10)->withQueryString();

        // Opsi disesuaikan dengan transisi status pelaksanaan pasca-approval
        $statusOptions = [
            'persiapan' => 'Persiapan',
            'registrasi' => 'Registrasi',
            'persiapan_selesai' => 'Persiapan Selesai',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        return view('bimtek.index', compact('bimteks', 'statusOptions'));
    }

    /**
     * Display the specified bimtek.
     */
    public function show(Bimtek $bimtek): View
    {
        $this->authorizeAccess($bimtek);
        $user = Auth::user();

        // LOGIKA OTOMATIS: Jika yang mengakses adalah PIC Utama dan statusnya masih 'disetujui_final',
        // langsung naikkan status ke 'persiapan' di database secara senyap.
        if ($bimtek->status === 'disetujui_final' && $bimtek->pic_user_id === $user->id) {
            $bimtek->update([
                'status' => 'persiapan'
            ]);
            
            // Mencatat perubahan ke log sistem agar tetap terlacak resmi
            if (class_exists(LogSistem::class)) {
                LogSistem::info("Status Bimtek ID {$bimtek->id} otomatis diubah dari disetujui_final ke persiapan saat diakses pertama kali oleh PIC.", $user->id);
            }
        }

        // Cek keterlibatan user di kelas ini melalui jembatan bimtek_pesertas
        $isPeserta = $bimtek->peserta()->where('user_id', $user->id)->exists();

        if ($isPeserta && ! $user->isAdminIt()) {
            $bimtek->load([
                'materis' => fn($q) => $q->latest()->take(5),
                'tugas' => fn($q) => $q->orderBy('deadline')->take(5),
                'sesiAbsensis' => fn($q) => $q->latest()->take(5),
                'sertifikats' => fn($q) => $q->where('user_id', $user->id)->latest()->take(5),
            ]);

            // Ambil status berkas kelulusan langsung dari tabel bridge peserta
            $pivot = $bimtek->peserta()->where('user_id', $user->id)->first();
            $statusVerifikasi = $pivot?->pivot->status_verifikasi ?? 'invited';
            $isVerified = $statusVerifikasi === 'verified';

            return view('bimtek.show-peserta', compact('bimtek', 'isVerified', 'statusVerifikasi'));
        }

        // Full view manajemen untuk PIC, Panitia Struktural, dan Manajemen Terkait
        $bimtek->load([
            'pic',
            'panitia',
            'peserta',
            'materis',
            'tugas.pengumpulanTugas',
            'sesiAbsensis',
            'sertifikats.user',
            'fasilitasLogistiks',
            'syaratDokumens'
        ]);

        // Mengumpulkan daftar ID user yang sudah tergabung agar tidak muncul ganda di modal input
        $existingUserIds = array_merge(
            $bimtek->panitia->pluck('id')->toArray(),
            $bimtek->peserta->pluck('id')->toArray(),
            [$bimtek->pic_user_id]
        );

        $availableUsers = User::whereNotIn('id', $existingUserIds)
            ->whereHas('role', function ($q) {
                $q->where('nama_peran', 'Pegawai Internal');
            })
            ->orderBy('name')
            ->get();

        $canManage = ! $bimtek->isLocked()
            && ($bimtek->pic_user_id === $user->id || $bimtek->panitia()->where('user_id', $user->id)->exists());
        $isPic = $bimtek->pic_user_id === $user->id;
        $transitionReadiness = $canManage ? $bimtek->nextTransitionReadiness() : null;

        return view('bimtek.show', compact(
            'bimtek',
            'availableUsers',
            'canManage',
            'isPic',
            'isPeserta',
            'transitionReadiness'
        ));
    }

    /**
     * Generate invite code for a bimtek.
     */
    public function generateInviteCode(Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->isLocked()) {
            return back()->with('error', 'Bimtek telah dikunci dan link registrasi tidak dapat dibuat.');
        }

        if (! $bimtek->isEksternal()) {
            return back()->with('error', 'Link registrasi publik hanya tersedia untuk kegiatan eksternal.');
        }

        if ($bimtek->status !== 'registrasi') {
            return back()->with('error', 'Link registrasi publik hanya dapat dibuat saat fase Registrasi.');
        }

        if (! $bimtek->invite_code) {
            $bimtek->invite_code = Str::upper(Str::random(8));
            $bimtek->save();
        }

        return redirect()->route('bimtek.show', $bimtek)->with('success', 'Kode undangan berhasil dibuat. Silakan bagikan kode kepada para calon peserta.');
    }

    /**
     * Show the form for editing the specified bimtek.
     */
    public function edit(Bimtek $bimtek): View
    {
        $this->authorizePicPanitia($bimtek);
        $bimtek->load(['pic', 'panitia']);

        $statusOptions = [
            'persiapan' => 'Persiapan',
            'registrasi' => 'Registrasi',
            'persiapan_selesai' => 'Persiapan Selesai',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        return view('bimtek.edit', compact('bimtek', 'statusOptions'));
    }

    /**
     * Update the specified bimtek.
     */
    public function update(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        $statusLockResponse = $this->ensurePersiapanForDataChanges($bimtek);
        if ($statusLockResponse) {
            return $statusLockResponse;
        }

        $validated = $request->validate([
            'judul_final' => 'required|string|max:255',
            'lokasi_aktual' => 'nullable|string|max:255',
            'tanggal_mulai_aktual' => 'nullable|date',
            'tanggal_selesai_aktual' => 'nullable|date|after_or_equal:tanggal_mulai_aktual',
            'status' => 'nullable|in:persiapan,registrasi,persiapan_selesai,berlangsung,selesai,dibatalkan',
            'anggaran_disetujui' => 'nullable|numeric|min:0',
            'syarat_kehadiran_persen' => 'nullable|integer|min:0|max:100',
            'syarat_tugas_persen' => 'nullable|integer|min:0|max:100',
            'has_tugas' => 'boolean',
            'syarat_tugas_wajib' => 'boolean',
            'daftar_pemateri' => 'nullable|array',
            'daftar_pemateri.*.nama' => 'nullable|string|max:255',
            'daftar_pemateri.*.asal_instansi' => 'nullable|string|max:255',
        ]);
    
        if ($request->has('syarat_tugas_wajib')) {
            $validated['syarat_tugas_wajib'] = $request->boolean('syarat_tugas_wajib');
        }
        if ($request->has('has_tugas')) {
            $validated['has_tugas'] = $request->boolean('has_tugas');
            if (! $validated['has_tugas']) {
                $validated['syarat_tugas_wajib'] = false;
            }
        }

        // Mencegah bypass status ilegal lewat form input standar
        if (isset($validated['status']) && $validated['status'] !== $bimtek->status) {
            return back()->with('error', 'Perubahan status pelaksanaan hanya dapat dilakukan melalui tombol Kelola Status Bimtek.');
        }

        // Penyaringan modifikasi field major tata kelola anggaran asli DIPA
        $majorFields = ['anggaran_disetujui', 'syarat_kehadiran_persen', 'syarat_tugas_persen', 'syarat_tugas_wajib'];
        $changedMajorFields = [];
        foreach ($majorFields as $field) {
            if (!array_key_exists($field, $validated)) {
                continue;
            }

            if (
                $this->normalizeComparisonValue($bimtek->{$field})
                !== $this->normalizeComparisonValue($validated[$field])
            ) {
                $changedMajorFields[] = $field;
            }
        }

        if (! empty($changedMajorFields)) {
            return back()->with('error', 'Perubahan data keuangan major tidak dapat dilakukan langsung. Gunakan fitur Revisi agar kembali ke alur persetujuan Kepala/PPK.');
        }

        unset($validated['status']);
        
        // Bersihkan data array narasumber
        $validated['daftar_pemateri'] = collect($request->input('daftar_pemateri', []))
            ->filter(fn($p) => ! empty($p['nama']))
            ->values()
            ->map(fn($p) => ['nama' => $p['nama'], 'asal_instansi' => $p['asal_instansi'] ?? null])
            ->all();

        if ($bimtek->mode_pelaksanaan === 'offline') {
            $validated['virtual_meeting_url'] = null;
        } elseif (
            $bimtek->status !== 'persiapan'
            && array_key_exists('virtual_meeting_url', $validated)
            && $validated['virtual_meeting_url'] !== $bimtek->virtual_meeting_url
        ) {
            return back()
                ->withInput()
                ->with('error', 'Link virtual meeting hanya dapat diubah selama fase Persiapan.');
        }

        $bimtek->update($validated);

        return redirect()->route('bimtek.show', $bimtek)->with('success', 'Data bimtek berhasil diperbarui.');
    }

    /**
     * Request revision - Melakukan transisi status langsung pada baris data Bimtek itu sendiri
     */
    public function requestRevisi(Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicOnly($bimtek);

        if ($bimtek->status !== 'disetujui_final') {
            return back()->with('error', 'Revisi hanya dapat diajukan setelah pengajuan disetujui final.');
        }

        // Menurunkan state alur kembali ke revisi agar form pengajuan terbuka untuk PIC
        $bimtek->update([
            'status' => 'perlu_revisi',
            'catatan_kepala' => null,
            'catatan_ppk' => null,
            'kepala_approved_at' => null,
            'ppk_approved_at' => null
        ]);

        return redirect()
            ->route('pengajuan.edit', $bimtek->id)
            ->with('success', 'Status diturunkan ke Perlu Revisi. Silakan perbarui rancangan anggaran biaya Anda.');
    }
    /**
     * Menyimpan data pemateri baru ke dalam kelas Bimtek
     */
    public function storePemateri(Request $request, Bimtek $bimtek)
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->isLocked()) {
            return back()->with('error', 'Bimtek telah dikunci dan pemateri tidak dapat ditambahkan.');
        }

        if (! in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi'])) {
            return back()->with('error', 'Data pemateri hanya dapat ditambahkan selama tahap Persiapan atau Registrasi.');
        }

        $request->validate([
            'nama_pemateri' => 'required|string|max:255',
            'asal_instansi' => 'required|string|max:255',
        ]);

        $bimtek->pemateris()->create($request->only(['nama_pemateri', 'asal_instansi']));

        return redirect()->back()->with('success', 'Data pemateri berhasil ditambahkan.');
    }

    /**
     * Menghapus data pemateri dari kelas Bimtek
     */
    public function destroyPemateri(Bimtek $bimtek, BimtekPemateri $pemateri)
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->isLocked()) {
            return back()->with('error', 'Bimtek telah dikunci dan pemateri tidak dapat dihapus.');
        }

        if (! in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi'])) {
            return back()->with('error', 'Data pemateri hanya dapat dihapus selama tahap Persiapan atau Registrasi.');
        }

        // Pastikan pemateri yang dihapus memang milik bimtek yang sedang dibuka
        if ($pemateri->bimtek_id !== $bimtek->id) {
            abort(403);
        }

        $pemateri->delete();

        return redirect()->back()->with('success', 'Data pemateri berhasil dihapus.');
    }
    /**
     * Assign Panitia to bimtek (Menembak tabel bridge riil `bimtek_panitias`).
     */
    public function assignPanitia(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicOnly($bimtek);

        $statusLockResponse = $this->ensurePersiapanForDataChanges($bimtek);
        if ($statusLockResponse) {
            return $statusLockResponse;
        }

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'fungsi_panitia' => 'required|string|max:100',
        ]);

        $user = User::findOrFail($validated['user_id']);

        if (! $user->isPegawaiInternal()) {
            return back()->with('error', 'Hanya pegawai internal BBPMP yang dapat ditugaskan sebagai panitia.');
        }

        if ($bimtek->panitia()->where('user_id', $validated['user_id'])->exists()) {
            return back()->with('error', 'Pegawai tersebut sudah terdaftar sebagai panitia di kelas ini.');
        }

        // Batasan jumlah panitia maks 10% sesuai regulasi DIPA BBPMP Sumbar
        $jumlahPeserta = $bimtek->jumlah_peserta ?? 0;
        if ($jumlahPeserta <= 0) {
            return back()->with('error', 'Mohon tentukan perkiraan target jumlah peserta terlebih dahulu.');
        }

        $maxPanitia = max(1, (int) ceil($jumlahPeserta * 0.10));
        if ($bimtek->panitia()->count() >= $maxPanitia) {
            return back()->with('error', "Kuota kepanitiaan penuh! Maksimum panitia untuk kegiatan ini adalah {$maxPanitia} orang.");
        }

        // Jaring pengaman: Cabut dari peserta jika ada, lalu masukkan ke panitia
        $bimtek->peserta()->detach($validated['user_id']);
        $bimtek->panitia()->attach($validated['user_id'], [
            'fungsi_panitia' => $validated['fungsi_panitia'],
        ]);

        return back()->with('success', "{$user->name} sukses didelegasikan sebagai Panitia.");
    }

    /**
     * Update status pelaksanaan (State Machine Transitions).
     */
    public function updateStatus(Request $request, Bimtek $bimtek): RedirectResponse
    {
        // 1. Otorisasi Keamanan (Tetap dipertahankan dari kode Anda sebelumnya)
        $this->authorizePicPanitia($bimtek);

        $targetStatus = $request->input('status');
        
        $validated = $request->validate([
            'status' => 'required|in:registrasi,persiapan_selesai,berlangsung,selesai,dibatalkan',
        ]);

        $targetStatus = $validated['status'];
        
        $oldStatus = $bimtek->status;

        if ($targetStatus === $oldStatus) {
            return back()->with('success', 'Status tidak berubah.');
        }

        // 2. Proteksi Ekstra Pembatalan: Hanya PIC Utama (Tetap dipertahankan)
        if ($targetStatus === 'dibatalkan' && $bimtek->pic_user_id !== Auth::id()) {
            return back()->with('error', 'Hanya PIC utama yang memiliki wewenang membatalkan kegiatan.');
        }

        $check = ['allowed' => true, 'errors' => []];

        // 3. Arahkan ke gerbang validasi Model (State Machine) yang baru kita buat
        switch ($targetStatus) {
            case 'registrasi':
                $check = $bimtek->canOpenRegistration();
                break;
            case 'persiapan_selesai': 
                $check = $bimtek->canCompletePreparation();
                break;
            case 'berlangsung':
                $check = $bimtek->canStartEvent();
                break;
            case 'selesai':
                $check = $bimtek->canFinishEvent();
                break;
            case 'dibatalkan':
                $check = $bimtek->canCancel();
                break;
        }

        // 4. Jika Model menolak perubahan status karena syarat tidak lengkap
        if (!$check['allowed']) {
            // Lewatkan array errors langsung agar bisa diloop menggunakan tag <li> di Blade
            return back()->with('error_validasi', $check['errors']);
        }

        // 5. Lolos validasi, eksekusi perubahan status
        $bimtek->update(['status' => $targetStatus]);

        // 6. Pencatatan Log Sistem (Tetap dipertahankan)
        if (class_exists(LogSistem::class)) {
            LogSistem::info("Status Bimtek ID {$bimtek->id} diubah dari {$oldStatus} ke {$targetStatus} menggunakan State Machine", Auth::id());
        }

        return back()->with('success', "Status sukses diperbarui ke tahap " . strtoupper(str_replace('_', ' ', $targetStatus)) . ".");
    }

    /**
     * Upload Surat Undangan (Single Workflow - Mengisi kolom tunggal `file_surat_undangan_path`)
     */
    public function uploadDraft(Request $request, Bimtek $bimtek): RedirectResponse
    {
        // 1. Otorisasi Keamanan
        $this->authorizePicPanitia($bimtek);

        // 2. Proteksi State Machine (Mencegah API Bypass)
        if (!in_array($bimtek->status, ['persiapan', 'registrasi', 'persiapan_selesai'])) {
            return back()->with('error', 'Gagal: Dokumen surat undangan hanya dapat diunggah atau diubah pada tahap Persiapan, Registrasi, atau Persiapan Selesai.');
        }

        // 3. Validasi File (Hanya PDF, maks 5MB)
        $request->validate([
            'surat_draft' => 'required|file|mimes:pdf|max:5120',
        ], [
            'surat_draft.required' => 'Pilih berkas surat undangan terlebih dahulu.',
            'surat_draft.file' => 'Berkas surat undangan tidak valid.',
            'surat_draft.mimes' => 'Surat undangan harus berformat PDF.',
            'surat_draft.max' => 'Ukuran surat undangan tidak boleh lebih dari 5 MB.',
        ]);

        // 4. Hapus dokumen lama jika ada untuk menghemat storage
        if ($bimtek->file_surat_undangan_path) {
            
            Storage::disk(config('filesystems.upload_disk'))->delete($bimtek->file_surat_undangan_path);
        }

        // 5. Eksekusi Upload dan Pembaruan Database
        $path = $request->file('surat_draft')->store('surat-undangan', config('filesystems.upload_disk'));
        
        $bimtek->update([
            'file_surat_undangan_path' => $path,
            'file_surat_undangan_uploaded_by' => Auth::id(),
            'file_surat_undangan_uploaded_at' => now(),
        ]);

        return back()->with('success', 'Surat undangan resmi berhasil diterbitkan ke sistem.');
    }


    /**
     * Preview & Download Dokumen Surat Undangan Tunggal
     */
    public function previewDraft(Bimtek $bimtek)
    {
        $this->authorizeAccess($bimtek);

        if (! $bimtek->file_surat_undangan_path || ! Storage::disk(config('filesystems.upload_disk'))->exists($bimtek->file_surat_undangan_path)) {
            return back()->with('error', 'Berkas fisik surat undangan belum diunggah.');
        }

        // PERBAIKAN: Fallback ke judul_rencana jika judul_final belum diisi oleh panitia
        $namaJudul = $bimtek->judul_final ?? $bimtek->judul_rencana ?? 'Kegiatan Bimtek';

        return response()->file(Storage::disk(config('filesystems.upload_disk'))->path($bimtek->file_surat_undangan_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Surat Undangan - ' . $namaJudul . '.pdf"',
        ]);
    }

    public function downloadDraft(Bimtek $bimtek)
    {
        $this->authorizeAccess($bimtek);

        if (! $bimtek->file_surat_undangan_path || ! Storage::disk(config('filesystems.upload_disk'))->exists($bimtek->file_surat_undangan_path)) {
            return back()->with('error', 'Berkas fisik surat undangan tidak ditemukan.');
        }

        // PERBAIKAN: Fallback ke judul_rencana jika judul_final belum diisi oleh panitia
        $namaJudul = $bimtek->judul_final ?? $bimtek->judul_rencana ?? 'Kegiatan Bimtek';

        return Storage::disk(config('filesystems.upload_disk'))->download($bimtek->file_surat_undangan_path, "Surat Undangan - {$namaJudul}.pdf");
    }


    /**
     * Add Peserta (Menyuntikkan baris data langsung ke tabel bridge `bimtek_pesertas`)
     */
    public function addPeserta(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'peran_kontekstual' => 'required|in:pic,panitia,peserta',
        ]);

        // Jika form frontend meminta pendaftaran panitia, bypass jalurnya ke fungsi assignPanitia
        if ($validated['peran_kontekstual'] === 'panitia') {
            $request->merge(['fungsi_panitia' => 'Anggota Tim Pelaksana']);
            return $this->assignPanitia($request, $bimtek);
        }

        // 1. PROTEKSI STATE MACHINE (Cegah Penambahan Peserta di Luar Jalur BPMN)
        if (!in_array($bimtek->status, ['persiapan', 'registrasi'])) {
            return back()->with('error', 'Gagal: Penambahan peserta manual oleh panitia hanya diizinkan pada fase Persiapan dan Registrasi.');
        }

        $user = User::findOrFail($validated['user_id']);
        if ($bimtek->isInternal() && ! $user->isPegawaiInternal()) {
            return back()->with('error', 'Kegiatan internal hanya dapat diikuti oleh akun Pegawai Internal.');
        }
        if ($bimtek->isEksternal() && ! $user->isPesertaEksternal()) {
            return back()->with('error', 'Kegiatan eksternal hanya dapat diikuti oleh akun Peserta Eksternal.');
        }

        // 2. Cegah Duplikasi
        if ($bimtek->peserta()->where('user_id', $validated['user_id'])->exists()) {
            return back()->with('error', 'User sudah terdaftar sebagai peserta di kelas ini.');
        }

                // 3. Set Status Verifikasi & Eksekusi Relasi
        // invited = belum mengunggah dokumen; verified = tidak butuh verifikasi dokumen
        $pivotData = [
            'status_verifikasi' => $bimtek->butuh_verifikasi_dokumen ? 'invited' : 'verified',
            'notified_at'       => now(),
        ];

        $bimtek->peserta()->attach($validated['user_id'], $pivotData);
        $user = User::findOrFail($validated['user_id']);

        // 4. Email notifikasi otomatis
        try {
            if ($bimtek->butuh_verifikasi_dokumen) {
                Mail::to($user->email)->send(new \App\Mail\PesertaBimtekInvitedMail(
                    $bimtek,
                    $user,
                    route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id)
                ));
            } else {
                Mail::to($user->email)->send(new \App\Mail\PesertaAddedToBimtekMail(
                    $bimtek,
                    $user,
                    route('login')
                ));
            }
        } catch (\Exception $e) {
            // Jangan gagalkan proses jika mail server belum siap, tapi catat penyebabnya
            \Illuminate\Support\Facades\Log::error('Gagal mengirim email peserta (addPeserta): '.$e->getMessage());
        }

        return back()->with('success', "{$user->name} berhasil didaftarkan sebagai peserta kegiatan.");
    }

    public function removePeserta(Bimtek $bimtek, User $user): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->isLocked()) {
            return back()->with('error', 'Bimtek telah dikunci dan anggota tidak dapat dikeluarkan.');
        }

        $bimtek->peserta()->detach($user->id);
        $bimtek->panitia()->detach($user->id);

        return back()->with('success', "Aktor berhasil dikeluarkan dari kegiatan.");
    }
    
    public function toggleTugas(Request $request, Bimtek $bimtek)
    {
        $this->authorizePicPanitia($bimtek);

        // Kunci Validasi: Hanya bisa diubah saat fase persiapan
        if ($bimtek->status !== 'persiapan') {
            return back()->with(
                'error',
                'Konfigurasi fitur hanya dapat diubah selama fase Persiapan.'
            );
        }

        // Ambil nilai dari input hidden alpine.js (1 atau 0)
        $hasTugas = $request->input('has_tugas') == 1 ? true : false;

        $bimtek->update([
            'has_tugas' => $hasTugas,
            'syarat_tugas_wajib' => $hasTugas ? $bimtek->syarat_tugas_wajib : false,
        ]);

        $pesan = $hasTugas
            ? 'Konfigurasi disimpan: Modul penugasan kegiatan telah diaktifkan.'
            : 'Konfigurasi disimpan: Kegiatan ini tidak memiliki Penugasan.';

        return back()->with('success', $pesan);
    }

    public function updateKriteriaTugas(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->status !== 'persiapan') {
            return back()->with('error', 'Kriteria kelulusan tugas hanya dapat diubah selama fase Persiapan.');
        }

        if (! $bimtek->has_tugas || ! $bimtek->has_sertifikat) {
            return back()->with('error', 'Aktifkan fitur penugasan dan e-sertifikat sebelum mengatur kriteria nilai tugas.');
        }

        $validated = $request->validate([
            'syarat_tugas_wajib' => 'sometimes|boolean',
            'syarat_tugas_persen' => 'required|integer|min:0|max:100',
        ], [
            'syarat_tugas_persen.required' => 'Nilai minimum tugas wajib diisi.',
            'syarat_tugas_persen.integer' => 'Nilai minimum tugas harus berupa angka bulat.',
            'syarat_tugas_persen.min' => 'Nilai minimum tugas tidak boleh kurang dari 0.',
            'syarat_tugas_persen.max' => 'Nilai minimum tugas tidak boleh lebih dari 100.',
        ]);

        $bimtek->update([
            'syarat_tugas_wajib' => $request->boolean('syarat_tugas_wajib'),
            'syarat_tugas_persen' => $validated['syarat_tugas_persen'],
        ]);

        return back()->with(
            'success',
            $request->boolean('syarat_tugas_wajib')
                ? 'Kriteria tugas aktif: seluruh tugas harus terkumpul dan dinilai dengan rata-rata minimal '.$validated['syarat_tugas_persen'].'.'
                : 'Nilai tugas disimpan sebagai informasi dan tidak menjadi syarat kelulusan.'
        );
    }

    public function toggleMateri(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if (! in_array($bimtek->status, ['persiapan', 'registrasi'])) {
            return back()->with('error', 'Konfigurasi materi hanya dapat diubah selama fase Persiapan atau Registrasi.');
        }

        $hasMateri = $request->boolean('has_materi');
        $bimtek->update(['has_materi' => $hasMateri]);

        return back()->with(
            'success',
            $hasMateri
                ? 'Konfigurasi disimpan: Materi kegiatan wajib diunggah sebelum persiapan diselesaikan.'
                : 'Konfigurasi disimpan: Kegiatan ini tidak mewajibkan unggahan materi.'
        );
    }

    public function toggleSertifikat(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if ($bimtek->status !== 'persiapan') {
            return back()->with(
                'error',
                'Konfigurasi sertifikat hanya dapat diubah selama fase Persiapan.'
            );
        }

        $hasSertifikat = $request->boolean('has_sertifikat');

        $bimtek->update([
            'has_sertifikat' => $hasSertifikat,
            'syarat_tugas_wajib' => $hasSertifikat ? $bimtek->syarat_tugas_wajib : false,
        ]);

        return back()->with(
            'success',
            $hasSertifikat
                ? 'Fitur e-sertifikat berhasil diaktifkan.'
                : 'Fitur e-sertifikat berhasil dinonaktifkan.'
        );
    }

    public function updateVirtualMeeting(Request $request, Bimtek $bimtek): RedirectResponse
    {
        // Hanya PIC atau panitia yang boleh menambahkan link
        $this->authorizePicPanitia($bimtek);

        // Link hanya boleh ditambahkan pada fase Persiapan
        if ($bimtek->status !== 'persiapan') {
            return back()->with(
                'error',
                'Link virtual meeting hanya dapat ditambahkan selama fase Persiapan.'
            );
        }

        // Hanya relevan untuk kegiatan Online atau Hybrid
        if (! in_array($bimtek->mode_pelaksanaan, ['online', 'hybrid'])) {
            return back()->with(
                'error',
                'Link virtual meeting hanya berlaku untuk kegiatan Online atau Hybrid.'
            );
        }

        // Validasi URL
        $validated = $request->validate([
            'virtual_meeting_url' => 'required|url|max:500',
        ], [
            'virtual_meeting_url.required' => 'Link virtual meeting wajib diisi.',
            'virtual_meeting_url.url' => 'Format link virtual meeting tidak valid.',
            'virtual_meeting_url.max' => 'Link virtual meeting terlalu panjang.',
        ]);

        

        $bimtek->update([
            'virtual_meeting_url' => $validated['virtual_meeting_url'],
        ]);

        return back()->with(
            'success',
            'Link virtual meeting berhasil ditambahkan.'
        );
    }

    public function updateRundown(Request $request, Bimtek $bimtek): RedirectResponse
    {
        $this->authorizePicPanitia($bimtek);

        if (! $bimtek->isEditable()) {
            return back()->with(
                'error',
                'Rundown hanya dapat diubah selama tahap Persiapan, Registrasi, atau Persiapan Selesai.'
            );
        }

        $validated = $request->validate([
            'deskripsi_jadwal' => 'nullable|string|max:10000',
        ], [
            'deskripsi_jadwal.max' => 'Deskripsi rundown terlalu panjang.',
        ]);

        $bimtek->update([
            'deskripsi_jadwal' => $validated['deskripsi_jadwal'] ?? null,
        ]);

        return back()->with('success', 'Rundown pelaksanaan berhasil diperbarui.');
    }

    /**
     * Access Gate Protections (Refaktorisasi Basis Relasi Terpisah)
     */
    protected function authorizeAccess(Bimtek $bimtek): void
    {
        $user = Auth::user();
        if ($user->isAdminIt() || $user->isKepala() || $user->isPpk()) {
            return;
        }

        $isPic = $bimtek->pic_user_id === $user->id;
        $isPanitia = $bimtek->panitia()->where('user_id', $user->id)->exists();
        $isPeserta = $bimtek->peserta()->where('user_id', $user->id)->exists();

        if (! $isPic && ! $isPanitia && ! $isPeserta) {
            abort(403, 'Anda tidak diizinkan masuk ke halaman kelas bimtek ini.');
        }
    }

    protected function authorizePicPanitia(Bimtek $bimtek): void
    {
        $user = Auth::user();
        if ($user->isAdminIt()) {
            abort(403, 'Akses ditolak! Akun Admin IT hanya memiliki hak read-only pada modul kelas.');
        }

        $isPic = $bimtek->pic_user_id === $user->id;
        $isPanitia = $bimtek->panitia()->where('user_id', $user->id)->exists();

        if (! $isPic && ! $isPanitia) {
            abort(403, 'Wewenang khusus ini terbatas hanya untuk PIC Kegiatan atau Panitia Struktural.');
        }
    }

    protected function authorizePicOnly(Bimtek $bimtek): void
    {
        if ($bimtek->pic_user_id !== Auth::id()) {
            abort(403, 'Aksi penunjukan hak akses tingkat tinggi ini hanya dapat dieksekusi oleh PIC Utama.');
        }
    }

    protected function ensurePersiapanForDataChanges(Bimtek $bimtek): ?RedirectResponse
    {
        if (!$bimtek->isEditable()) {
            return back()->with('error', 'Perubahan modifikasi logistik dan data internal hanya diizinkan saat status Persiapan.');
        }
        return null;
    }

    protected function normalizeComparisonValue(mixed $value): string
    {
        if (is_bool($value)) return $value ? '1' : '0';
        return ($value === null || $value === '') ? '' : (string) $value;
    }
}