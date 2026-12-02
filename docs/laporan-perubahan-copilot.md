# Laporan Perubahan Git

## FAKTA DARI DIFF

Metode: laporan ini hanya memakai keluaran Git yang dijalankan pada 2 Desember 2026, yaitu `git log`, `git status`, `git diff --ignore-cr-at-eol`, `git show`, dan `git grep`. Patch commit dan working tree telah dibaca. Tidak ada kesimpulan kepemilikan penulis yang dapat dibuktikan dari Git; karena itu istilah "perubahan Copilot" yang ditulis pengguna tidak dipakai sebagai atribusi penulis.

### A. Daftar commit sejak 2026-11-01

| Hash | Tanggal | Pesan | Jumlah file |
|---|---|---|---:|
| 2da1b20 | 2026-11-30 20:47:56 +0700 | Perbaikan temuan audit blackbox: penguncian status akhir, validasi tanggal edit pengajuan, sertifikat | 14 |
| 46a9ea7 | 2026-11-30 19:27:34 +0700 | pasca testing | 47 |
| c669ea2 | 2026-11-29 15:33:24 +0700 | Perbaikan temuan BB-20c: jumlah peserta dilewati dan validasi NIP notasi ilmiah | 2 |
| 51b9c51 | 2026-11-18 10:55:07 +0700 | masih sebelum blackbox testing | 22 |
| bff8eed | 2026-11-02 13:42:54 +0700 | sebelum perbaikan pre testing | 3 |

### B. Daftar seluruh file yang berubah

Status berarti **sudah di-commit** bila muncul dalam salah satu commit pada tabel A, dan **belum di-commit** bila muncul pada `git status --short`. Pada file dengan kedua status, kedua perubahan berbeda tercatat.

