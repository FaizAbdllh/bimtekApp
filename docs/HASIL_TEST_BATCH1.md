# Hasil Test Batch 1 — Alur Birokrasi Pengajuan

Tanggal: 5 Desember 2026

## Ringkasan

- Commit test: `00e3b3e` — `test: batch 1 birokrasi (23 merah diketahui)`.
- Commit perbaikan: `d2ef48b` — `fix: daftar izin hapus/edit pengajuan, akses RT, resubmit pasca-revisi PPK`.
- Batch 1 setelah perbaikan: **257 test lulus, 0 gagal, 717 assertion**.
- Seluruh suite setelah perbaikan: **449 test lulus, 0 gagal, 1.251 assertion**.
- Tidak ada test lama di luar Batch 1 yang gagal.
- Matriks status memperoleh daftar status dari enum migration, bukan daftar yang diketik pada test.

## 1. Pemetaan KF-07 sampai KF-10

### KF-07 — Pengajuan dan Rencana Bimtek

| Route/aksi | Test yang menutup (file dan method) |
|---|---|
| `GET pengajuan.index` | `tests/Feature/PengajuanBureaucracyBatchOneTest.php::test_karakterisasi_pengajuan_index_pic_hanya_melihat_pengajuan_miliknya`; `test_karakterisasi_pengajuan_index_admin_it_melihat_semua_pengajuan`; `test_karakterisasi_pengajuan_index_global_role_melihat_pengajuan_lintas_pic`; `test_karakterisasi_pengajuan_index_menolak_role_di_luar_middleware` |
| `GET pengajuan.create` | `tests/Feature/PengajuanDraftTest.php::draft_buttons_bypass_native_browser_validation` |
| `POST pengajuan.store` | `PengajuanBureaucracyBatchOneTest::test_aturan_pengajuan_store_dapat_menyimpan_draft_dengan_field_minimal`; `test_aturan_pengajuan_store_submit_lengkap_membuat_diajukan_dengan_pic_login`; `test_aturan_pengajuan_store_menolak_input_invalid_di_server`; `test_aturan_pengajuan_store_menolak_urutan_tanggal_invalid`; `test_aturan_pengajuan_store_menyimpan_data_anak_anggaran_dan_fasilitas`; `test_aturan_pengajuan_store_mengabaikan_pic_user_id_dari_payload`; `test_aturan_pengajuan_store_menolak_aktor_tidak_berwenang` |
| `GET pengajuan.show` | `PengajuanDetailTest::detail_displays_kepala_approval_time`; `detail_displays_ppk_approval_time`; `PengajuanBureaucracyBatchOneTest::test_karakterisasi_pengajuan_show_menolak_pic_lain` |
| `GET pengajuan.edit` | `PengajuanDraftTest::draft_buttons_bypass_native_browser_validation` |
| `PUT/PATCH pengajuan.update` | `PengajuanBureaucracyBatchOneTest::test_aturan_pengajuan_update_submit_draft_mengajukan_dan_menyimpan_perubahan`; `test_aturan_pengajuan_update_submit_ulang_dari_perlu_revisi_menjadi_diajukan`; `test_aturan_pengajuan_update_save_draft_tetap_draft_dan_tidak_menduplikasi_data_anak`; `test_aturan_pengajuan_update_menolak_input_invalid_di_server`; `test_aturan_pengajuan_update_menolak_semua_status_non_editable`; `test_aturan_pengajuan_update_menolak_aktor_tidak_berwenang`; `PengajuanDraftTest::submitting_an_edited_draft_rejects_a_past_start_date` |
| `DELETE pengajuan.destroy` | `PengajuanBureaucracyBatchOneTest::test_aturan_pengajuan_destroy_mengizinkan_status_dan_aktor_yang_ditetapkan`; `test_aturan_pengajuan_destroy_menolak_aktor_tidak_berwenang`; `test_aturan_pengajuan_destroy_menolak_semua_status_non_deletable` |

### KF-08 — Persetujuan Kepala

