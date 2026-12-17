# Hasil Test Batch 2 — Tugas, Materi, dan Absensi

Tanggal dokumentasi: 9 Desember 2026

## 1. Ringkasan

- Commit bukti test merah: `61d6259` — `test: batch 2 tugas, materi, absensi (merah diketahui: daftar status izin, guard hapus, rotasi QR)`.
- Commit perbaikan: `6ef2512` — `fix: daftar status izin tugas/materi/absensi, guard hapus, aturan deadline, rotasi QR`.
- Hasil tiga file Batch 2 setelah perbaikan: **1.443 dataset lulus, 0 gagal, 2.657 assertion**.
- Rincian:
  - `Batch2TugasTest`: 489 dataset.
  - `Batch2MateriTest`: 321 dataset.
  - `Batch2AbsensiTest`: 633 dataset.
- Cakupan route:
  - Tugas: 13/13 route.
  - Materi: 8/8 route.
  - Absensi: 16/16 route.
- Matriks status berasal dari enum Bimtek pada migration, bukan daftar status yang dituliskan manual pada controller.

Helper bersama berada di `tests/Support/Batch2TestFactory.php`. Helper menyediakan aktor per role/konteks, dua Bimtek, status verifikasi peserta, task/submission/material/session/attendance, snapshot database/storage, dan helper penolakan yang tetap memeriksa bahwa data/storage tidak berubah.

## 2. Pemetaan Route Tugas (13)

File utama: `tests/Feature/Batch2TugasTest.php`.