| File | Status | Jenis | Ringkasan | Dampak ke skenario BB |
|---|---|---|---|---|
| `app/Http/Controllers/AbsensiController.php` | sudah di-commit | PERILAKU | Menambah pengelolaan bukti presensi, otorisasi bukti, `canModify`, dan penolakan pengelolaan saat status terkunci/dibatalkan. | BB-18e, BB-26a–BB-26e |
| `app/Http/Controllers/ActivationController.php` | sudah di-commit | PERILAKU | Memperketat status pendaftaran undangan, peran peserta, dan pengalihan peserta yang sudah mengunggah dokumen. | BB-18b, BB-19, BB-20 |
| `app/Http/Controllers/Admin/UserController.php` | sudah di-commit | PERILAKU | Memuat relasi PIC, panitia, dan peserta untuk halaman detail pengguna. | tidak terbukti dari diff |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | sudah di-commit | PERILAKU | Mengubah pengalihan login undangan dan mendeteksi peserta/dokumen yang sudah ada. | BB-20, BB-23b, BB-29d |
| `app/Http/Controllers/BimtekController.php` | sudah di-commit | PERILAKU | Menambah penguncian pengelolaan, status `invited`, pembatasan kegiatan internal, dan perubahan toggle/kriteria. | BB-18, BB-19, BB-20, BB-24, BB-25 |
| `app/Http/Controllers/DashboardController.php` | sudah di-commit | PERILAKU | Mengoreksi query dashboard dan melibatkan satu akun sebagai PIC/panitia/peserta tanpa penghitungan ganda. | BB-20, BB-23 |
| `app/Http/Controllers/MateriController.php` | sudah di-commit | PERILAKU | Menolak pengubahan materi saat terkunci dan ketika modul materi dinonaktifkan. | BB-18e, BB-24 |
| `app/Http/Controllers/PesertaController.php` | sudah di-commit | PERILAKU | Menambah pembatasan fase tambah peserta, validasi peran, skip peserta terdaftar, dan umpan balik impor. | BB-20a–BB-20c |
| `app/Http/Controllers/SertifikatController.php` | sudah di-commit | PERILAKU | Menyatukan kelayakan, melewati peserta tidak layak/sudah bersertifikat, mengunci generate/hapus, dan memperbaiki hapus kunci komposit. | BB-18e, BB-27a–BB-27d |
| `app/Http/Controllers/TugasController.php` | sudah di-commit | PERILAKU | Menolak akses/pengubahan tugas pada status dibatalkan atau terkunci melalui `canModify`. | BB-18e, BB-25 |
| `app/Http/Controllers/VerifikasiDokumenController.php` | sudah di-commit | TEKS | Mengubah pesan sukses unggah dan mengatur unggahan/otorisasi/verifikasi multi-dokumen; file diklasifikasi TEKS karena potongan pesan adalah perubahan eksplisit yang menentukan Hasil Aktual. | BB-16, BB-22a–BB-22c |
| `app/Http/Middleware/CheckBimtekRole.php` | sudah di-commit | PERILAKU | Mengubah pemeriksaan peran kontekstual Bimtek dan penanganan parameter rute. | BB-29 |
| `app/Http/Middleware/CheckVerifiedPeserta.php` | sudah di-commit | PERILAKU | Membatasi akses fitur peserta eksternal berdasarkan keanggotaan dan status verifikasi. | BB-23, BB-29 |
| `app/Http/Middleware/PreventAuthenticatedPageCaching.php` | sudah di-commit | PERILAKU | Menambahkan header anti-cache pada respons halaman autentikasi. | BB-01 |
| `app/Http/Requests/UpdatePengajuanRequest.php` | sudah di-commit | PERILAKU | Menambahkan validasi tanggal mulai tidak sebelum hari ini saat mengajukan draft/revisi. | BB-11 |
| `app/Mail/PesertaAddedToBimtekMail.php` | sudah di-commit | PERILAKU | Membaca lampiran melalui `file_surat_undangan_path`. | BB-20b; kode BB tepat tidak terbukti dari diff |
| `app/Mail/PesertaBimtekInvitedMail.php` | sudah di-commit | PERILAKU | Membaca lampiran melalui `file_surat_undangan_path`. | BB-20b; kode BB tepat tidak terbukti dari diff |
| `app/Mail/PesertaCredentialsMail.php` | sudah di-commit | PERILAKU | Membaca lampiran melalui `file_surat_undangan_path`. | BB-20b; kode BB tepat tidak terbukti dari diff |
| `app/Models/Bimtek.php` | sudah di-commit | PERILAKU | Mengubah state machine, prasyarat status, status terkunci, registrasi publik, modul, kelayakan sertifikat, dan pembatalan. | BB-18, BB-19, BB-20, BB-24–BB-27 |
| `app/Models/SyaratDokumen.php` | sudah di-commit | PERILAKU | Mengganti model menjadi memakai UUID. | BB-22; kode BB tepat tidak terbukti |
| `app/Models/User.php` | sudah di-commit | PERILAKU | Menambah penentuan peran kontekstual PIC/panitia/peserta. | BB-29 |
| `app/Services/SertifikatTemplateService.php` | sudah + belum di-commit | PERILAKU | Commit mengganti atribut instansi ke `asal_instansi`; working tree mengubah CSS/font sertifikat. | BB-27c |
| `bootstrap/app.php` | sudah di-commit | PERILAKU | Mendaftarkan middleware anti-cache. | BB-01 |
| `config/app.php` | sudah di-commit | PERILAKU | Mengubah timezone aplikasi menjadi `Asia/Jakarta`. | tidak terbukti dari diff |
| `database/factories/BimtekFactory.php` | sudah di-commit | TEST | Menetapkan fixture `has_materi => true`. | BB-24; pengaruh langsung melalui fixture test |
| `database/migrations/2026_11_23_000001_add_has_materi_to_bimteks_table.php` | sudah di-commit | PERILAKU | Menambah kolom `has_materi`. | BB-24 |
| `docs/Lembar Pengujian Black Box - Sistem Informasi Bimtek.docx` | sudah di-commit | DOKUMEN | Menambahkan lembar pengujian dan catatan temuan. | seluruh skenario BB dalam dokumen |
| `resources/css/app.css` | sudah di-commit | KOSMETIK | Menambah aturan `[x-cloak] { display: none !important; }`. | tidak terbukti dari diff |
| `resources/views/absensi/create.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dengan komponen `x-back-link` dan menata heading. | tidak terbukti dari diff |
| `resources/views/absensi/edit.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan menata heading. | tidak terbukti dari diff |
| `resources/views/absensi/index.blade.php` | sudah + belum di-commit | PERILAKU | Menambah bukti online; tombol ubah/tambah/hapus memakai `canModify`; label tombol berubah; working tree menambahkan back-link. | BB-18e, BB-26 |
| `resources/views/absensi/rekap.blade.php` | belum di-commit | KOSMETIK | Mengganti markup navigasi kembali. | tidak terbukti dari diff |
| `resources/views/absensi/scan-qr.blade.php` | belum di-commit | KOSMETIK | Mengganti markup navigasi kembali. | tidak terbukti dari diff |
| `resources/views/absensi/show-qr.blade.php` | belum di-commit | KOSMETIK | Mengganti markup navigasi kembali. | tidak terbukti dari diff |
| `resources/views/absensi/show.blade.php` | sudah + belum di-commit | PERILAKU | Mengatur aksi dengan `canModify`, bukti online, label sesi; working tree mengganti tautan kembali. | BB-18e, BB-26a–BB-26e |
| `resources/views/admin/log-sistem/show.blade.php` | belum di-commit | KOSMETIK | Memindahkan heading/link kembali dan memadatkan struktur markup. | tidak terbukti dari diff |
| `resources/views/admin/users/create.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan menata heading. | tidak terbukti dari diff |
| `resources/views/admin/users/edit.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan menata heading. | tidak terbukti dari diff |
| `resources/views/admin/users/index.blade.php` | sudah di-commit | KOSMETIK | Merapikan pemetaan kelas warna badge peran. | tidak terbukti dari diff |
| `resources/views/admin/users/show.blade.php` | sudah + belum di-commit | TEKS | Menambah halaman detail akun/pengguna; working tree hanya mengubah navigasi kembali. | tidak terbukti dari diff |
| `resources/views/approval/kepala/show.blade.php` | sudah + belum di-commit | TEKS | Menampilkan waktu persetujuan Kepala; working tree merapikan header/back-link. | BB-12 |
| `resources/views/approval/ppk/show.blade.php` | sudah + belum di-commit | TEKS | Menampilkan validasi SBM, deviasi, dan waktu persetujuan; working tree merapikan header/back-link. | BB-14, BB-15 |
| `resources/views/bimtek/edit.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan menata heading. | tidak terbukti dari diff |
| `resources/views/bimtek/index.blade.php` | belum di-commit | KOSMETIK | Mengubah kelas heading. | tidak terbukti dari diff |
| `resources/views/bimtek/show-peserta.blade.php` | sudah + belum di-commit | PERILAKU | Menentukan tab default dan menyembunyikan materi/tugas/absensi berdasarkan fitur/status. Working tree mengganti tautan kembali. | BB-23d, BB-24 |
| `resources/views/bimtek/show.blade.php` | sudah + belum di-commit | PERILAKU | Refaktor besar UI plus escaping pesan, hak kelola, tab fitur, dan penguncian aksi; working tree mengganti tautan kembali. | BB-18–BB-20, BB-24–BB-26 |
| `resources/views/dashboard/partials/pegawai-internal.blade.php` | sudah di-commit | TEKS | Mengubah label jumlah menjadi “Bimtek Diikuti” dan menampilkan peran PIC/Panitia/Peserta. | BB-20, BB-23; pemetaan BB tidak sepenuhnya terbukti |
| `resources/views/emails/peserta-added.blade.php` | sudah di-commit | PERILAKU | Hanya melampirkan surat jika path ada dan file benar-benar ada di storage. | BB-20b; kode BB tepat tidak terbukti |
| `resources/views/emails/peserta-credentials.blade.php` | sudah di-commit | PERILAKU | Hanya menampilkan/menautkan surat jika file ada. | BB-20b; kode BB tepat tidak terbukti |
| `resources/views/emails/peserta-invited.blade.php` | sudah di-commit | PERILAKU | Hanya menampilkan/menautkan surat jika file ada. | BB-20b; kode BB tepat tidak terbukti |
| `resources/views/laporan/index.blade.php` | belum di-commit | KOSMETIK | Mengubah kelas heading pada enam bagian laporan. | BB-28; hanya tampilan |
| `resources/views/laporan/pdf/daftar-bimtek.blade.php` | belum di-commit | KOSMETIK | Memindahkan kop PDF ke partial dan mengubah CSS tata letak. | BB-28b |
| `resources/views/laporan/pdf/laporan-kegiatan.blade.php` | sudah + belum di-commit | TEKS | Menambah statistik “Sertifikat Terbit”; working tree mengekstrak kop dan merapikan CSS. | BB-28a |
| `resources/views/laporan/pdf/rekap-absensi.blade.php` | belum di-commit | KOSMETIK | Memindahkan kop PDF ke partial dan mengubah CSS. | BB-28a |
| `resources/views/laporan/pdf/rekap-nilai.blade.php` | belum di-commit | KOSMETIK | Memindahkan kop PDF ke partial dan mengubah CSS. | BB-28a |
| `resources/views/laporan/pdf/rekap-peserta.blade.php` | sudah + belum di-commit | KOSMETIK | Commit merapikan isi; working tree mengekstrak kop/CSS tanpa bukti perubahan alur laporan. | BB-28a |
| `resources/views/layouts/app.blade.php` | belum di-commit | KOSMETIK | Mengganti URL font dan kelas heading. | tidak terbukti dari diff |
| `resources/views/layouts/guest.blade.php` | belum di-commit | KOSMETIK | Mengganti URL font. | tidak terbukti dari diff |
| `resources/views/materi/create.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan kelas judul. | tidak terbukti dari diff |
| `resources/views/materi/edit.blade.php` | belum di-commit | KOSMETIK | Mengganti markup tautan kembali dan kelas judul. | tidak terbukti dari diff |
| `resources/views/materi/index.blade.php` | belum di-commit | KOSMETIK | Memindahkan back-link dan membungkus ulang tombol tanpa mengubah kondisi `canManage`. | tidak terbukti dari diff |
| `resources/views/pengajuan/create.blade.php` | sudah + belum di-commit | PERILAKU | Tombol Simpan Draft mendapat `formnovalidate`; working tree mengganti back-link dan kelas heading. | BB-11 |
| `resources/views/pengajuan/edit.blade.php` | sudah + belum di-commit | PERILAKU | Tombol Simpan Draft mendapat `formnovalidate`; working tree mengganti back-link dan kelas heading. | BB-11 |
| `resources/views/pengajuan/index.blade.php` | belum di-commit | KOSMETIK | Mengubah kelas heading. | tidak terbukti dari diff |
| `resources/views/pengajuan/show.blade.php` | sudah + belum di-commit | TEKS | Menampilkan waktu persetujuan Kepala/PPK; working tree mengganti navigasi kembali dan kelas heading. | BB-12, BB-14 |
| `resources/views/peserta/index.blade.php` | sudah + belum di-commit | PERILAKU | Menambah status/umpan balik impor, label status kontekstual, asal instansi, dan logika tampilan; working tree menambah back-link. | BB-20 |
| `resources/views/rt/show.blade.php` | belum di-commit | KOSMETIK | Mengganti tautan kembali dan merapikan footer aksi. | tidak terbukti dari diff |
| `resources/views/sertifikat/index.blade.php` | sudah + belum di-commit | PERILAKU | Menampilkan alasan kelayakan, perbaikan rute, form hapus, dan penguncian terbit/hapus; working tree mengganti back-link. | BB-18e, BB-27 |
| `resources/views/tugas/create.blade.php` | belum di-commit | KOSMETIK | Mengganti tautan kembali dan kelas heading. | tidak terbukti dari diff |
| `resources/views/tugas/edit.blade.php` | belum di-commit | KOSMETIK | Mengganti tautan kembali dan kelas heading. | tidak terbukti dari diff |
| `resources/views/tugas/index.blade.php` | sudah + belum di-commit | PERILAKU | Aksi tugas memakai `canModify`; working tree mengganti back-link. | BB-18e, BB-25 |
| `resources/views/tugas/show.blade.php` | sudah + belum di-commit | PERILAKU | Kolom/tombol penilaian memakai `canModify`; working tree mengganti back-link. | BB-18e, BB-25 |
| `resources/views/verifikasi-dokumen/index.blade.php` | sudah + belum di-commit | PERILAKU | Memperbaiki modal per peserta/event penutupan dan menambah kembali menuju detail kelas; working tree menambah back-link. | BB-22a, BB-22c |
| `resources/views/verifikasi-dokumen/upload.blade.php` | sudah + belum di-commit | PERILAKU | Menampilkan kumpulan error validasi dan mengubah struktur form unggahan; working tree mengganti back-link. | BB-16, BB-22b |
| `resources/views/welcome.blade.php` | belum di-commit | KOSMETIK | Mengubah URL font dan kelas body. | tidak terbukti dari diff |
| `routes/web.php` | sudah di-commit | PERILAKU | Menambah rute kriteria tugas, toggle materi, dan lihat bukti presensi. | BB-24–BB-26 |
| `tests/Feature/AbsensiManualAttendanceDisplayTest.php` | sudah di-commit | TEST | Menambah test form kehadiran manual. | BB-26e |
| `tests/Feature/ActivationControllerTest.php` | sudah di-commit | TEST | Menambah test alur undangan peserta pending, dokumen sudah ada, dan registrasi internal. | BB-19, BB-20 |
| `tests/Feature/Auth/AuthenticationTest.php` | sudah di-commit | TEST | Menambah assertion header anti-cache. | BB-01 |
| `tests/Feature/BimtekGovernanceWorkflowTest.php` | sudah di-commit | TEST | Menambah test tata kelola materi, pemateri, undangan, bukti presensi, dan pembatalan. | BB-19, BB-24, BB-26 |
| `tests/Feature/BimtekStateMachineValidationTest.php` | sudah di-commit | TEST | Mengubah/menambah test state machine dan kelayakan sertifikat. | BB-18 |
| `tests/Feature/KepalaApprovalDisplayTest.php` | sudah di-commit | TEST | Menambah test tampilan waktu persetujuan Kepala. | BB-12 |
| `tests/Feature/LockedBimtekManagementTest.php` | sudah di-commit | TEST | Menambah test penguncian tindakan pada status selesai/dibatalkan. | BB-18e, BB-19b |
| `tests/Feature/MateriValidationAndLaporanTest.php` | sudah di-commit | TEST | Menambah test validasi ukuran materi dan statistik sertifikat pada laporan. | BB-24, BB-28 |
| `tests/Feature/PengajuanDetailTest.php` | sudah di-commit | TEST | Menambah test waktu persetujuan pada detail pengajuan. | BB-12, BB-14 |
| `tests/Feature/PengajuanDraftTest.php` | sudah di-commit | TEST | Menambah test `formnovalidate` dan tanggal mulai lampau saat submit draft. | BB-11 |
| `tests/Feature/PesertaImportFeedbackTest.php` | sudah di-commit | TEST | Menambah test template CSV, nomor baris, skip peserta, dan NIP notasi ilmiah. | BB-20c |
| `tests/Feature/PpkBudgetValidationDisplayTest.php` | sudah di-commit | TEST | Menambah test tampilan validasi SBM dan waktu persetujuan PPK. | BB-14, BB-15 |
| `tests/Feature/SertifikatGenerationTest.php` | sudah di-commit | TEST | Menambah test instansi, fallback `-`, generate saat berlangsung, form hapus, dan penguncian. | BB-18e, BB-27 |
| `tests/Feature/SertifikatTaskEligibilityTest.php` | sudah di-commit | TEST | Menambah test kriteria tugas, nilai, kelengkapan, dan pengamanan tanpa tugas. | BB-27 |
| `tests/Feature/SuratUndanganWorkflowTest.php` | sudah di-commit | TEST | Menambah test pesan file format/ukuran surat undangan. | BB-16 |
| `tests/Feature/VerifikasiDokumenControllerTest.php` | sudah di-commit | TEST | Menambah test multi-upload, modal, preview/unduh, dan validasi lintas Bimtek. | BB-22 |
| `docs/Lembar Pengujian Black Box - Sistem Informasi Bimtek (backup sebelum koreksi).docx` | belum di-commit | DOKUMEN | `git diff --no-index` menghasilkan patch text conversion 627 baris untuk salinan “sebelum koreksi”. | semua skenario terdokumentasi; klaim lama dibandingkan di G |
| `resources/views/components/back-link.blade.php` | belum di-commit | KOSMETIK | Komponen baru untuk tautan kembali dengan kelas seragam. | tidak terbukti dari diff |
| `resources/views/laporan/pdf/partials/kop.blade.php` | belum di-commit | KOSMETIK | Partial baru hasil ekstraksi kop PDF dengan opsi `compact`. | BB-28; dampak hanya tata letak |

