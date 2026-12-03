# Skema Database Aktual Sistem Bimtek

> Diekstrak pada **2 Desember 2026** dari database MySQL aktif `bimtek_app` pada koneksi aplikasi Laravel. Ini adalah snapshot skema fisik, bukan hasil asumsi dari dokumen ERD lama.

## 1. Ringkasan

- Database aktif: MySQL 8.0.30, database `bimtek_app`, engine seluruh tabel: InnoDB.
- Total tabel fisik: **26**.
- Tabel domain/aplikasi: **18**.
- Tabel infrastruktur Laravel: **8** (`cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions`).
- Seluruh 21 migrasi pada repository berstatus telah dijalankan.
- `database/database.sqlite` bukan sumber skema aplikasi aktif; file tersebut hanya berisi skema Laravel lama dan tidak digunakan oleh koneksi `.env` saat ini.

### Daftar tabel domain

| No | Tabel | Fungsi ringkas |
|---:|---|---|
| 1 | `roles` | Master peran pengguna |
| 2 | `users` | Akun pengguna |
| 3 | `bimteks` | Data pengajuan, persetujuan, konfigurasi, dan pelaksanaan bimtek |
| 4 | `bimtek_panitias` | Pivot bimtek-panitia beserta fungsi panitia |
| 5 | `bimtek_pesertas` | Pivot bimtek-peserta beserta status verifikasi |
| 6 | `bimtek_pemateris` | Pemateri eksternal/non-akun per bimtek |
| 7 | `sbm_masters` | Master Standar Biaya Masukan |
| 8 | `kebutuhan_anggarans` | Rincian anggaran dan validasi SBM |
| 9 | `fasilitas_logistiks` | Kebutuhan fasilitas/logistik |
| 10 | `syarat_dokumens` | Definisi syarat dokumen per bimtek |
| 11 | `dokumen_persyaratan_peserta` | Dokumen yang diunggah peserta untuk tiap syarat |
| 12 | `materis` | Materi dan panduan pembelajaran |
| 13 | `tugas` | Tugas per bimtek |
| 14 | `pengumpulan_tugas` | Jawaban dan penilaian tugas peserta |
| 15 | `sesi_absensis` | Sesi absensi dan QR |
| 16 | `absensi_pesertas` | Presensi peserta per sesi |
| 17 | `sertifikats` | Sertifikat peserta |
| 18 | `log_sistems` | Log aktivitas sistem |

## 2. Relasi fisik antar tabel

| Tabel anak | Kolom anak | Tabel induk | Kolom induk | Hapus | Kardinalitas |
|---|---|---|---|---|---|
| `absensi_pesertas` | `bimtek_id`, `user_id` | `bimtek_pesertas` | `bimtek_id`, `user_id` | CASCADE | N:1 |
| `absensi_pesertas` | `sesi_absensi_id` | `sesi_absensis` | `id` | CASCADE | N:1 |
| `bimtek_panitias` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `bimtek_panitias` | `user_id` | `users` | `id` | CASCADE | N:1 |
| `bimtek_pemateris` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `bimtek_pesertas` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `bimtek_pesertas` | `user_id` | `users` | `id` | CASCADE | N:1 |
| `bimteks` | `file_surat_undangan_uploaded_by` | `users` | `id` | SET NULL | N:1 |
| `bimteks` | `pic_user_id` | `users` | `id` | SET NULL | N:1 |
| `dokumen_persyaratan_peserta` | `bimtek_id`, `user_id` | `bimtek_pesertas` | `bimtek_id`, `user_id` | CASCADE | N:1 |
| `dokumen_persyaratan_peserta` | `syarat_dokumen_id` | `syarat_dokumens` | `id` | CASCADE | N:1 |
| `dokumen_persyaratan_peserta` | `verified_by` | `users` | `id` | SET NULL | N:1 |
| `fasilitas_logistiks` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `kebutuhan_anggarans` | `approved_by` | `users` | `id` | SET NULL | N:1 |
| `kebutuhan_anggarans` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `kebutuhan_anggarans` | `sbm_master_id` | `sbm_masters` | `id` | SET NULL | N:1 |
| `log_sistems` | `user_id` | `users` | `id` | SET NULL | N:1 |
| `materis` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `pengumpulan_tugas` | `bimtek_id`, `user_id` | `bimtek_pesertas` | `bimtek_id`, `user_id` | CASCADE | N:1 |
| `pengumpulan_tugas` | `tugas_id` | `tugas` | `id` | CASCADE | N:1 |
| `pengumpulan_tugas` | `user_id_penilai` | `users` | `id` | SET NULL | N:1 |
| `sertifikats` | `bimtek_id`, `user_id` | `bimtek_pesertas` | `bimtek_id`, `user_id` | CASCADE | N:1 |
| `sesi_absensis` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `sesi_absensis` | `user_id` | `users` | `id` | SET NULL | N:1 |
| `syarat_dokumens` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `tugas` | `bimtek_id` | `bimteks` | `id` | CASCADE | N:1 |
| `users` | `role_id` | `roles` | `id` | RESTRICT | N:1 |