| Route | Test yang menutup |
|---|---|
| `GET bimtek.tugas.index` | `test_aturan_akses_baca_tugas_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_tugas`; `test_karakterisasi_peserta_non_verified_boleh_baca_tanpa_syarat_verifikasi`; `test_karakterisasi_akses_baca_tugas_aktor_tidak_terkait`; `test_karakterisasi_toggle_tugas_false_menolak_semua_route_dan_tidak_berubah`; `test_aturan_tamu_di_semua_route_get_tugas_diarahkan_ke_login`; `test_aturan_peserta_tidak_melihat_nama_atau_nilai_peserta_lain` |
| `GET bimtek.tugas.create` | `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_karakterisasi_toggle_tugas_false_menolak_semua_route_dan_tidak_berubah`; `test_aturan_tamu_di_semua_route_get_tugas_diarahkan_ke_login` |
| `POST bimtek.tugas.store` | `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_aturan_validasi_store_tugas`; `test_karakterisasi_batas_tepat_deadline_saat_store_tugas` |
| `GET bimtek.tugas.show` | `test_aturan_akses_baca_tugas_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_tugas`; `test_karakterisasi_peserta_non_verified_boleh_baca_tanpa_syarat_verifikasi`; `test_aturan_peserta_tidak_melihat_nama_atau_nilai_peserta_lain`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `GET bimtek.tugas.edit` | `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_aturan_route_tugas_menolak_record_lintas_bimtek`; `test_aturan_tamu_di_semua_route_get_tugas_diarahkan_ke_login` |
| `PUT bimtek.tugas.update` | `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_aturan_d5_update_deadline_lampau_yang_tidak_berubah_dan_judul_boleh`; `test_aturan_d5_update_deadline_ke_masa_lalu_ditolak`; `test_aturan_d5_update_deadline_ke_masa_depan_diterima`; `test_aturan_update_instruksi_menghapus_file_lama`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `DELETE bimtek.tugas.destroy` | `test_aturan_d4_destroy_tugas_ditolak_bila_ada_pengumpulan`; `test_aturan_destroy_tanpa_pengumpulan_menghapus_semua_file_terkait`; `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `GET bimtek.tugas.preview-instruksi` | `test_aturan_akses_baca_tugas_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_tugas`; `test_aturan_route_tugas_menolak_record_lintas_bimtek`; `test_karakterisasi_toggle_tugas_false_menolak_semua_route_dan_tidak_berubah` |
| `GET bimtek.tugas.download-instruksi` | `test_aturan_akses_baca_tugas_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_tugas`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `POST bimtek.tugas.submit` | `test_aturan_submit_tugas_per_aktor_dan_varian_verifikasi`; `test_karakterisasi_peserta_non_verified_boleh_submit_tanpa_syarat_verifikasi`; `test_aturan_submit_tugas_hanya_saat_berlangsung`; `test_aturan_submit_tugas_menolak_duplikat_dan_tidak_mengganti_file`; `test_aturan_submit_tugas_menolak_deadline_dan_file_invalid`; `test_karakterisasi_batas_tepat_deadline_saat_submit_tugas`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `GET bimtek.tugas.preview-jawaban` | `test_aturan_akses_file_jawaban_tepat_403_untuk_aktor_terlarang`; `test_aturan_route_tugas_menolak_record_lintas_bimtek`; `test_karakterisasi_toggle_tugas_false_menolak_semua_route_dan_tidak_berubah` |
| `GET bimtek.tugas.download-jawaban` | `test_aturan_akses_file_jawaban_tepat_403_untuk_aktor_terlarang`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |
| `POST bimtek.tugas.grade` | `test_aturan_akses_kelola_dan_grade_tugas_per_aktor`; `test_aturan_matriks_status_kelola_dan_grade_tugas`; `test_aturan_grade_validasi_penilai_dan_submission_tidak_ada`; `test_aturan_route_tugas_menolak_record_lintas_bimtek` |

Tambahan tugas:

- Constraint unik database `(tugas_id,user_id)`: `test_aturan_constraint_unik_pengumpulan_tugas_di_database`.
- `has_tugas=false`: seluruh 13 route.
- Deadline memakai zona waktu dari `config('app.timezone')`.
- Semua penolakan mutasi membandingkan DB dan storage sebelum/sesudah.

## 3. Pemetaan Route Materi (8)

File utama: `tests/Feature/Batch2MateriTest.php`.

| Route | Test yang menutup |
|---|---|
| `GET bimtek.materi.index` | `test_aturan_akses_baca_materi_per_aktor_dan_varian_verifikasi`; `test_karakterisasi_peserta_non_verified_boleh_baca_materi_tanpa_syarat_verifikasi`; `test_karakterisasi_akses_baca_materi_aktor_tidak_terkait`; `test_aturan_matriks_status_baca_materi`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data`; `test_aturan_tamu_di_semua_route_get_materi_diarahkan_ke_login` |
| `GET bimtek.materi.create` | `test_aturan_akses_kelola_materi_per_aktor`; `test_aturan_matriks_status_kelola_materi`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data`; `test_aturan_tamu_di_semua_route_get_materi_diarahkan_ke_login` |
| `POST bimtek.materi.store` | `test_aturan_akses_kelola_materi_per_aktor`; `test_aturan_matriks_status_kelola_materi`; `test_aturan_validasi_store_materi`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data` |
| `GET bimtek.materi.edit` | `test_aturan_akses_kelola_materi_per_aktor`; `test_aturan_matriks_status_kelola_materi`; `test_aturan_route_materi_menolak_record_lintas_bimtek`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data`; `test_aturan_tamu_di_semua_route_get_materi_diarahkan_ke_login` |
| `PUT bimtek.materi.update` | `test_aturan_akses_kelola_materi_per_aktor`; `test_aturan_matriks_status_kelola_materi`; `test_aturan_update_materi_menghapus_file_lama_dan_menyimpan_file_baru`; `test_aturan_route_materi_menolak_record_lintas_bimtek`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data` |
| `DELETE bimtek.materi.destroy` | `test_aturan_akses_kelola_materi_per_aktor`; `test_aturan_matriks_status_kelola_materi`; `test_aturan_destroy_materi_menghapus_record_dan_file`; `test_aturan_route_materi_menolak_record_lintas_bimtek`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data` |
| `GET bimtek.materi.preview` | `test_aturan_akses_baca_materi_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_materi`; `test_aturan_route_materi_menolak_record_lintas_bimtek`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data` |
| `GET bimtek.materi.download` | `test_aturan_akses_baca_materi_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_materi`; `test_aturan_route_materi_menolak_record_lintas_bimtek`; `test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data` |

## 4. Pemetaan Route Absensi (16)

File utama: `tests/Feature/Batch2AbsensiTest.php`.