### C. Potongan sebelum/sesudah untuk perubahan TEKS dan PERILAKU

Nomor baris di bawah berasal dari koordinat baris baru/yang dinyatakan oleh hunk diff. Untuk file dengan beberapa commit, potongan dipilih dari hunk yang secara langsung menentukan perilaku atau teks; ringkasan hunk lain tetap tercantum di tabel B. Tanda `—` berarti tidak ada baris sebelum (file/logic baru). Potongan dibatasi maksimal enam baris.

| File dan baris diff | Sebelum | Sesudah | Kode BB |
|---|---|---|---|
| `app/Http/Controllers/AbsensiController.php`, +421 | `—` | `if ($absensi?->bukti_hadir_online_path) {`<br>`Storage::disk('public')->delete(...)` | BB-18e, BB-26e |
| `app/Http/Controllers/ActivationController.php`, +225 dan +247 | `if ($bimtek->butuh_verifikasi_dokumen && $status !== 'verified')` | `if ($participantExists && ($status !== 'invited' || $hasUploadedDocument))` | BB-20, BB-23; keterkaitan kode BB tidak sepenuhnya terbukti |
| `app/Http/Controllers/Admin/UserController.php`, +77 | `$user->load(['role', 'bimteks']);` | `$user->load(['role', 'bimteksSebagaiPic', 'bimteksSebagaiPanitia', 'bimteksSebagaiPeserta']);` | tidak terbukti dari diff |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, +77 | `if ($bimtek->butuh_verifikasi_dokumen && $status !== 'verified')` | `if ($participantExists && ($status !== 'invited' || $hasUploadedDocument))` | BB-20, BB-23; keterkaitan kode BB tidak sepenuhnya terbukti |
| `app/Http/Controllers/BimtekController.php`, +136 dan +640 | `$canManage = ...;` | `$canManage = ! $bimtek->isLocked() && (...);`<br>`'syarat_tugas_wajib' => $hasTugas ? ...` | BB-18e, BB-24, BB-25 |
| `app/Http/Controllers/DashboardController.php`, +125 | query hanya PIC/panitia | query PIC **atau** panitia **atau** peserta melalui `$involvedBimteks` | BB-20, BB-23 |
| `app/Http/Controllers/MateriController.php`, +255 dan +298 | `return $isPic || $isPanitia;` | `return ! $bimtek->isLocked() && ($isPic || $isPanitia);`<br>`abort(403, 'Modul materi tidak digunakan...')` | BB-18e, BB-24 |
| `app/Http/Controllers/PesertaController.php`, +69, +82, +144 | tidak ada pembatasan fase; `$skippedCount` | `if (! in_array($bimtek->status, ['persiapan', 'registrasi']))`<br>validasi role per user; pesan memakai `$skipped` | BB-20a–BB-20c |
| `app/Http/Controllers/SertifikatController.php`, +114 dan +271 | `destroy(Bimtek $bimtek, Sertifikat $sertifikat)`; `$sertifikat->delete()` | query dengan `bimtek_id` + `user_id`; hapus massal Query Builder sesuai kunci komposit | BB-18e, BB-27 |
| `app/Http/Controllers/TugasController.php`, +512 | tidak ada helper `canModify` | `return ! $bimtek->isLocked() && $this->canManage($bimtek);` | BB-18e, BB-25 |
| `app/Http/Controllers/VerifikasiDokumenController.php`, +71 dan +146 | satu input `syarat_dokumen_id` + `file` dan pesan `Dokumen revisi berhasil diunggah...` | rule berbasis banyak dokumen dan pesan `Dokumen berhasil diunggah. Menunggu pemeriksaan panitia.` | BB-16, BB-22b |
| `app/Http/Middleware/CheckBimtekRole.php`, +9 | pengecekan `$request->user()` langsung | `$user = $request->user();` lalu cek peran kontekstual melalui model/ID Bimtek | BB-29 |
| `app/Http/Middleware/CheckVerifiedPeserta.php`, +32 | bypass role non-`Peserta`/`Peserta Eksternal` | `if (($user->role->nama_peran ?? '') !== 'Peserta Eksternal') return $next(...)` | BB-23, BB-29 |
| `app/Http/Middleware/PreventAuthenticatedPageCaching.php`, +1 | `—` | menambah middleware yang menetapkan `Cache-Control: no-cache, no-store, must-revalidate` | BB-01 |
| `app/Http/Requests/UpdatePengajuanRequest.php`, +60 | `['required', 'date']` | `['required', 'date', 'after_or_equal:today']` | BB-11 |
| `app/Mail/PesertaAddedToBimtekMail.php`, +60 | `$bimtek->file_surat_final_path ?: $bimtek->file_surat_draft_path` | `$bimtek->file_surat_undangan_path` | BB-20b; kode tepat tidak terbukti |
| `app/Mail/PesertaBimtekInvitedMail.php`, +60 | `$bimtek->file_surat_final_path ?: $bimtek->file_surat_draft_path` | `$bimtek->file_surat_undangan_path` | BB-20b; kode tepat tidak terbukti |
| `app/Mail/PesertaCredentialsMail.php`, +63 | `$bimtek->file_surat_final_path ?: $bimtek->file_surat_draft_path` | `$bimtek->file_surat_undangan_path` | BB-20b; kode tepat tidak terbukti |
| `app/Models/Bimtek.php`, +90, +255, +349, +427, +476 | `isLocked()` tidak mencakup `ditolak`; penyelesaian masih memeriksa seluruh peserta terverifikasi | status terkunci mencakup `ditolak`; kelayakan memakai `getSertifikatEligibilityData()` dan hanya menyisakan peserta layak | BB-18, BB-19 |
| `app/Models/SyaratDokumen.php`, +2 | `use HasUlids;` | `use HasUuids;` | BB-22; kode tepat tidak terbukti |
| `app/Models/User.php`, +155 | `—` | `getPeranKontekstual()` mengembalikan PIC, panitia, peserta, atau `null` | BB-29 |
| `app/Services/SertifikatTemplateService.php`, +88 | `$instansi = $peserta->instansi ?? '-';` | `$instansi = e($peserta->asal_instansi ?: '-');` | BB-27c |
| `bootstrap/app.php`, +11 | `—` | `$middleware->web(append: [PreventAuthenticatedPageCaching::class])` | BB-01 |
| `config/app.php`, +65 | `'timezone' => 'UTC'` | `'timezone' => 'Asia/Jakarta'` | tidak terbukti dari diff |
| `database/migrations/2026_11_23_000001_add_has_materi_to_bimteks_table.php`, +1 | `—` | `$table->boolean('has_materi')->default(true)` | BB-24 |
| `resources/views/absensi/index.blade.php`, +81, +366, +389, +436 | `@if($canManage)`; label `Buka/Kunci Gerbang` | `@if($canModify)`; tautan bukti milik peserta; label `Buka/Kunci Sesi` | BB-18e, BB-26 |
| `resources/views/absensi/show.blade.php`, +101, +139, +174 | `Buka/Kunci Gerbang`; tidak ada kolom bukti | label `Buka/Kunci Sesi`; kolom dan tautan Bukti Online hanya untuk online/hybrid dan otorisasi sesuai pengguna | BB-18e, BB-26c |
| `resources/views/admin/users/show.blade.php`, +1 | `—` | halaman detail dengan judul `Detail Akun Pengguna` dan informasi pengguna | tidak terbukti dari diff |
| `resources/views/approval/kepala/show.blade.php`, +50 | `—` | `Disetujui Kepala pada {{ ...->format(...) }} WIB` | BB-12 |
| `resources/views/approval/ppk/show.blade.php`, +139 | `—` | badge `status_label`, nilai `persentase_deviasi` | BB-14, BB-15 |
| `resources/views/bimtek/show-peserta.blade.php`, +146 | tab awal selalu `materi` | `$defaultTab` bergantung pada `has_materi`, `has_tugas`, dan status `dibatalkan` | BB-23d, BB-24 |
| `resources/views/bimtek/show.blade.php`, +48 dan +73 | `$canManage = ...` dan tab Materi/Presensi selalu tersedia | `$canManage = !isLocked()`; tab Materi/Tugas/Presensi bergantung status/fitur | BB-18e, BB-24–BB-26 |
| `resources/views/dashboard/partials/pegawai-internal.blade.php`, +122 | peran selain PIC memakai `$bimtek->pivot->fungsi_panitia` | selain PIC, menentukan `Panitia` atau `Peserta` dari relasi panitia | BB-20, BB-23 |
| `resources/views/emails/peserta-added.blade.php`, +76 | `if (file_surat_final_path || file_surat_draft_path)` | `if (file_surat_undangan_path && Storage::exists(...))` | BB-20b; kode tepat tidak terbukti |
| `resources/views/emails/peserta-credentials.blade.php`, +72 | cek dua path lama | cek path kanonik dan keberadaan file | BB-20b; kode tepat tidak terbukti |
| `resources/views/emails/peserta-invited.blade.php`, +83 | cek dua path lama | cek path kanonik dan keberadaan file | BB-20b; kode tepat tidak terbukti |
| `resources/views/laporan/pdf/laporan-kegiatan.blade.php`, +219 | `—` | label `Sertifikat Terbit` dan nilai `totalSertifikat` | BB-28 |
| `resources/views/pengajuan/create.blade.php`, +691 | tombol draft tanpa `formnovalidate` | tombol draft memiliki `formnovalidate` | BB-11 |
| `resources/views/pengajuan/edit.blade.php`, +737 | tombol draft tanpa `formnovalidate` | tombol draft memiliki `formnovalidate` | BB-11 |
| `resources/views/pengajuan/show.blade.php`, +112 | `—` | menampilkan waktu `kepala_approved_at` dan `ppk_approved_at` | BB-12, BB-14 |
| `resources/views/peserta/index.blade.php`, +44 dan +153 | status/aksi tidak sepenuhnya kontekstual | status/label mengikuti jenis Bimtek; area impor menampilkan error dan hasil skip | BB-20 |
| `resources/views/sertifikat/index.blade.php`, +275 dan +303 | form hapus bersarang di form penerbitan | tombol hapus memakai atribut `form`; seluruh aksi ubah tampil hanya saat `$canModify` | BB-18e, BB-27 |
| `resources/views/tugas/index.blade.php`, +15, +138, +166 | `@if($canManage)` | `@if($canModify)` | BB-18e, BB-25 |
| `resources/views/tugas/show.blade.php`, +37, +138, +180, +383 | `@if($canManage)` | `@if($canModify)` pada header, aksi, dan form nilai | BB-18e, BB-25 |
| `resources/views/verifikasi-dokumen/index.blade.php`, +149 | `x-on:click="$dispatch('close')"` | `x-on:click.stop="$dispatch('close')"` | BB-22a, BB-22c |
| `resources/views/verifikasi-dokumen/upload.blade.php`, +95 dan +187 | form tunggal per syarat; tanpa ringkasan error | daftar `$errors` tampil; input multi-dokumen `dokumen[id]` dalam satu form | BB-16, BB-22b |
| `routes/web.php`, +118 | `—` | rute PATCH `kriteria-tugas`, PATCH `toggle-materi`, dan GET bukti presensi | BB-24–BB-26 |