> Relasi bersama `(bimtek_id, user_id)` pada tabel peserta memastikan baris hanya dapat merujuk ke pasangan bimtek-peserta yang sudah ada di `bimtek_pesertas`. `sessions.user_id` tidak memiliki FK fisik walaupun secara aplikasi merepresentasikan pengguna.

## 3. Kamus data tabel domain

### `absensi_pesertas`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `sesi_absensi_id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `user_id` | `char(36)` | NO | `-` | PK |
| `bukti_hadir_online_path` | `varchar(255)` | YES | `NULL` | - |
| `status_kehadiran` | `enum('hadir','izin','sakit','alfa')` | NO | `alfa` | - |
| `waktu_presensi` | `timestamp` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `bimtek_panitias`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `bimtek_id` | `char(36)` | NO | `-` | PK |
| `user_id` | `char(36)` | NO | `-` | PK |
| `fungsi_panitia` | `varchar(100)` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `bimtek_pemateris`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `bigint unsigned` | NO | `-` | PK, auto_increment |
| `bimtek_id` | `char(36)` | YES | `NULL` | - |
| `nama_pemateri` | `varchar(255)` | NO | `-` | - |
| `asal_instansi` | `varchar(255)` | NO | `-` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `bimtek_pesertas`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `bimtek_id` | `char(36)` | NO | `-` | PK |
| `user_id` | `char(36)` | NO | `-` | PK |
| `status_verifikasi` | `enum('invited','pending','verified','rejected')` | YES | `NULL` | - |
| `notified_at` | `timestamp` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `bimteks`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `pic_user_id` | `char(36)` | YES | `NULL` | - |
| `judul_rencana` | `varchar(255)` | YES | `NULL` | - |
| `tempat_kegiatan_rencana` | `varchar(255)` | YES | `NULL` | - |
| `sumber_pembiayaan` | `varchar(255)` | YES | `NULL` | - |
| `tanggal_mulai_rencana` | `date` | YES | `NULL` | - |
| `tanggal_selesai_rencana` | `date` | YES | `NULL` | - |
| `deskripsi_rencana` | `text` | YES | `NULL` | - |
| `jumlah_peserta` | `int` | YES | `NULL` | - |
| `jenis_kegiatan` | `enum('internal','eksternal')` | NO | `eksternal` | - |
| `judul_final` | `varchar(255)` | YES | `NULL` | - |
| `lokasi_aktual` | `varchar(255)` | YES | `NULL` | - |
| `tanggal_mulai_aktual` | `date` | YES | `NULL` | - |
| `tanggal_selesai_aktual` | `date` | YES | `NULL` | - |
| `mode_pelaksanaan` | `enum('offline','online','hybrid')` | NO | `offline` | - |
| `virtual_meeting_url` | `varchar(500)` | YES | `NULL` | - |
| `invite_code` | `varchar(64)` | YES | `NULL` | UNIQUE |
| `batas_waktu_pendaftaran` | `datetime` | YES | `NULL` | - |
| `anggaran_disetujui` | `decimal(15,2)` | YES | `NULL` | - |
| `deskripsi_jadwal` | `text` | YES | `NULL` | - |
| `daftar_pemateri` | `json` | YES | `NULL` | - |
| `file_surat_undangan_path` | `varchar(255)` | YES | `NULL` | - |
| `file_surat_undangan_uploaded_by` | `char(36)` | YES | `NULL` | - |
| `file_surat_undangan_uploaded_at` | `timestamp` | YES | `NULL` | - |
| `butuh_verifikasi_dokumen` | `tinyint(1)` | NO | `0` | - |
| `has_materi` | `tinyint(1)` | NO | `1` | - |
| `has_tugas` | `tinyint(1)` | NO | `1` | - |
| `has_sertifikat` | `tinyint(1)` | NO | `1` | - |
| `syarat_kehadiran_persen` | `int` | NO | `80` | - |
| `syarat_tugas_persen` | `int` | NO | `70` | - |
| `syarat_tugas_wajib` | `tinyint(1)` | NO | `0` | - |
| `status` | `enum('draft_pic','diajukan','disetujui_kepala','disetujui_ppk','disetujui_final','ditolak','perlu_revisi','persiapan','registrasi','persiapan_selesai','berlangsung','selesai','dibatalkan')` | NO | `draft_pic` | - |
| `catatan_kepala` | `text` | YES | `NULL` | - |
| `kepala_approved_at` | `timestamp` | YES | `NULL` | - |
| `catatan_ppk` | `text` | YES | `NULL` | - |
| `ppk_approved_at` | `timestamp` | YES | `NULL` | - |
| `status_rt` | `enum('belum_dipenuhi','sebagian_dipenuhi','telah_dipenuhi')` | NO | `belum_dipenuhi` | - |
| `catatan_rt` | `text` | YES | `NULL` | - |
| `catatan_logistik` | `text` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `dokumen_persyaratan_peserta`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `syarat_dokumen_id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `user_id` | `char(36)` | NO | `-` | PK |
| `file_path` | `varchar(255)` | NO | `-` | - |
| `file_name` | `varchar(255)` | NO | `-` | - |
| `status` | `enum('pending','approved','rejected')` | NO | `pending` | - |
| `uploaded_at` | `timestamp` | NO | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED |
| `verified_by` | `char(36)` | YES | `NULL` | - |
| `verified_at` | `timestamp` | YES | `NULL` | - |
| `catatan_verifikasi` | `text` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `fasilitas_logistiks`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `nama_fasilitas` | `varchar(255)` | NO | `-` | - |
| `jumlah` | `int` | NO | `1` | - |
| `satuan` | `varchar(255)` | YES | `NULL` | - |
| `is_dipenuhi` | `tinyint(1)` | NO | `0` | - |
| `status` | `enum('diminta','tersedia','tidak_tersedia')` | NO | `diminta` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `kebutuhan_anggarans`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `sbm_master_id` | `char(36)` | YES | `NULL` | - |
| `nama_item` | `varchar(255)` | NO | `-` | - |
| `volume_1` | `int` | NO | `1` | - |
| `satuan_1` | `varchar(50)` | YES | `NULL` | - |
| `volume_2` | `int` | NO | `1` | - |
| `satuan_2` | `varchar(50)` | YES | `NULL` | - |
| `harga_satuan` | `decimal(15,2)` | NO | `-` | - |
| `total_biaya` | `decimal(15,2)` | NO | `-` | - |
| `kategori` | `enum('honor','transportasi','akomodasi','konsumsi','atk','sewa','lainnya')` | NO | `-` | - |
| `harga_satuan_sbm` | `decimal(15,2)` | YES | `NULL` | - |
| `status_validasi` | `enum('sesuai_sbm','deviasi_minor','deviasi_major','deviasi_signifikan','non_sbm')` | NO | `non_sbm` | - |
| `persentase_deviasi` | `decimal(5,2)` | YES | `NULL` | - |
| `justifikasi_deviasi` | `text` | YES | `NULL` | - |
| `approved_by` | `char(36)` | YES | `NULL` | - |
| `approved_at` | `timestamp` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `log_sistems`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `user_id` | `char(36)` | YES | `NULL` | - |
| `level` | `varchar(50)` | NO | `-` | - |
| `pesan` | `text` | NO | `-` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `materis`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `judul` | `varchar(255)` | NO | `-` | - |
| `file_path` | `varchar(255)` | NO | `-` | - |
| `tipe` | `enum('materi','panduan')` | NO | `-` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `pengumpulan_tugas`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `tugas_id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `user_id` | `char(36)` | NO | `-` | PK |
| `file_jawaban_path` | `varchar(255)` | YES | `NULL` | - |
| `nilai` | `int` | YES | `NULL` | - |
| `feedback` | `text` | YES | `NULL` | - |
| `user_id_penilai` | `char(36)` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `roles`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `nama_peran` | `varchar(255)` | NO | `-` | UNIQUE |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `sbm_masters`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `kode_sbm` | `varchar(50)` | NO | `-` | UNIQUE |
| `nama_item` | `varchar(255)` | NO | `-` | - |
| `harga_satuan` | `decimal(15,2)` | NO | `-` | - |
| `satuan_primary` | `varchar(100)` | NO | `-` | - |
| `satuan_secondary` | `varchar(100)` | YES | `NULL` | - |
| `kategori` | `enum('honor','transportasi','akomodasi','konsumsi','atk','sewa','lainnya')` | NO | `lainnya` | - |
| `tahun_berlaku` | `year` | NO | `2025` | - |
| `keterangan` | `text` | YES | `NULL` | - |
| `is_active` | `tinyint(1)` | NO | `1` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `sertifikats`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `bimtek_id` | `char(36)` | NO | `-` | PK |
| `user_id` | `char(36)` | NO | `-` | PK |
| `nomor_sertifikat` | `varchar(255)` | NO | `-` | UNIQUE |
| `tanggal_terbit` | `date` | NO | `-` | - |
| `file_path` | `varchar(255)` | NO | `-` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `sesi_absensis`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `nama_sesi` | `varchar(255)` | NO | `-` | - |
| `status` | `enum('terbuka','ditutup')` | NO | `ditutup` | - |
| `qr_code` | `text` | YES | `NULL` | - |
| `qr_generated_at` | `timestamp` | YES | `NULL` | - |
| `qr_expires_at` | `timestamp` | YES | `NULL` | - |
| `user_id` | `char(36)` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `syarat_dokumens`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `nama_dokumen` | `varchar(255)` | NO | `-` | - |
| `deskripsi_syarat` | `text` | YES | `NULL` | - |
| `is_wajib` | `tinyint(1)` | NO | `1` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `tugas`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `bimtek_id` | `char(36)` | NO | `-` | - |
| `judul` | `varchar(255)` | NO | `-` | - |
| `deskripsi` | `text` | YES | `NULL` | - |
| `file_instruksi_path` | `varchar(255)` | YES | `NULL` | - |
| `deadline` | `timestamp` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