| Route/aksi | Test yang menutup |
|---|---|
| `GET approval.kepala.index` | `tests/Feature/PengajuanBureaucracyBatchTwoTest.php::test_karakterisasi_kepala_index_menampilkan_hanya_antrean_kepala_dari_semua_pic`; `test_karakterisasi_kepala_index_menolak_role_selain_kepala` |
| `GET approval.kepala.show` | `tests/Feature/KepalaApprovalDisplayTest.php::kepala_detail_displays_approval_time` |
| `POST approval.kepala.approve` | `PengajuanBureaucracyBatchTwoTest::test_aturan_kepala_approve_menyimpan_status_catatan_dan_waktu`; `test_aturan_kepala_approve_menolak_catatan_di_atas_seribu_karakter`; `test_aturan_kepala_approve_menolak_status_selain_diajukan`; `test_aturan_kepala_approve_menolak_aktor_dan_admin_it` |
| `POST approval.kepala.reject` | `PengajuanBureaucracyBatchTwoTest::test_aturan_kepala_reject_menyimpan_ditolak_dan_catatan`; `test_aturan_kepala_reject_menolak_catatan_tidak_valid`; `test_aturan_kepala_reject_menolak_status_selain_diajukan`; `test_aturan_kepala_reject_menolak_aktor_dan_admin_it` |
| `POST approval.kepala.revisi` | `PengajuanBureaucracyBatchTwoTest::test_aturan_kepala_revisi_menyimpan_perlu_revisi_dan_catatan`; `test_aturan_kepala_revisi_menolak_catatan_tidak_valid`; `test_aturan_kepala_revisi_menolak_status_selain_diajukan`; `test_aturan_kepala_revisi_menolak_aktor_dan_admin_it` |

### KF-09 — Persetujuan PPK dan Validasi SBM

| Route/aksi | Test yang menutup |
|---|---|
| `GET approval.ppk.index` | `tests/Feature/PengajuanBureaucracyBatchTwoTest.php::test_karakterisasi_ppk_index_menampilkan_hanya_antrean_ppk_dari_semua_pic`; `test_karakterisasi_ppk_index_menolak_role_selain_ppk` |
| `GET approval.ppk.show` | `tests/Feature/PpkBudgetValidationDisplayTest.php::ppk_detail_displays_sbm_validation_for_each_budget_item`; `ppk_detail_displays_approval_time` |
| `POST approval.ppk.approve` | `PengajuanBureaucracyBatchTwoTest::test_aturan_ppk_approve_menyimpan_final_catatan_dan_waktu`; `test_aturan_ppk_approve_menolak_catatan_di_atas_seribu_karakter`; `test_aturan_ppk_approve_menolak_status_selain_disetujui_kepala`; `test_aturan_ppk_approve_menolak_aktor_dan_admin_it`; `test_aturan_alur_penuh_revisi_kepala_sampai_rt_mengubah_fasilitas` |
| `POST approval.ppk.reject` | `PengajuanBureaucracyBatchTwoTest::test_aturan_ppk_reject_menyimpan_ditolak_dan_catatan`; `test_aturan_ppk_reject_menolak_catatan_tidak_valid`; `test_aturan_ppk_reject_menolak_status_selain_disetujui_kepala`; `test_aturan_ppk_reject_menolak_aktor_dan_admin_it` |
| `POST approval.ppk.revisi` | `PengajuanBureaucracyBatchTwoTest::test_aturan_ppk_revisi_menyimpan_perlu_revisi_dan_catatan`; `test_aturan_ppk_revisi_menolak_catatan_tidak_valid`; `test_aturan_ppk_revisi_menolak_status_selain_disetujui_kepala`; `test_aturan_ppk_revisi_menolak_aktor_dan_admin_it` |
| Perilaku setelah final approval | `PengajuanBureaucracyBatchTwoTest::test_karakterisasi_debt_pic_membuka_bimtek_show_mengubah_disetujui_final_menjadi_persiapan` |

### KF-10 — Fasilitas dan Logistik RT