## D. Klaim perilaku di Lembar Pengujian dan bukti kode

Sumber klaim utama adalah isi `.docx` yang diekstrak dari objek Git `HEAD:docs/Lembar Pengujian Black Box - Sistem Informasi Bimtek.docx`. File backup untracked juga dibaca melalui `git diff --no-index` dan text conversion; backup dipakai sebagai pembanding Hasil Aktual lama, bukan sebagai klaim final.

| Klaim | Bukti kode | Kesimpulan |
|---|---|---|
| BB-18c: jadwal aktual dan lokasi aktual harus terisi; ada pemateri; fasilitas dipenuhi; peserta tidak boleh masih `invited`/`pending`; perlu peserta `verified`. | `app/Models/Bimtek.php:351-419`: `canCompletePreparation()`; panitia baris 360–363, peserta baris 372–389, pemateri baris 397–400, jadwal baris 406–407, lokasi baris 409–410, fasilitas baris 414–416. | Terbukti. Kode juga menambahkan syarat minimal panitia pada baris 360–363, sedangkan klaim prasyarat di teks BB-18c tidak menyebutnya. Syarat lokasi juga hanya berlaku untuk mode tatap muka yang bukan online sesuai kondisinya. |
| BB-18d: tanggal mulai aktual tidak boleh di masa depan; minimal satu pemateri dan satu panitia. | `app/Models/Bimtek.php:427-459`: `canStartEvent()`; status persiapan 431–434, tanggal 437–442, pemateri 450–453, panitia 455–458. | Terbukti. |
| BB-18e: tanggal selesai aktual sudah lewat; semua sesi absensi ditutup; tugas dinilai; sertifikat peserta layak diterbitkan. | `app/Models/Bimtek.php:474-519`: `canFinishEvent()`; tanggal 484–487, sesi 490–492, tugas 495–501, peserta layak/sertifikat 505–518. | Terbukti. Kode mengecualikan peserta tidak layak dari kewajiban sertifikat. |
| Pembatasan presensi online berdasarkan `mode_pelaksanaan`; Offline ditolak dan pesan `"Presensi online hanya tersedia untuk bimtek mode online atau hybrid."` | `app/Http/Controllers/AbsensiController.php:330-343`: kondisi `! in_array(..., ['online','hybrid'])`, redirect pesan, dan validasi `bukti_hadir_online` sebagai image jpg/jpeg/png. | Terbukti. |
| BB-29b: pesan materi `"Anda tidak memiliki akses ke materi bimtek ini."` | `app/Http/Controllers/MateriController.php:247` | Terbukti. |
| BB-29b: pesan tugas `"Anda tidak memiliki akses ke tugas bimtek ini."` | `app/Http/Controllers/TugasController.php:478` | Terbukti. |
| BB-22b: pesan berubah menjadi `"Dokumen berhasil diunggah. Menunggu pemeriksaan panitia."` | `app/Http/Controllers/VerifikasiDokumenController.php:149`; diff commit 46a9ea7 hunk `-115,+146`: sebelum `"Dokumen revisi berhasil diunggah..."`, sesudah pesan baru. | Terbukti. |