### `users`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `char(36)` | NO | `-` | PK |
| `name` | `varchar(255)` | NO | `-` | - |
| `email` | `varchar(255)` | NO | `-` | UNIQUE |
| `nip` | `varchar(255)` | YES | `NULL` | UNIQUE |
| `asal_instansi` | `varchar(255)` | YES | `NULL` | - |
| `role_id` | `char(36)` | NO | `-` | - |
| `is_active` | `tinyint(1)` | NO | `1` | - |
| `password` | `varchar(255)` | NO | `-` | - |
| `email_verified_at` | `timestamp` | YES | `NULL` | - |
| `remember_token` | `varchar(100)` | YES | `NULL` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |
| `updated_at` | `timestamp` | YES | `NULL` | - |

## 4. Tabel infrastruktur Laravel

### `cache`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `key` | `varchar(255)` | NO | `-` | PK |
| `value` | `mediumtext` | NO | `-` | - |
| `expiration` | `int` | NO | `-` | - |

### `cache_locks`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `key` | `varchar(255)` | NO | `-` | PK |
| `owner` | `varchar(255)` | NO | `-` | - |
| `expiration` | `int` | NO | `-` | - |

### `failed_jobs`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `bigint unsigned` | NO | `-` | PK, auto_increment |
| `uuid` | `varchar(255)` | NO | `-` | UNIQUE |
| `connection` | `text` | NO | `-` | - |
| `queue` | `text` | NO | `-` | - |
| `payload` | `longtext` | NO | `-` | - |
| `exception` | `longtext` | NO | `-` | - |
| `failed_at` | `timestamp` | NO | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED |

