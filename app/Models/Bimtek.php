<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Bimtek extends Model
{
    use HasFactory, HasUuids;

    public const PENGAJUAN_EDITABLE_STATUSES = [
        'draft_pic',
        'perlu_revisi',
    ];

    public const PENGAJUAN_DELETABLE_STATUSES = [
        'draft_pic',
        'diajukan',
        'perlu_revisi',
    ];

    public const RT_VIEWABLE_STATUSES = [
        'disetujui_final',
        'persiapan',
        'registrasi',
        'persiapan_selesai',
        'berlangsung',
        'selesai',
    ];

    public const RT_UPDATABLE_STATUSES = [
        'disetujui_final',
        'persiapan',
        'registrasi',
        'persiapan_selesai',
        'berlangsung',
    ];

    public const BATCH2_MANAGEABLE_STATUSES = [
        'persiapan',
        'registrasi',
        'persiapan_selesai',
        'berlangsung',
    ];

    public const BATCH2_RUNNING_ONLY_STATUSES = [
        'berlangsung',
    ];

    protected $table = 'bimteks';

    protected $fillable = [
        'pic_user_id',
        'judul_rencana',
        'tempat_kegiatan_rencana',
        'sumber_pembiayaan',
        'tanggal_mulai_rencana',
        'tanggal_selesai_rencana',
        'deskripsi_rencana',
        'jumlah_peserta',
        'jenis_kegiatan',
        'judul_final',
        'lokasi_aktual',
        'tanggal_mulai_aktual',
        'tanggal_selesai_aktual',
        'mode_pelaksanaan',
        'virtual_meeting_url',
        'invite_code',
        'batas_waktu_pendaftaran',
        'anggaran_disetujui',
        'deskripsi_jadwal',
        'daftar_pemateri',
        'file_surat_undangan_path',
        'file_surat_undangan_uploaded_by',
        'file_surat_undangan_uploaded_at',
        'butuh_verifikasi_dokumen',
        'has_materi',
        'has_tugas',
        'has_sertifikat',
        'syarat_kehadiran_persen',
        'syarat_tugas_persen',
        'syarat_tugas_wajib',
        'status',
        'catatan_kepala',
        'kepala_approved_at',
        'catatan_ppk',
        'ppk_approved_at',
        'status_rt',
        'catatan_rt',
    ];

    protected $casts = [
        'tanggal_mulai_rencana' => 'date',
        'tanggal_selesai_rencana' => 'date',
        'tanggal_mulai_aktual' => 'date',
        'tanggal_selesai_aktual' => 'date',
        'anggaran_disetujui' => 'decimal:2',
        'daftar_pemateri' => 'array',
        'butuh_verifikasi_dokumen' => 'boolean',
        'has_materi' => 'boolean',
        'has_tugas' => 'boolean',
        'has_sertifikat' => 'boolean',
        'syarat_tugas_wajib' => 'boolean',
        'file_surat_undangan_uploaded_at' => 'datetime',
        'batas_waktu_pendaftaran' => 'datetime',
        'kepala_approved_at' => 'datetime',
        'ppk_approved_at' => 'datetime',
    ];

    public function isPengajuanEditable(): bool
    {
        return in_array($this->status, self::PENGAJUAN_EDITABLE_STATUSES, true);
    }

    public function isPengajuanDeletable(): bool
    {
        return in_array($this->status, self::PENGAJUAN_DELETABLE_STATUSES, true);
    }

    public function isViewableByRt(): bool
    {
        return in_array($this->status, self::RT_VIEWABLE_STATUSES, true);
    }

    public function isUpdatableByRt(): bool
    {
        return in_array($this->status, self::RT_UPDATABLE_STATUSES, true);
    }

    public function isBatch2Manageable(): bool
    {
        return in_array($this->status, self::BATCH2_MANAGEABLE_STATUSES, true);
    }

    public function isBatch2RunningOnly(): bool
    {
        return in_array($this->status, self::BATCH2_RUNNING_ONLY_STATUSES, true);
    }

    public function getInviteLinkAttribute(): ?string
    {
        if (! $this->invite_code) {
            return null;
        }

        // ✅ PERBAIKAN: Mengarah ke Pintu Masuk / ActivationController yang benar
        return route('register.invite', ['code' => $this->invite_code]);
    }

    /**
     * Determine whether public registration is currently open.
     */
    public function isRegistrationOpen(): bool
    {
        if ($this->status !== 'registrasi' || ! $this->isEksternal()) {
            return false;
        }

        if (empty($this->batas_waktu_pendaftaran)) {
            return true;
        }

        $batas = $this->batas_waktu_pendaftaran instanceof Carbon
            ? $this->batas_waktu_pendaftaran->copy()
            : Carbon::parse($this->batas_waktu_pendaftaran);

        if ($batas->format('H:i:s') === '00:00:00') {
            $batas->endOfDay();
        }

        return ! now()->greaterThan($batas);
    }

    /**
     * Relasi ke Aktor Pembuat Kegiatan (PIC)
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * Relasi ke Petugas Upload Surat Undangan
     */
    public function undanganUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'file_surat_undangan_uploaded_by');
    }

    /**
     * Relasi Jembatan Panitia (Sesuai tabel terpisah baru)
     */
    public function panitia(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bimtek_panitias', 'bimtek_id', 'user_id')
            ->withPivot('fungsi_panitia')
            ->withTimestamps();
    }

    /**
     * Relasi ke tabel syarat_dokumens (One-to-Many)
     */
    public function syaratDokumens(): HasMany
    {
        // Sesuaikan 'SyaratDokumen' dengan nama Class Model milik tabel syarat_dokumens Anda
        return $this->hasMany(SyaratDokumen::class, 'bimtek_id');
    }

    /**
     * Relasi Jembatan Peserta (Sesuai tabel terpisah baru)
     */
    public function peserta(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bimtek_pesertas', 'bimtek_id', 'user_id')
            ->withPivot('status_verifikasi')
            ->withTimestamps();
    }

    /**
     * Mengambil daftar narasumber / pemateri yang bertugas di kelas Bimtek ini
     */
    public function pemateris(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BimtekPemateri::class, 'bimtek_id');
    }

    public function kebutuhanAnggarans(): HasMany
    {
        return $this->hasMany(KebutuhanAnggaran::class, 'bimtek_id');
    }

    public function fasilitasLogistiks(): HasMany
    {
        return $this->hasMany(FasilitasLogistik::class, 'bimtek_id');
    }

    public function materis(): HasMany
    {
        return $this->hasMany(Materi::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class);
    }

    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'bimtek_id');
    }

    public function sesiAbsensis(): HasMany
    {
        return $this->hasMany(SesiAbsensi::class);
    }

    public function sertifikats(): HasMany
    {
        return $this->hasMany(Sertifikat::class);
    }

    /**
     * Polimorfisme Logistik / Kondisi Pengajuan Dinamis
     */
    public function isInternal(): bool
    {
        return $this->jenis_kegiatan === 'internal';
    }

    public function isEksternal(): bool
    {
        return $this->jenis_kegiatan === 'eksternal';
    }

    public function getTanggalMulaiFinalAttribute()
    {
        return $this->tanggal_mulai_aktual ?? $this->tanggal_mulai_rencana;
    }

    public function getTanggalSelesaiFinalAttribute()
    {
        return $this->tanggal_selesai_aktual ?? $this->tanggal_selesai_rencana;
    }

    public function getLokasiFinalAttribute(): ?string
    {
        return $this->lokasi_aktual ?? $this->tempat_kegiatan_rencana;
    }

    public function getModePelaksanaanLabelAttribute(): string
    {
        return match ($this->mode_pelaksanaan ?? 'offline') {
            'online' => 'Online',
            'hybrid' => 'Hybrid',
            default => 'Offline',
        };
    }

    /**
     * Cek apakah Bimtek masih dalam fase bisa diedit (Materi, Tugas, Info Utama)
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['persiapan', 'registrasi', 'persiapan_selesai']);
    }

    /**
     * Cek apakah Bimtek sedang berjalan
     */
    public function isRunning(): bool
    {
        return $this->status === 'berlangsung';
    }

    /**
     * Cek apakah Bimtek sudah dikunci permanen (Selesai/Batal)
     */
    public function isLocked(): bool
    {
        return in_array($this->status, ['ditolak', 'selesai', 'dibatalkan']);
    }

    public function canOpenRegistration(): array
    {
        $errors = [];
        $requirements = [];

        // 1. Status saat ini benar-benar `persiapan`
        if ($this->status !== 'persiapan') {
            $errors[] = 'Bimtek harus berada dalam fase Persiapan untuk dapat membuka registrasi.';
        }

        // 2. PIC sudah ditetapkan dan masih aktif
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'PIC kegiatan telah ditetapkan dan masih aktif',
            ! empty($this->pic_user_id) && $this->pic && $this->pic->is_active,
            'PIC kegiatan belum ditetapkan, atau akun PIC yang bersangkutan saat ini tidak aktif.'
        );

        // 3. PIC sudah menambahkan minimal satu panitia
        $hasPanitia = $this->panitia()->exists();
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Minimal satu panitia telah ditetapkan',
            $hasPanitia,
            'Minimal satu orang panitia harus ditambahkan ke dalam kegiatan ini.'
        );

        // 4. Validasi Mode Pelaksanaan
        $validModes = ['offline', 'online', 'hybrid'];
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Mode pelaksanaan telah ditentukan',
            ! empty($this->mode_pelaksanaan) && in_array($this->mode_pelaksanaan, $validModes),
            'Mode pelaksanaan tidak valid atau belum diisi. Nilai yang diizinkan: '.implode(', ', $validModes).'.'
        );

        // 5. Validasi Jenis Kegiatan
        $validJenis = ['internal', 'eksternal'];
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Jenis kegiatan telah dipilih',
            ! empty($this->jenis_kegiatan) && in_array($this->jenis_kegiatan, $validJenis),
            'Jenis kegiatan tidak valid atau belum dipilih. Nilai yang diizinkan: '.implode(', ', $validJenis).'.'
        );

        // 6, 7, 8, 9. Validasi Kelengkapan Data Teks Dasar lainnya
        $this->addTransitionRequirement($requirements, $errors, 'Judul rencana kegiatan telah diisi', ! empty($this->judul_rencana), 'Judul rencana kegiatan belum diisi.');
        $this->addTransitionRequirement($requirements, $errors, 'Deskripsi kegiatan telah diisi', ! empty($this->deskripsi_rencana), 'Deskripsi kegiatan belum diisi.');
        $this->addTransitionRequirement($requirements, $errors, 'Tempat/lokasi rencana telah ditetapkan', ! empty($this->tempat_kegiatan_rencana), 'Tempat/lokasi rencana belum ditetapkan.');
        $this->addTransitionRequirement($requirements, $errors, 'Sumber pembiayaan telah ditentukan', ! empty($this->sumber_pembiayaan), 'Sumber pembiayaan belum ditentukan.');

        // 10. Kuota peserta terisi dan lebih dari nol
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Kuota peserta telah ditentukan',
            ! empty($this->jumlah_peserta) && $this->jumlah_peserta > 0,
            'Kuota peserta wajib diisi dengan angka lebih dari nol.'
        );

        // 11. Tanggal mulai dan selesai terisi serta logis
        $jadwalLengkap = ! empty($this->tanggal_mulai_rencana) && ! empty($this->tanggal_selesai_rencana);
        $jadwalLogis = $jadwalLengkap && ! $this->tanggal_selesai_rencana->isBefore($this->tanggal_mulai_rencana);
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Tanggal mulai dan selesai rencana telah lengkap dan sesuai',
            $jadwalLogis,
            $jadwalLengkap
                ? 'Logika jadwal keliru: Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'
                : 'Tanggal mulai dan selesai rencana pelaksanaan belum lengkap.'
        );

        // 12. Jika verifikasi aktif, syarat dokumen wajib ada
        if ($this->butuh_verifikasi_dokumen) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Jenis dokumen persyaratan peserta telah ditambahkan',
                $this->syaratDokumens()->exists(),
                'Fitur verifikasi dokumen diaktifkan, namun belum ada jenis dokumen persyaratan yang ditambahkan.'
            );
        }

        // 13. URL virtual meeting
        if (in_array($this->mode_pelaksanaan, ['online', 'hybrid'])) {
            $urlTersedia = ! empty($this->virtual_meeting_url);
            $urlValid = $urlTersedia && filter_var($this->virtual_meeting_url, FILTER_VALIDATE_URL);
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Tautan virtual meeting telah diisi dengan URL valid',
                $urlValid,
                $urlTersedia
                    ? 'Tautan virtual meeting tidak memiliki format URL yang valid.'
                    : 'Pelaksanaan berstatus Online/Hybrid mewajibkan ketersediaan tautan (URL) virtual meeting.'
            );
        }

        // 14. Surat Undangan sudah diunggah
        $suratTersedia = ! empty($this->file_surat_undangan_path);
        $suratAdaDiStorage = $suratTersedia && Storage::disk(config('filesystems.upload_disk'))->exists($this->file_surat_undangan_path);
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Surat undangan resmi telah diunggah',
            $suratAdaDiStorage,
            $suratTersedia
                ? 'File fisik surat undangan tidak ditemukan di server (kemungkinan terhapus/korup). Harap unggah ulang dokumen.'
                : 'Dokumen surat undangan resmi belum diunggah.'
        );

        return [
            'allowed' => empty($errors),
            'errors' => $errors,
            'requirements' => $requirements,
        ];
    }

    /**
     * Guard State Machine: Validasi transisi dari 'registrasi' -> 'persiapan_selesai'
     */
    public function canCompletePreparation(): array
    {
        $errors = [];
        $requirements = [];

        // 1. Status saat ini wajib `registrasi`
        if ($this->status !== 'registrasi') {
            $errors[] = 'Bimtek harus berada dalam fase Registrasi untuk dapat diselesaikan persiapannya.';
        }

        // 2. Minimal satu panitia masih terdaftar
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Minimal satu panitia tetap terdaftar',
            $this->panitia()->exists(),
            'Minimal satu orang panitia harus tetap terdaftar dalam kegiatan ini.'
        );

        // 3 & 4. Validasi Data Peserta & Verifikasi Dokumen
        // Vocabulary status: invited | pending | verified | rejected
        $jumlahPeserta = $this->peserta()->count();
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Peserta telah terdaftar',
            $jumlahPeserta > 0,
            'Belum ada peserta yang mendaftar. Kelas tidak dapat dilanjutkan ke tahap persiapan selesai tanpa peserta.'
        );

        if ($this->butuh_verifikasi_dokumen) {
            // Belum mengunggah dokumen
            $belumUnggah = $this->peserta()->wherePivot('status_verifikasi', 'invited')->count();
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Seluruh peserta telah mengunggah dokumen persyaratan',
                $belumUnggah === 0,
                "Terdapat {$belumUnggah} peserta yang belum mengunggah dokumen persyaratan. Hapus peserta tersebut atau tunggu hingga mereka mengunggah dokumen."
            );

            // Sudah mengunggah, menunggu pemeriksaan panitia
            $menungguPeriksa = $this->peserta()->wherePivot('status_verifikasi', 'pending')->count();
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Seluruh dokumen peserta telah diperiksa panitia',
                $menungguPeriksa === 0,
                "Masih terdapat {$menungguPeriksa} peserta dengan dokumen yang belum diperiksa panitia. Loloskan atau tolak terlebih dahulu."
            );

            // Minimal satu peserta lolos
            $pesertaLolos = $this->peserta()->wherePivot('status_verifikasi', 'verified')->count();
            if ($jumlahPeserta > 0) {
                $this->addTransitionRequirement(
                    $requirements,
                    $errors,
                    'Minimal satu peserta lolos verifikasi dokumen',
                    $pesertaLolos > 0,
                    'Tidak ada satupun peserta yang lolos verifikasi dokumen.'
                );
            }
        }

        // 5. Jika fitur tugas aktif, tugas wajib sudah disiapkan
        if ($this->has_tugas) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Draf lembar tugas telah dibuat',
                $this->tugas()->exists(),
                'Fitur tugas kelas diaktifkan, namun draf lembar tugas belum dibuat ke dalam sistem.'
            );
        }

        // 6. Pemateri dan Materi sudah tersedia
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Narasumber/pemateri telah ditambahkan',
            $this->pemateris()->exists(),
            'Daftar narasumber/pemateri belum ditambahkan.'
        );
        if ($this->has_materi) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Modul materi kegiatan telah diunggah',
                $this->materis()->exists(),
                'Modul materi kegiatan belum diunggah.'
            );
        }

        // 7 & 10. Jadwal dan Data Aktual Lengkap
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Jadwal aktual pelaksanaan telah ditetapkan',
            ! empty($this->tanggal_mulai_aktual) && ! empty($this->tanggal_selesai_aktual),
            'Jadwal aktual pelaksanaan (tanggal mulai & selesai) wajib ditetapkan secara final sebelum pendaftaran ditutup.'
        );
        if (in_array($this->mode_pelaksanaan, ['offline', 'hybrid'])) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Lokasi aktual kegiatan tatap muka telah ditetapkan',
                ! empty($this->lokasi_aktual),
                'Lokasi aktual pelaksanaan belum ditetapkan untuk kegiatan tatap muka.'
            );
        }

        // 8 & 9. Fasilitas/Logistik dan Persetujuan RT
        if ($this->fasilitasLogistiks()->exists()) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Permohonan fasilitas/logistik telah dipenuhi Koordinator RT',
                $this->status_rt === 'telah_dipenuhi',
                'Terdapat permohonan fasilitas/logistik yang diajukan, namun belum disetujui atau dipenuhi oleh Koordinator RT.'
            );
        }

        return [
            'allowed' => empty($errors),
            'errors' => $errors,
            'requirements' => $requirements,
        ];
    }

    /**
     * Guard State Machine: Validasi transisi dari 'persiapan_selesai' -> 'berlangsung'
     */
    public function canStartEvent(): array
    {
        $errors = [];
        $requirements = [];

        // 1 & 9. Status saat ini wajib `persiapan_selesai`
        if ($this->status !== 'persiapan_selesai') {
            $errors[] = 'Persiapan Bimtek belum dinyatakan selesai.';
        }

        // 2, 3, & 4. Validasi Tanggal Aktual
        $tanggalLengkap = ! empty($this->tanggal_mulai_aktual) && ! empty($this->tanggal_selesai_aktual);
        $urutanTanggalValid = $tanggalLengkap
            && ! \Carbon\Carbon::parse($this->tanggal_mulai_aktual)->isAfter(\Carbon\Carbon::parse($this->tanggal_selesai_aktual));
        $tanggalMulaiTiba = $urutanTanggalValid
            && ! \Carbon\Carbon::parse($this->tanggal_mulai_aktual)->isFuture();
        $pesanTanggal = ! $tanggalLengkap
            ? 'Tanggal mulai dan selesai aktual belum ditetapkan.'
            : (! $urutanTanggalValid
                ? 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.'
                : 'Tanggal mulai aktual belum tiba.');
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Jadwal aktual valid dan tanggal mulai telah tiba',
            $tanggalMulaiTiba,
            $pesanTanggal
        );

        // 5. Modul Presensi (Disesuaikan dengan enum 'terbuka' pada tabel sesi_absensis)
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Minimal satu sesi absensi telah dibuka',
            $this->sesiAbsensis()->where('status', 'terbuka')->exists(),
            'Minimal harus ada satu sesi absensi dengan status terbuka sebelum kegiatan dimulai.'
        );

        // 6. Pemateri sudah tersedia
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Daftar narasumber/pemateri final tersedia',
            $this->pemateris()->exists(),
            'Daftar narasumber/pemateri final belum tersedia.'
        );

        // 7. Panitia tetap tersedia
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Panitia pelaksana masih terdaftar',
            $this->panitia()->exists(),
            'Tidak ada panitia yang terdaftar untuk mengawal kegiatan ini.'
        );

        // 8. Link meeting tersedia untuk online/hybrid
        if (in_array($this->mode_pelaksanaan, ['online', 'hybrid'])) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Tautan virtual meeting tersedia',
                ! empty($this->virtual_meeting_url),
                'Tautan (URL) virtual meeting wajib diisi untuk pelaksanaan berstatus Online atau Hybrid.'
            );
        }

        return [
            'allowed' => empty($errors),
            'errors' => $errors,
            'requirements' => $requirements,
        ];
    }

    /**
     * Guard State Machine: Validasi transisi dari 'berlangsung' -> 'selesai'
     */
    public function canFinishEvent(): array
    {
        $errors = [];
        $requirements = [];

        // 1. Status saat ini wajib `berlangsung`
        if ($this->status !== 'berlangsung') {
            $errors[] = 'Bimtek harus berstatus Berlangsung untuk dapat diakhiri.';
        }

        // 2 & 3. Tanggal selesai aktual sudah terisi dan sudah berlalu
        $tanggalSelesaiAda = ! empty($this->tanggal_selesai_aktual);
        $tanggalSelesaiTercapai = $tanggalSelesaiAda
            && ! \Carbon\Carbon::parse($this->tanggal_selesai_aktual)->isFuture();
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Tanggal selesai aktual telah tercapai',
            $tanggalSelesaiTercapai,
            $tanggalSelesaiAda
                ? 'Kegiatan belum bisa diakhiri karena tanggal selesai aktual belum terlewati.'
                : 'Tanggal selesai aktual belum ditetapkan.'
        );

        // 4. Seluruh sesi absensi sudah ditutup
        $sesiMasihTerbuka = $this->sesiAbsensis()->where('status', 'terbuka')->exists();
        $this->addTransitionRequirement(
            $requirements,
            $errors,
            'Seluruh sesi absensi telah ditutup',
            ! $sesiMasihTerbuka,
            'Masih ada sesi absensi yang berstatus terbuka. Harap tutup semua sesi absensi terlebih dahulu.'
        );

        // 6. Tugas peserta sudah dinilai
        // Menggunakan relasi langsung ke tabel pengumpulan_tugas berdasarkan bimtek_id
        if ($this->has_tugas) {
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Seluruh pengumpulan tugas peserta telah dinilai',
                ! $this->pengumpulanTugas()->whereNull('nilai')->exists(),
                'Fitur tugas aktif, namun masih terdapat hasil pengumpulan tugas peserta yang belum dinilai.'
            );
        }

        // 7. Persyaratan sertifikat sudah diproses (Validasi Menyeluruh)
        if ($this->has_sertifikat) {
            $pesertaLayak = collect($this->getSertifikatEligibilityData())
                ->filter(fn ($data) => $data['eligible']
                    && ($data['peserta']->pivot->status_verifikasi ?? null) === 'verified');
            $pesertaBelumDiproses = $pesertaLayak->filter(
                fn ($data) => ! $data['has_sertifikat']
            );

            if ($pesertaBelumDiproses->count() === $pesertaLayak->count()
                && $pesertaBelumDiproses->isNotEmpty()) {
                $errorSertifikat = 'Fitur sertifikat diaktifkan, namun belum ada sertifikat yang diterbitkan. Harap proses generate kelulusan/sertifikat terlebih dahulu.';
            } elseif ($pesertaBelumDiproses->isNotEmpty()) {
                $selisih = $pesertaBelumDiproses->count();
                $errorSertifikat = "Masih terdapat {$selisih} peserta terverifikasi yang belum diproses sertifikatnya.";
            } else {
                $errorSertifikat = null;
            }
            $this->addTransitionRequirement(
                $requirements,
                $errors,
                'Sertifikat seluruh peserta yang layak telah diproses',
                $errorSertifikat === null,
                $errorSertifikat ?? 'Seluruh sertifikat peserta telah diproses.'
            );
        }

        return [
            'allowed' => empty($errors),
            'errors' => $errors,
            'requirements' => $requirements,
        ];
    }

    public function nextTransitionReadiness(): ?array
    {
        $readiness = match ($this->status) {
            'persiapan' => $this->canOpenRegistration(),
            'registrasi' => $this->canCompletePreparation(),
            'persiapan_selesai' => $this->canStartEvent(),
            'berlangsung' => $this->canFinishEvent(),
            default => null,
        };

        if ($readiness === null) {
            return null;
        }

        $readiness['fulfilled_count'] = collect($readiness['requirements'])
            ->where('fulfilled', true)
            ->count();
        $readiness['total_count'] = count($readiness['requirements']);

        return $readiness;
    }

    /**
     * Calculate certificate eligibility using the attendance and assignment requirements.
     */
    public function getSertifikatEligibilityData(): array
    {
        $this->loadMissing(['peserta', 'sesiAbsensis', 'tugas', 'sertifikats']);

        $data = [];
        $syaratKehadiran = $this->syarat_kehadiran_persen ?? 80;
        $syaratTugas = $this->syarat_tugas_persen ?? 70;
        $syaratTugasWajib = $this->syarat_tugas_wajib ?? false;

        $totalSesi = $this->sesiAbsensis->count();
        $totalTugas = $this->tugas->count();
        $sesiIds = $this->sesiAbsensis->pluck('id');
        $tugasIds = $this->tugas->pluck('id');
        $pesertaIds = $this->peserta->pluck('id');

        $allAttendances = AbsensiPeserta::whereIn('user_id', $pesertaIds)
            ->whereIn('sesi_absensi_id', $sesiIds)
            ->get()
            ->groupBy('user_id')
            ->map(fn ($items) => $items->count());

        $allSubmissions = PengumpulanTugas::whereIn('user_id', $pesertaIds)
            ->whereIn('tugas_id', $tugasIds)
            ->get()
            ->groupBy('user_id');

        foreach ($this->peserta as $peserta) {
            $hadirCount = $allAttendances->get($peserta->id, 0);
            $persentaseKehadiran = $totalSesi > 0
                ? round(($hadirCount / $totalSesi) * 100, 1)
                : 0;
            $lulusKehadiran = $persentaseKehadiran >= $syaratKehadiran;

            $submissionsByPeserta = $allSubmissions->get($peserta->id, collect());
            $tugasTerkumpul = $submissionsByPeserta->count();
            $tugasDinilai = $submissionsByPeserta->whereNotNull('nilai')->count();
            $rataRataNilaiTugas = $tugasDinilai > 0
                ? round((float) $submissionsByPeserta->whereNotNull('nilai')->avg('nilai'), 1)
                : null;

            $lulusKelengkapanTugas = true;
            $lulusNilaiTugas = true;
            $lulusTugas = true;
            $lulusPenilaianTugas = true;

            if ($syaratTugasWajib) {
                $lulusKelengkapanTugas = $totalTugas > 0 && $tugasTerkumpul >= $totalTugas;
                $lulusPenilaianTugas = $totalTugas > 0 && $tugasDinilai >= $totalTugas;
                $lulusNilaiTugas = $rataRataNilaiTugas !== null
                    && $rataRataNilaiTugas >= $syaratTugas;
                $lulusTugas = $lulusKelengkapanTugas && $lulusPenilaianTugas && $lulusNilaiTugas;
            }

            $sertifikat = $this->sertifikats->firstWhere('user_id', $peserta->id);
            $alasanTidakLayak = [];

            if (! $lulusKehadiran) {
                $alasanTidakLayak[] = "Kehadiran {$persentaseKehadiran}% belum mencapai {$syaratKehadiran}%.";
            }
            if ($syaratTugasWajib && $totalTugas === 0) {
                $alasanTidakLayak[] = 'Kriteria tugas aktif, tetapi belum ada tugas pada kelas ini.';
            } elseif ($syaratTugasWajib && ! $lulusKelengkapanTugas) {
                $alasanTidakLayak[] = "Tugas terkumpul {$tugasTerkumpul}/{$totalTugas}, belum seluruhnya lengkap.";
            }
            if ($syaratTugasWajib && $totalTugas > 0 && ! $lulusPenilaianTugas) {
                $alasanTidakLayak[] = "Tugas dinilai {$tugasDinilai}/{$totalTugas}, belum seluruhnya dinilai.";
            }
            if ($syaratTugasWajib && $totalTugas > 0 && $lulusPenilaianTugas && ! $lulusNilaiTugas) {
                $labelNilai = $totalTugas === 1 ? 'Nilai tugas' : 'Rata-rata nilai tugas';
                $alasanTidakLayak[] = "{$labelNilai} {$rataRataNilaiTugas} belum mencapai {$syaratTugas}.";
            }

            $data[$peserta->id] = [
                'peserta' => $peserta,
                'hadir_count' => $hadirCount,
                'total_sesi' => $totalSesi,
                'persentase_kehadiran' => $persentaseKehadiran,
                'lulus_kehadiran' => $lulusKehadiran,
                'tugas_terkumpul' => $tugasTerkumpul,
                'tugas_dinilai' => $tugasDinilai,
                'total_tugas' => $totalTugas,
                'rata_rata_nilai_tugas' => $rataRataNilaiTugas,
                'lulus_kelengkapan_tugas' => $lulusKelengkapanTugas,
                'lulus_penilaian_tugas' => $lulusPenilaianTugas,
                'lulus_nilai_tugas' => $lulusNilaiTugas,
                'lulus_tugas' => $lulusTugas,
                'eligible' => $lulusKehadiran && $lulusTugas,
                'alasan_tidak_layak' => $alasanTidakLayak,
                'has_sertifikat' => $sertifikat !== null,
                'sertifikat' => $sertifikat,
            ];
        }

        uasort($data, fn ($a, $b) => strcmp($a['peserta']->name, $b['peserta']->name));

        return $data;
    }

    /**
     * Guard State Machine: Validasi transisi ke status 'dibatalkan'
     */
    public function canCancel(): array
    {
        $errors = [];

        $cancellableStatuses = ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung'];
        if (! in_array($this->status, $cancellableStatuses)) {
            $errors[] = 'Kegiatan hanya dapat dibatalkan pada fase Persiapan, Registrasi, Persiapan Selesai, atau Berlangsung.';
        }

        return [
            'allowed' => empty($errors),
            'errors' => $errors,
        ];
    }

    private function addTransitionRequirement(
        array &$requirements,
        array &$errors,
        string $label,
        bool $fulfilled,
        string $error
    ): void {
        $requirements[] = [
            'label' => $label,
            'fulfilled' => $fulfilled,
            'error' => $fulfilled ? null : $error,
        ];

        if (! $fulfilled) {
            $errors[] = $error;
        }
    }
}