## E. Perubahan yang tidak memiliki keterkaitan terbukti dengan temuan 10.2 atau audit kode

Kepemilikan perubahan tidak dapat dibuktikan, tetapi file berikut tidak dapat ditelusuri ke temuan 10.2 atau audit dari diff itu sendiri:

| Perubahan | Alasan |
|---|---|
| Working-tree massal pada `resources/views/absensi/*`, `admin/*`, `approval/*`, `bimtek/edit`, `bimtek/index`, `laporan/*`, `layouts/*`, `materi/*`, `pengajuan/*`, `peserta/*`, `rt/*`, `tugas/*`, `verifikasi-dokumen/*`, dan `welcome.blade.php` | Diff terutama mengganti markup tautan kembali, font, kelas heading, susunan wrapper, dan partial; tidak menunjukkan hubungan penentu dengan salah satu temuan 10.2. |
| `resources/views/components/back-link.blade.php` | File baru hanya membakukan markup/link kembali. Patch tidak memuat kode perbaikan temuan 10.2 atau audit. |
| `resources/views/laporan/pdf/partials/kop.blade.php` dan perubahan partial PDF | Diff menunjukkan ekstraksi kop/CSS PDF. Patch/temuan tidak membuktikan bahwa kop seragam diperlukan oleh audit BB-28; dampak yang terbukti hanya tata letak. |
| `config/app.php` perubahan timezone | Tidak ada pesan commit, diff, atau temuan 10.2 yang mengaitkan timezone ini dengan skenario tertentu. |
| `resources/views/admin/users/show.blade.php` | Diff membuktikan penambahan halaman detail, tetapi tidak ada referensi temuan/audit yang menunjuk perubahan itu. |
| `resources/views/layouts/*` dan `resources/views/welcome.blade.php` | Diff hanya mengubah URL font dan kelas; tidak ada keterkaitan terbukti dengan temuan 10.2. |