### `job_batches`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `varchar(255)` | NO | `-` | PK |
| `name` | `varchar(255)` | NO | `-` | - |
| `total_jobs` | `int` | NO | `-` | - |
| `pending_jobs` | `int` | NO | `-` | - |
| `failed_jobs` | `int` | NO | `-` | - |
| `failed_job_ids` | `longtext` | NO | `-` | - |
| `options` | `mediumtext` | YES | `NULL` | - |
| `cancelled_at` | `int` | YES | `NULL` | - |
| `created_at` | `int` | NO | `-` | - |
| `finished_at` | `int` | YES | `NULL` | - |

### `jobs`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `bigint unsigned` | NO | `-` | PK, auto_increment |
| `queue` | `varchar(255)` | NO | `-` | - |
| `payload` | `longtext` | NO | `-` | - |
| `attempts` | `tinyint unsigned` | NO | `-` | - |
| `reserved_at` | `int unsigned` | YES | `NULL` | - |
| `available_at` | `int unsigned` | NO | `-` | - |
| `created_at` | `int unsigned` | NO | `-` | - |

### `migrations`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `int unsigned` | NO | `-` | PK, auto_increment |
| `migration` | `varchar(255)` | NO | `-` | - |
| `batch` | `int` | NO | `-` | - |

### `password_reset_tokens`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `email` | `varchar(255)` | NO | `-` | PK |
| `token` | `varchar(255)` | NO | `-` | - |
| `created_at` | `timestamp` | YES | `NULL` | - |