| Route/aksi | Test yang menutup |
|---|---|
| `GET rt.index` | `tests/Feature/PengajuanBureaucracyBatchThreeTest.php::test_aturan_rt_index_menampilkan_atau_menolak_setiap_status`; `test_karakterisasi_role_selain_rt_ditolak_pada_route` |
| `GET rt.show` | `PengajuanBureaucracyBatchThreeTest::test_aturan_rt_show_mengizinkan_hanya_status_yang_ditetapkan`; `test_karakterisasi_role_selain_rt_ditolak_pada_route` |
| `PATCH rt.update` | `PengajuanBureaucracyBatchThreeTest::test_aturan_rt_update_mengizinkan_hanya_status_yang_ditetapkan`; `test_aturan_rt_update_menghasilkan_status_pemenuhan_dan_menyimpan_catatan`; `test_aturan_rt_update_menolak_input_tidak_valid_dan_tidak_mengubah_db`; `test_karakterisasi_role_selain_rt_ditolak_pada_route` |
| Alur lintas KF-07–KF-10 | `PengajuanBureaucracyBatchThreeTest::test_aturan_alur_penuh_revisi_kepala_sampai_rt_mengubah_fasilitas` |

## 2. Lima Bug yang Ditemukan dan Diperbaiki

| # | Bug sebelum perbaikan | Bukti test dari `00e3b3e` | Perbaikan pada `d2ef48b` |
|---|---|---|---|
| 1 | `pengajuan.destroy` memakai daftar larangan parsial, sehingga PIC/Admin IT masih dapat menghapus `disetujui_kepala`, `disetujui_ppk`, `ditolak`, `dibatalkan`, `registrasi`, dan `persiapan_selesai`. | `test_aturan_pengajuan_destroy_menolak_semua_status_non_deletable`: 12 dataset merah (6 status × PIC/Admin IT). | Diubah menjadi daftar izin `draft_pic`, `diajukan`, `perlu_revisi` melalui `Bimtek::isPengajuanDeletable()`. |
| 2 | `pengajuan.update` menerima `diajukan`, mengubah judul/data lain, lalu mempertahankan status `diajukan`. | `test_aturan_pengajuan_update_menolak_semua_status_non_editable` dataset `diajukan`. | `edit` dan `update` memakai `Bimtek::isPengajuanEditable()`, hanya `draft_pic` dan `perlu_revisi`. |
| 3 | Resubmit dari `perlu_revisi` pasca-revisi PPK kembali menjadi `disetujui_kepala` karena masih ada `kepala_approved_at`. | `test_aturan_pengajuan_update_submit_ulang_dari_perlu_revisi_menjadi_diajukan` dataset `revisi-ppk`. | Status resubmit tidak lagi bergantung pada timestamp; `perlu_revisi` selalu menjadi `diajukan`. |
| 4 | `rt.index` tidak menampilkan `registrasi` dan `persiapan_selesai`. | `test_aturan_rt_index_menampilkan_atau_menolak_setiap_status` dataset dua status tersebut. | Query daftar dan query statistik memakai `Bimtek::RT_VIEWABLE_STATUSES`. |
| 5 | `rt.show` menerima `disetujui_kepala`, `disetujui_ppk`, dan `dibatalkan`; `rt.update` juga menerima `selesai`. | `test_aturan_rt_show_mengizinkan_hanya_status_yang_ditetapkan`; `test_aturan_rt_update_mengizinkan_hanya_status_yang_ditetapkan`. | Backend memakai helper daftar izin. UI form RT disembunyikan saat status tidak updatable. |

## 3. Utang Teknis yang Masih Ada

### 3.1 Perubahan status melalui GET

`BimtekController::show()` masih mengubah `disetujui_final` menjadi `persiapan` ketika PIC membuka route (`GET`). Ini dikunci oleh test:

`test_karakterisasi_debt_pic_membuka_bimtek_show_mengubah_disetujui_final_menjadi_persiapan`

Komentar test tetap memuat `// DEBT: perubahan status lewat GET`. Perilaku ini tidak diubah pada `d2ef48b`.