## F. Test baru/diubah dan hasil `php artisan test`

### File test

| File | Metode/ruang uji yang ditambahkan atau diubah |
|---|---|
| `tests/Feature/AbsensiManualAttendanceDisplayTest.php` | form kehadiran manual untuk peserta yang belum hadir |
| `tests/Feature/ActivationControllerTest.php` | peserta pending/dokumen sudah ada; penolakan public registration untuk kegiatan internal |
| `tests/Feature/Auth/AuthenticationTest.php` | header anti-cache halaman terautentikasi |
| `tests/Feature/BimtekGovernanceWorkflowTest.php` | pemateri, materi, undangan, bukti online, dashboard internal, cancellation |
| `tests/Feature/BimtekStateMachineValidationTest.php` | kelengkapan persiapan, selesai tanpa sertifikat bagi tidak layak, pembatalan proposal ditolak |
| `tests/Feature/KepalaApprovalDisplayTest.php` | waktu persetujuan Kepala |
| `tests/Feature/LockedBimtekManagementTest.php` | penguncian tugas/absensi/penerbitan pada status akhir |
| `tests/Feature/MateriValidationAndLaporanTest.php` | ukuran materi sebelum format; statistik sertifikat pada laporan |
| `tests/Feature/PengajuanDetailTest.php` | waktu persetujuan Kepala/PPK |
| `tests/Feature/PengajuanDraftTest.php` | bypass validasi browser draft; penolakan tanggal lampau saat mengajukan |
| `tests/Feature/PesertaImportFeedbackTest.php` | link template, nomor baris, error, peserta dilewati, NIP notasi ilmiah |
| `tests/Feature/PpkBudgetValidationDisplayTest.php` | SBM/deviasi dan waktu persetujuan |
| `tests/Feature/SertifikatGenerationTest.php` | instansi, escaping/fallback, generate, hapus kunci komposit, penguncian |
| `tests/Feature/SertifikatTaskEligibilityTest.php` | pengaruh kriteria tugas dan nilai terhadap kelayakan |
| `tests/Feature/SuratUndanganWorkflowTest.php` | pesan validasi format dan ukuran |
| `tests/Feature/VerifikasiDokumenControllerTest.php` | multi-upload, modal per peserta, preview/unduh, validasi lintas Bimtek |