### `sessions`

| Kolom | Tipe MySQL | Null? | Default | Constraint/atribut |
|---|---|:---:|---|---|
| `id` | `varchar(255)` | NO | `-` | PK |
| `user_id` | `char(36)` | YES | `NULL` | - |
| `ip_address` | `varchar(45)` | YES | `NULL` | - |
| `user_agent` | `text` | YES | `NULL` | - |
| `payload` | `longtext` | NO | `-` | - |
| `last_activity` | `int` | NO | `-` | - |

## 5. Perbandingan dengan ERD/dokumen lama

| Objek pada ERD lama | Kondisi aktual | Tindakan pada ERD |
|---|---|---|
| `pengajuans` | **Tidak ada.** Data pengajuan dan approval berada di `bimteks`. | Hapus entitas `pengajuans`; pindahkan atributnya ke `bimteks` dan gambarkan satu siklus status pada `bimteks`. |
| `bimtek_user` | **Tidak ada.** Digantikan dua pivot: `bimtek_panitias` dan `bimtek_pesertas`. | Pecah menjadi dua tabel. Tambahkan `fungsi_panitia` pada pivot panitia serta `status_verifikasi` dan `notified_at` pada pivot peserta. |
| `template_sertifikats` | **Tidak ada** di database aktif dan migrasi. | Hapus dari ERD aktual, kecuali ERD sengaja menunjukkan rancangan masa depan yang belum diimplementasikan. |
| `syarat_dokumens` | Ada sebagai master syarat per bimtek. | Tambahkan jika belum ada. |
| `dokumen_persyaratan_peserta` | Ada; PK komposit `(syarat_dokumen_id, user_id)` dan terkait ke pasangan bimtek-peserta. | Tambahkan serta gambarkan relasi ke `syarat_dokumens`, `bimtek_pesertas`, dan `users` (`verified_by`). |
| `sbm_masters` | Ada dan direferensikan `kebutuhan_anggarans.sbm_master_id`. | Tambahkan entitas dan relasi 1:N ke kebutuhan anggaran. |
| `bimtek_pemateris` | Ada; pemateri disimpan sebagai data non-akun. | Tambahkan entitas anak `bimteks`. Kolom `daftar_pemateri` (JSON) tetap ada, sehingga perlu dinyatakan sebagai data ringkasan/legacy jika tidak dihapus. |
| PIC | Ada sebagai `bimteks.pic_user_id`; tidak direpresentasikan oleh satu pivot khusus. | Gambarkan relasi `users 0..1 -- N bimteks` untuk PIC. |
| Fasilitas/logistik | Ada di `fasilitas_logistiks` dan terkait langsung ke `bimteks`. | Koreksi FK lama `pengajuan_id`; gunakan `bimtek_id`. |
| Anggaran | `kebutuhan_anggarans` terkait langsung ke `bimteks`, bukan `pengajuans`. | Koreksi FK; tambahkan `sbm_master_id`, `approved_by`, status/devisiasi SBM. |
| Presensi | Ada QR pada `sesi_absensis`; peserta presensi memiliki bukti online. | Tambahkan `qr_code`, `qr_generated_at`, `qr_expires_at`, dan `bukti_hadir_online_path`. |
| Fitur materi/tugas/sertifikat | Diatur oleh flag pada `bimteks`: `has_materi`, `has_tugas`, `has_sertifikat`. | Tambahkan tiga flag konfigurasi pada entitas `bimteks`. |

## 6. Catatan untuk penyusunan ERD laporan

1. Gunakan MySQL `bimtek_app` sebagai sumber kebenaran; jangan memakai file SQLite lokal untuk ERD produksi.
2. Tampilkan 18 tabel domain dalam ERD utama. Tabel infrastruktur Laravel dapat dicantumkan terpisah atau dilampirkan agar ERD bisnis tetap terbaca.
3. Gunakan UUID (`char(36)`) untuk mayoritas PK domain; pengecualian aktual adalah `bimtek_pemateris.id` dan tabel infrastruktur tertentu yang memakai `bigint` auto-increment.
4. Tabel pivot dan transaksi dengan pasangan peserta memakai PK komposit, bukan `id` tunggal.
5. Relasi penghapusan utama memakai `CASCADE`; referensi auditor/uploader/penilai menggunakan `SET NULL`; `users.role_id` memakai `RESTRICT` saat peran dihapus.
6. Dokumen perbandingan sebelumnya di `docs` perlu diperlakukan sebagai historis karena masih mencantumkan tabel yang tidak ada pada skema aktif.