### 3.2 Metadata persetujuan Kepala tidak dikosongkan saat resubmit

Setelah resubmit dari revisi PPK:

- status kini menjadi `diajukan`;
- `kepala_approved_at` tetap terisi;
- `catatan_kepala` tetap terisi;
- `catatan_ppk` juga tetap terisi.

Perbaikan Batch 1 hanya memperbaiki status tujuan, bukan lifecycle metadata lama. Test tidak menetapkan harus reset atau dipertahankan; topik ini tetap TERBUKA.

### 3.3 Pesan galat RT

`RtController::show()` dan `update()` sekarang menolak berdasarkan daftar izin, tetapi pesannya masih berbunyi bahwa kegiatan “belum disetujui final”. Pesan itu menyesatkan untuk:

- `selesai`: show boleh, update tidak boleh karena lock final;
- `dibatalkan`: kedua akses ditolak karena pembatalan;
- status pra-approval: memang belum final.

### 3.4 Dashboard RT vs daftar RT

- `rt.index` memuat `disetujui_final`.
- Dashboard RT masih menghilangkan `disetujui_final` dari query statistik dan daftar kerja. Ini mempertahankan perilaku dashboard lama agar tidak berubah di luar lingkup Batch 1.

## 4. Pertanyaan TERBUKA

1. Apakah Admin IT boleh:
   - membuat pengajuan (`pengajuan.store`)?
   - mengubah pengajuan (`pengajuan.update`)?
   - membuka `approval.kepala.index`?
   - membuka `approval.ppk.index`?
   - mengakses `rt.index`, `rt.show`, dan `rt.update`?
2. Apa respons yang diinginkan untuk filter status/search tidak dikenal pada index pengajuan, approval Kepala/PPK, dan RT?
3. Apakah `save_draft` tetap menerima tanggal mulai di masa lalu atau tanggal selesai sebelum tanggal mulai, atau harus memvalidasi tanggal juga?
4. Setelah resubmit pasca-revisi PPK, apakah `kepala_approved_at`, `catatan_kepala`, dan `catatan_ppk` harus direset atau dipertahankan?

Perilaku kode saat ini pada akses Admin IT:

- store/update pengajuan: ditolak oleh request `authorize()` karena bukan Pegawai Internal;
- approval Kepala/PPK index: ditolak middleware role;
- route RT: ditolak middleware role.

Perilaku tersebut dicatat sebagai observasi, bukan keputusan bisnis.

## 5. Test KARAKTERISASI — Perlu Konfirmasi

Test berikut sengaja mengunci perilaku saat ini dan memuat `// PERLU KONFIRMASI`:

### `PengajuanBureaucracyBatchOneTest`

- PIC hanya melihat pengajuan miliknya pada `pengajuan.index`.
- Admin IT melihat pengajuan semua PIC.
- Kepala dan PPK melihat pengajuan lintas PIC.
- `Koordinator RT` dan `Peserta Eksternal` ditolak oleh middleware `pengajuan.index`.
- PIC lain ditolak saat membuka `pengajuan.show`.

### `PengajuanBureaucracyBatchTwoTest`

- `approval.kepala.index` hanya menerima role Kepala.
- Antrean Kepala lintas PIC berisi status `diajukan`, `disetujui_kepala`, `ditolak`, `perlu_revisi`.
- `approval.ppk.index` hanya menerima role PPK.
- Antrean PPK lintas PIC berisi `disetujui_kepala`, `disetujui_ppk`, `disetujui_final`.
- Kepala dapat approve/reject/revisi pengajuan milik PIC lain.
- PPK dapat approve/reject/revisi pengajuan milik PIC lain.
- GET detail Bimtek oleh PIC mengubah `disetujui_final` menjadi `persiapan` (sekitar `// DEBT`).

### `PengajuanBureaucracyBatchThreeTest`

- Kepala, PPK, dan Pegawai Internal ditolak pada `rt.index`, `rt.show`, dan `rt.update`.