### Hasil terbaru

`php artisan test`:

- **192 test lulus**
- **534 assertions**
- Durasi: **74,03 detik**
- Tidak ada test gagal pada keluaran terbaru.

## G. Perubahan perilaku yang mengubah Hasil Aktual yang pernah dicatat

| Kode | Hasil Aktual lama yang tercatat | Perubahan yang terbukti oleh diff |
|---|---|---|
| BB-01 | Tombol back setelah logout masih menampilkan dashboard dari cache. | `PreventAuthenticatedPageCaching` menambahkan `no-cache, no-store, must-revalidate`; perilaku lama ditutup. |
| BB-16 | Unggah `.docx`/PDF >5 MB ditolak tanpa pesan di layar. | Upload view menampilkan `$errors` dan test pesan format/ukuran ditambahkan. |
| BB-20c | Impor tidak memberi daftar error/skip yang memadai dan NIP notasi ilmiah bermasalah. | Controller menambah hasil skip dan error per baris; test import feedback ditambahkan. |
| BB-22a / BB-22c | Menutup modal satu peserta membuka modal peserta lain secara beruntun. | Tombol tutup memakai `click.stop`; state modal dibuat per peserta. |
| BB-22b | Pesan lama `"Dokumen revisi berhasil diunggah..."` | Pesan berubah menjadi `"Dokumen berhasil diunggah. Menunggu pemeriksaan panitia."` |
| BB-29b | Backup sebelum koreksi mencatat pesan umum `"Anda tidak memiliki akses ke halaman ini."` | Kode saat ini memakai pesan khusus per modul: `"Anda tidak memiliki akses ke materi bimtek ini."` dan `"Anda tidak memiliki akses ke tugas bimtek ini."`; dokumen utama diperbarui ke redaksi khusus tersebut. |
| BB-26a | Lembar uji menyebut aksi membuka sesi; label antarmuka semula `Buka/Kunci Gerbang`. | Label berubah menjadi `Buka/Kunci Sesi`. Perubahan ini bersifat TEKS, bukan perubahan alur. |
| BB-26e | Form tambah kehadiran manual panitia tidak tersedia. | `AbsensiManualAttendanceDisplayTest` dan view absensi menambahkan/menguji jalur penambahan manual yang sebelumnya dicatat hilang. |
| BB-18e (percobaan awal) | Peserta tidak layak masih dihitung sebagai belum diproses sertifikat. | Kelayakan penyelesaian memakai hanya peserta yang `eligible` dan `verified`. |
| BB-18e / BB-19b | Status `selesai/dibatalkan` sudah mengunci status, tetapi submodul masih dapat diubah. | Controller/view materi, tugas, absensi, sertifikat, dan peserta menampilkan/menolak aksi melalui `isLocked()`/`canModify`. |
| BB-27a / BB-27b | Terbit/hapus sertifikat masih mungkin pada status akhir dan form hapus dapat bersarang. | Aksi terbit/hapus dikunci; form hapus dipisahkan dan memakai atribut `form`; hapus memakai kunci komposit. |

### DUGAAN

1. **DUGAAN:** ketidaklancaran beberapa halaman hasil perubahan working tree mungkin berasal dari pekerjaan refaktor UI massal, tetapi siapa penulisnya dan alasannya tidak terbukti oleh Git.
2. **DUGAAN:** perubahan font/kop/link kembali mungkin bertujuan menyeragamkan tampilan, tetapi tujuan itu tidak terbukti oleh pesan commit atau diff.
