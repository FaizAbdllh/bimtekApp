# Cakupan Route Akhir

Tanggal analisis: 9 Desember 2026

## 1. Metode

- Route inventory diambil dari `php artisan route:list --json`.
- Inventory menghasilkan **142 route efektif**, mengikuti cara hitung baseline: kombinasi `GET|HEAD` dihitung sebagai satu entry route.
- Test dianggap menyentuh route bila test mengirim request ke route tersebut melalui named route, URL, atau helper request test.
- Penyusunan URL untuk redirect/action/form saja tidak dihitung.
- Baseline berasal dari `docs/BASELINE_COVERAGE.md`, yang mencatat **66 route tersentuh dari 142**.
- Analisis akhir menggabungkan:
  - route baseline yang tetap ada;
  - named route yang dipanggil oleh test saat ini;
  - helper dispatch Batch 2 untuk Tugas/Materi/Absensi;
  - request langsung ke route tanpa nama.

## 2. Ringkasan per Modul

| Modul | Jumlah route | Tersentuh baseline | Tersentuh sekarang | Selisih |
|---|---:|---:|---:|---:|
| Admin IT | 13 | 0 | 0 | 0 |
| Auth (`login`, password, register, logout, email) | 13 | 13 | 13 | 0 |
| Bimtek / operasi kelas | 80 | 42 | 67 | +25 |
| Dashboard | 1 | 1 | 1 | 0 |
| Framework health (`/up`) | 1 | 0 | 0 | 0 |
| Kepala | 5 | 1 | 5 | +4 |
| Laporan | 8 | 0 | 0 | 0 |
| Pengajuan | 7 | 4 | 7 | +3 |
| Template peserta | 1 | 0 | 1 | +1 |
| PPK | 5 | 1 | 5 | +4 |
| Profile | 3 | 3 | 3 | 0 |
| Root `/` | 1 | 1 | 1 | 0 |
| RT | 3 | 0 | 3 | +3 |
| Storage route lokal | 1 | 0 | 0 | 0 |
| **Total** | **142** | **66** | **106** | **+40** |

Persentase estimasi:

- Baseline: **46,5%** route tersentuh.
- Akhir: **74,6%** route tersentuh.
- Route masih tidak tersentuh: **36**.

## 3. Perubahan Cakupan Batch 1 dan Batch 2

Peningkatan utama datang dari:

- Batch 1: pengajuan, approval Kepala/PPK, RT, dan seluruh jalur birokrasi.
- Batch 2: seluruh 37 route Tugas, Materi, dan Absensi.
- Template impor peserta.

Status modul Batch 2:

| Modul | Total | Baseline | Akhir |
|---|---:|---:|---:|
| Tugas | 13 | 5 | 13 |
| Materi | 8 | 2 | 8 |
| Absensi | 16 | 6 | 16 |

## 4. Route yang Masih Tidak Tersentuh

### Admin IT (13)

| Method | Route | Nama |
|---|---|---|
| GET | `/admin/log-sistem` | `admin.log-sistem.index` |
| POST | `/admin/log-sistem/clear-all` | `admin.log-sistem.clear-all` |
| GET | `/admin/log-sistem/export` | `admin.log-sistem.export` |
| GET | `/admin/log-sistem/{logSistem}` | `admin.log-sistem.show` |
| DELETE | `/admin/log-sistem/{logSistem}` | `admin.log-sistem.destroy` |
| GET | `/admin/users` | `admin.users.index` |
| POST | `/admin/users` | `admin.users.store` |
| GET | `/admin/users/create` | `admin.users.create` |
| GET | `/admin/users/{user}` | `admin.users.show` |
| PUT/PATCH | `/admin/users/{user}` | `admin.users.update` |
| DELETE | `/admin/users/{user}` | `admin.users.destroy` |
| GET | `/admin/users/{user}/edit` | `admin.users.edit` |
| PATCH | `/admin/users/{user}/reset-password` | `admin.users.reset-password` |

### Bimtek / operasi kelas (13)

| Method | Route | Nama |
|---|---|---|
| GET | `/bimtek` | `bimtek.index` |
| GET | `/bimtek/{bimtek}/activation-tokens/export` | `bimtek.activation-tokens.export` |
| POST | `/bimtek/{bimtek}/assign-panitia` | `bimtek.assign-panitia` |
| GET | `/bimtek/{bimtek}/edit` | `bimtek.edit` |
| DELETE | `/bimtek/{bimtek}/peserta` | `bimtek.peserta.bulk-destroy` |
| GET | `/bimtek/{bimtek}/peserta/export` | `bimtek.peserta.export` |
| GET | `/bimtek/{bimtek}/peserta/list` | `bimtek.show.peserta` |
| DELETE | `/bimtek/{bimtek}/peserta/{user}` | `bimtek.peserta.destroy` |
| PATCH | `/bimtek/{bimtek}/peserta/{user}/change-role` | `bimtek.peserta.change-role` |
| DELETE | `/bimtek/{bimtek}/remove-pemateri/{pemateri}` | `bimtek.remove-pemateri` |
| POST | `/bimtek/{bimtek}/remove-peserta/{user}` | `bimtek.remove-peserta` |
| GET | `/bimtek/{bimtek}/sertifikat/{user}/download` | `bimtek.sertifikat.download` |
| PATCH | `/bimtek/{bimtek}/toggle-tugas` | `bimtek.toggle-tugas` |

### Laporan (8)

| Method | Route | Nama |
|---|---|---|
| GET | `/laporan` | `laporan.index` |
| POST | `/laporan/daftar-bimtek` | `laporan.daftar-bimtek` |
| GET | `/laporan/export-absensi-excel` | `laporan.export-absensi-excel` |
| GET | `/laporan/export-peserta-excel` | `laporan.export-peserta-excel` |
| POST | `/laporan/laporan-kegiatan` | `laporan.laporan-kegiatan` |
| POST | `/laporan/rekap-absensi` | `laporan.rekap-absensi` |
| POST | `/laporan/rekap-nilai` | `laporan.rekap-nilai` |
| POST | `/laporan/rekap-peserta` | `laporan.rekap-peserta` |

### Framework/storage (2)

| Method | Route | Nama |
|---|---|---|
| GET | `/storage/{path}` | `storage.local` |
| GET | `/up` | — |

## 5. Prioritas Penutupan Coverage

1. Modul **Admin IT**: seluruh 13 route belum tersentuh.
2. Modul **Laporan/PDF/CSV**: seluruh 8 route belum tersentuh.
3. Operasi peserta Bimtek: hapus massal, hapus satu, ubah role, dan ekspor.
4. Manajemen Bimtek umum: daftar, edit, assign/remove panitia, activation token, toggle tugas.
5. Download sertifikat.
6. Route framework/storage.

## 6. Catatan

- Route Batch 2 Tugas, Materi, dan Absensi kini seluruhnya tersentuh.
- Route tidak tersentuh bukan berarti tidak memiliki test layanan/model; artinya tidak ditemukan request HTTP route dari test.
- Tidak ada perubahan kode/test yang dilakukan dalam penyusunan dokumen ini.