| Route | Test yang menutup |
|---|---|
| `GET bimtek.absensi.index` | `test_aturan_akses_baca_absensi_per_aktor_dan_varian_verifikasi`; `test_karakterisasi_peserta_non_verified_boleh_baca_absensi_tanpa_syarat_verifikasi`; `test_karakterisasi_baca_absensi_aktor_global_dan_non_panitia`; `test_aturan_matriks_status_baca_absensi` |
| `GET bimtek.absensi.create` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi` |
| `POST bimtek.absensi.store` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_tamu_mutasi_absensi_redirect_login_tanpa_perubahan` |
| `GET bimtek.absensi.rekap` | `test_aturan_akses_baca_absensi_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_absensi`; `test_aturan_rekap_lima_sesi_tiga_peserta_60_80_100` |
| `GET bimtek.absensi.show` | `test_aturan_akses_baca_absensi_per_aktor_dan_varian_verifikasi`; `test_aturan_matriks_status_baca_absensi`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `GET bimtek.absensi.edit` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `PUT bimtek.absensi.update` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_d8_rotasi_qr_saat_buka_ulang`; `test_aturan_d11_destroy_sesi_dengan_kehadiran_ditolak_tetapi_edit_boleh` |
| `DELETE bimtek.absensi.destroy` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_d11_destroy_sesi_dengan_kehadiran_ditolak_tetapi_edit_boleh`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `PATCH bimtek.absensi.toggle-status` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_d8_rotasi_qr_saat_buka_ulang` |
| `GET bimtek.absensi.qr` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_karakterisasi_qr_dan_scan_qr_ditolak_pada_mode_online`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `GET bimtek.absensi.scan-interface` | `test_aturan_akses_baca_absensi_per_aktor_dan_varian_verifikasi`; `test_karakterisasi_peserta_non_verified_boleh_baca_absensi_tanpa_syarat_verifikasi`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `POST bimtek.absensi.scan-qr` | `test_aturan_aktor_post_scan_qr`; `test_karakterisasi_peserta_non_verified_boleh_scan_tanpa_syarat_verifikasi`; `test_aturan_post_scan_qr_menolak_kondisi_invalid`; `test_aturan_matriks_status_post_scan_qr`; `test_karakterisasi_qr_dan_scan_qr_ditolak_pada_mode_online`; `test_aturan_d8_rotasi_qr_saat_buka_ulang` |
| `POST bimtek.absensi.hadir-online` | `test_aturan_hadir_online_validasi_file_dan_duplikat`; `test_aturan_hadir_online_hanya_saat_berlangsung_dan_mode_sesuai`; `test_aturan_aktor_hadir_online`; `test_karakterisasi_peserta_non_verified_boleh_hadir_online_tanpa_syarat_verifikasi`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `POST bimtek.absensi.tambah-kehadiran` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_d10_manual_hadir_boleh_saat_sesi_tertutup_dan_hanya_berlangsung`; `test_aturan_manual_hadir_menolak_duplikat_nonpeserta_dan_nonberlangsung`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `DELETE bimtek.absensi.delete-record` | `test_aturan_aktor_kelola_absensi`; `test_aturan_matriks_status_mutasi_absensi`; `test_aturan_d12_hapus_kehadiran_menghapus_file_bukti`; `test_karakterisasi_hapus_kehadiran_tanpa_record_atau_bukan_peserta_tidak_500`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |
| `GET bimtek.absensi.view-proof` | `test_aturan_d13_file_bukti_hanya_pemilik_pic_panitia`; `test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan` |

Tambahan absensi:

- Constraint unik `(sesi_absensi_id,user_id)`: `test_aturan_constraint_unik_absensi_di_database`.
- Rekap 5 sesi × 3 peserta dengan 60/80/100: `test_aturan_rekap_lima_sesi_tiga_peserta_60_80_100`.

## 5. Bug yang Ditemukan dan Diperbaiki

Commit bukti merah: `61d6259`. Commit perbaikan: `6ef2512`.

| # | Bug sebelum perbaikan | Bukti test | Perbaikan |
|---|---|---|---|
| 1 | Controller memakai deny-list `isLocked()`, sehingga kelola tugas/materi/absensi masih boleh pada enam status awal. | Matriks kelola Tugas, Materi, dan Absensi pada `draft_pic`, `diajukan`, `perlu_revisi`, `disetujui_kepala`, `disetujui_ppk`, `disetujui_final`. | `Bimtek::BATCH2_MANAGEABLE_STATUSES` hanya mengizinkan `persiapan`, `registrasi`, `persiapan_selesai`, `berlangsung`. |
| 2 | Submit tugas, scan QR, hadir online, dan tambah-kehadiran manual tidak semua memakai daftar `berlangsung` eksplisit. | Matriks submit/status dan `tambah-kehadiran` pada fase persiapan/registrasi/persiapan_selesai. | `Bimtek::BATCH2_RUNNING_ONLY_STATUSES` hanya berisi `berlangsung`; dipakai semua mutasi tersebut. |
| 3 | Tugas dapat dihapus walau sudah memiliki pengumpulan, sehingga jawaban dan file peserta ikut hilang. | `test_aturan_d4_destroy_tugas_ditolak_bila_ada_pengumpulan`. | `TugasController::destroy()` menolak bila relasi `pengumpulanTugas` ada. |
| 4 | Sesi absensi dapat dihapus walau sudah ada kehadiran. | `test_aturan_d11_destroy_sesi_dengan_kehadiran_ditolak_tetapi_edit_boleh`. | `AbsensiController::destroy()` menolak sesi yang memiliki `absensiPesertas`. |
| 5 | `TugasController::update()` menerima deadline baru di masa lalu karena hanya memakai validasi `date`. | `test_aturan_d5_update_deadline_ke_masa_lalu_ditolak`. | Deadline baru dibandangkan setelah `startOfMinute`; hanya deadline yang berubah wajib berada di masa depan. |
| 6 | Edit tugas dengan deadline lama yang sama gagal/tidak memiliki aturan changed-only yang konsisten. | `test_aturan_d5_update_deadline_lampau_yang_tidak_berubah_dan_judul_boleh`. | Deadline lama dan baru dinormalisasi ke menit; nilai sama tetap diperbolehkan meski sudah lewat. |
| 7 | Membuka sesi lewat `PUT` tidak merotasi QR, sedangkan toggle-status merotasi. | `test_aturan_d8_rotasi_qr_saat_buka_ulang` dataset update. | Transisi `ditutup -> terbuka` pada update memanggil `generateQrCode()`. |
| 8 | Materi masih bisa dibaca pada `dibatalkan`. | `test_aturan_matriks_status_baca_materi` dataset `dibatalkan` untuk index/preview/download. | `ensureMaterialsEnabled()` menolak status `dibatalkan`. |

Setelah `6ef2512`, tiga file Batch 2 berakhir pada **1.443 lulus dan 0 gagal**.

## 6. Test KARAKTERISASI

Test berikut mengunci perilaku saat ini dengan komentar `// PERLU KONFIRMASI`:

### Tugas

- Peserta `invited/pending/rejected` tetap boleh baca dan submit bila Bimtek tidak mensyaratkan verifikasi.
- Admin IT, Kepala, PPK, dan Pegawai Internal tidak terkait mendapat 403 pada baca tugas.
- `has_tugas=false` menolak seluruh route tugas tanpa perubahan.
- Deadline tepat sekarang:
  - store ditolak karena `after:now`;
  - submit diterima bila belum dianggap lewat.

### Materi

- Peserta `invited/pending/rejected` boleh membaca bila Bimtek tidak mensyaratkan verifikasi.
- Admin IT, Kepala, PPK, dan Pegawai Internal tidak terkait mendapat 403 pada baca materi.

### Absensi

- Peserta `invited/pending/rejected` boleh baca, scan, dan hadir-online bila verifikasi dimatikan.
- Admin IT, Kepala, PPK, dan Pegawai Internal tidak terkait mendapat 403 pada baca index/show/rekap.
- QR dan scan-QR pada mode online ditolak.
- Hapus kehadiran untuk user tanpa record atau bukan peserta tidak menghasilkan 500 dan tidak mengubah data.
- GET scan-interface hanya untuk peserta Bimtek.

## 7. TERBUKA

Item berikut sengaja tidak diberi assertion:

### Tugas

- Baca oleh aktor berwenang pada status `draft_pic`, `diajukan`, `perlu_revisi`, `disetujui_kepala`, `disetujui_ppk`, `disetujui_final`, dan `ditolak`.
- Dampak penghapusan tugas setelah `persiapan_selesai` terhadap prasyarat penyelesaian persiapan.

### Materi

- Baca oleh aktor berwenang pada tujuh status awal tersebut.
- Dampak penghapusan materi setelah `persiapan_selesai` terhadap prasyarat penyelesaian persiapan.

### Absensi

- GET scan-interface saat sesi tertutup.
- Baca index/show/rekap oleh aktor berwenang pada tujuh status awal.
- Nilai dan penggunaan `qr_expires_at`; Batch 2 mengunci keputusan bahwa masa berlaku ditentukan oleh sesi terbuka dan rotasi token, bukan TTL.

