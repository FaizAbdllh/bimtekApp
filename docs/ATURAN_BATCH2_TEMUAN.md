# Aturan dan Temuan Batch 2 — Tugas, Materi, dan Absensi

Dokumen ini hanya berdasarkan penelusuran kode. Dokumen tidak menyatakan aturan baru; aspek yang tidak ditentukan oleh dokumen/kode ditempatkan pada “Pertanyaan keputusan untuk pemilik sistem”.

## Sumber utama dan legenda

- Route: `routes/web.php:162-202`; seluruh route modul berada di dalam middleware `auth` dan `CheckVerifiedPeserta`.
- Middleware verifikasi: `app/Http/Middleware/CheckVerifiedPeserta.php:14-74`.
- Status kunci umum: `Bimtek::isLocked()` menolak `ditolak`, `selesai`, `dibatalkan` (`app/Models/Bimtek.php:304-306`).
- `isRunning()` hanya benar pada `berlangsung` (`app/Models/Bimtek.php:296-298`).

Legenda:

- **Peserta terverifikasi**: middleware hanya membatasi role `Peserta Eksternal` bila `butuh_verifikasi_dokumen=true`; status lain selain `verified` diarahkan keluar. Admin, Kepala, PPK, PIC/Panitia, dan role lain melewati branch tersebut (`CheckVerifiedPeserta.php:25-72`).
- **Baca umum Bimtek** untuk tugas/materi: Admin IT, Kepala, PPK; PIC; Panitia; Peserta Bimtek.
- **Kelola**: PIC atau Panitia Bimtek.
- **⚠ LARANGAN**: backend memakai deny-list/`isLocked()`, bukan daftar status positif.

## 1. Tugas

Cakupan tabel: seluruh 13 route tugas, termasuk 8 route yang sebelumnya tidak tersentuh dan jalur normal submit.

### Tabel route tugas

| Route | Role yang diizinkan | Status Bimtek yang diizinkan | Prasyarat lain | Validasi input | Efek samping | Pembatasan UI | Selisih UI vs backend |
|---|---|---|---|---|---|---|---|
| `GET bimtek.tugas.index` — `TugasController@index:21` | Baca umum Bimtek; middleware verifikasi untuk Peserta Eksternal | Semua selain `dibatalkan` (`ensureHasTugas`); tidak ada allow-list positif | `has_tugas=true` | — | Baca tugas dan submission milik user | Tab tersembunyi bila `has_tugas=false` atau `dibatalkan`; tombol buat/edit hanya `canModify` | Selaras untuk toggle/lock; status tidak dibatasi pada fase belajar |
| `GET bimtek.tugas.create` — `@create:62` | Kelola | **⚠ LARANGAN:** semua selain `ditolak`, `selesai`, `dibatalkan` | `has_tugas=true` | — | Tidak ada | Tombol create hanya `canModify` | Tidak meminta status `berlangsung`; fase birokrasi lain dapat memanggil route langsung |
| `POST bimtek.tugas.store` — `@store:73` | Kelola | **⚠ LARANGAN:** sama seperti create | `has_tugas=true` | `judul` required max 255; `deskripsi` nullable; `deadline` required, tanggal, `after:now`; file instruksi opsional, MIME daftar, 20 MB | Insert `tugas`; upload instruksi ke storage `tugas/bimtek-{id}` | Form create | Backend mengecek lock, UI juga disembunyikan |
| `GET bimtek.tugas.show` — `@show:113` | Baca umum; submission lengkap hanya dimuat untuk PIC/Panitia di UI | Semua selain `dibatalkan` | `has_tugas=true`, tugas milik Bimtek | — | Baca tugas, semua submission, dan daftar peserta | Form submit hanya tampil untuk peserta, `status=berlangsung`, sebelum deadline, dan belum submit; tabel submission untuk kelola | Backend submit tidak mensyaratkan `status=berlangsung`; UI lebih ketat |
| `GET bimtek.tugas.edit` — `@edit:142` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_tugas=true`, tugas milik Bimtek | — | Tidak ada | Tombol edit hanya `canModify` | Tidak ada cek bahwa tugas sudah memiliki submission |
| `PUT bimtek.tugas.update` — `@update:154` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_tugas=true`, tugas milik Bimtek | Judul, deskripsi, deadline tanggal (tanpa `after:now`), file MIME/20 MB | Update `tugas`; file baru mengganti file lama dan file lama **dihapus** dari storage | Form edit selalu tersedia selama Bimtek unlocked | Dapat mengubah tugas dan deadline setelah ada pengumpulan; UI tidak mencegah |
| `DELETE bimtek.tugas.destroy` — `@destroy:192` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_tugas=true`, tugas milik Bimtek | — | Hapus tugas, file instruksi, file setiap jawaban; record submission ikut cascade DB | Tombol hapus ada pada form edit selama unlocked; konfirmasi menyebut file jawaban | Backend/UI tidak mencegah penghapusan meski sudah ada submission |
| `GET .../preview-instruksi` — `@previewInstruksi:238` | Baca umum | Semua selain `dibatalkan` | `has_tugas=true`, tugas milik Bimtek, file ada | — | Tidak mengubah; PDF inline, Office diarahkan ke Google Viewer, format lain diteruskan ke download | Link tampil bila file ada | Office viewer bergantung URL publik; akses authorization terjadi sebelum redirect |
| `GET .../download-instruksi` — `@downloadInstruksi:220` | Baca umum | Semua selain `dibatalkan` | `has_tugas=true`, tugas milik Bimtek, file ada | — | Download storage | Link tampil bila file ada | Selaras |
| `POST bimtek.tugas.submit` — `@submit:274` | Hanya peserta Bimtek; middleware verifikasi untuk Peserta Eksternal | **⚠ LARANGAN:** semua selain locked; tidak wajib `berlangsung` | Belum pernah submit; deadline belum lewat; `has_tugas=true`; tugas milik Bimtek | `file_jawaban` required, MIME daftar, 20 MB | Upload jawaban; `updateOrInsert` baris `pengumpulan_tugas` | UI hanya menampilkan form jika status `berlangsung`, belum submit, dan deadline belum lewat | **Selisih penting:** direct POST backend dapat submit dari `draft_pic`, `diajukan`, `disetujui_*`, `persiapan`, `registrasi`, `persiapan_selesai` selama tidak locked |
| `GET .../pengumpulan/{user}/preview` — `@previewJawaban:367` | Pemilik jawaban atau PIC/Panitia | Semua selain `dibatalkan` | Submission untuk tugas/user ada; file ada | — | Tidak mengubah; membaca file jawaban | Link milik sendiri untuk peserta; manager melihat semua submission | Admin/Kepala/PPK dapat masuk show tetapi tetap tidak dapat melihat file orang lain karena `canView` hanya manager/pemilik |
| `GET .../pengumpulan/{user}/download` — `@downloadJawaban:337` | Pemilik jawaban atau PIC/Panitia | Semua selain `dibatalkan` | Sama seperti preview | — | Download file jawaban | Sama seperti preview | Peserta lain mendapat 403; manager memang boleh data milik peserta |
| `POST .../pengumpulan/{user}/grade` — `@grade:414` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Submission `(tugas,user)` harus ada | `nilai` required integer 0–100; feedback max 1000 | Mengubah `nilai`, `feedback`, `user_id_penilai` milik peserta lain | Tombol nilai hanya `canModify` | Route secara sadar mengubah data milik pengguna lain; tidak memeriksa ulang `bimtek_id` pada submission, hanya pasangan tugas/user |

### Temuan tugas

- **Jawaban dikirim ulang:** tidak boleh. Controller memeriksa submission existing dan berhenti sebelum upload (`TugasController.php:291-300`).
- **Deadline di backend:** ya, pada submit memakai `Tugas::isDeadlinePassed()` (`TugasController.php:302-305`; `app/Models/Tugas.php:39-42`).
- **Update/delete setelah ada submission:** boleh. Tidak ada pengecekan `pengumpulanTugas()->exists()` pada update/destroy (`TugasController.php:154-211`).
- **Akses file jawaban peserta lain:** peserta lain 403; PIC/Panitia boleh; Admin/Kepala/PPK tidak otomatis boleh karena `canView` tidak mencakup global read role (`TugasController.php:345-354`, `375-384`).
- **File lama:** update mengganti instruksi dan menghapus path lama; destroy menghapus instruksi dan semua file jawaban (`TugasController.php:170-177`, `198-207`).

## 2. Materi

Cakupan tabel: seluruh 8 route materi.

### Tabel route materi

| Route | Role yang diizinkan | Status Bimtek yang diizinkan | Prasyarat lain | Validasi input | Efek samping | Pembatasan UI | Selisih UI vs backend |
|---|---|---|---|---|---|---|---|
| `GET bimtek.materi.index` — `MateriController@index:18` | Baca umum Bimtek; middleware verifikasi | Semua status | `has_materi=true` | — | Baca record materi | Tab materi disembunyikan bila toggle false | Toggle hanya 403 akses backend, tidak menghapus record/file; status termasuk `dibatalkan` tetap dapat dibaca jika URL langsung |
| `GET bimtek.materi.create` — `@create:50` | Kelola | **⚠ LARANGAN:** semua selain `ditolak`, `selesai`, `dibatalkan` | `has_materi=true` | — | Tidak ada | Tombol tambah hanya `canManage`; `canManage` false saat locked | Deny-list, bukan daftar fase positif |
| `POST bimtek.materi.store` — `@store:66` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_materi=true` | `judul` required max 255; `tipe` materi/panduan; `file` required, MIME daftar, 20 MB, `bail` | Insert `materi`; upload storage `materi/bimtek-{id}` | Form create | Backend dan UI sama pada role/lock |
| `GET bimtek.materi.edit` — `@edit:102` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_materi=true`, materi milik Bimtek | — | Tidak ada | Tombol edit hanya `canManage` | Tidak ada pembatasan tambahan |
| `PUT bimtek.materi.update` — `@update:119` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_materi=true`, materi milik Bimtek | Judul; tipe; file opsional, MIME/20 MB | Update record; jika file baru ada, file lama **dihapus** sebelum file baru disimpan | Form edit | Selaras; kegagalan penyimpanan file baru dapat terjadi setelah file lama dihapus |
| `DELETE bimtek.materi.destroy` — `@destroy:156` | Kelola | **⚠ LARANGAN:** semua selain locked | `has_materi=true`, materi milik Bimtek | — | File di storage **dihapus**, lalu record `materi` dihapus | Tombol hapus hanya `canManage` | Jika modul dinonaktifkan, direct delete malah 403 walau UI/tab hilang |
| `GET bimtek.materi.preview` — `@preview:193` | Baca umum | Semua status | `has_materi=true`, materi milik Bimtek, file ada | — | PDF inline; Office ke Google Viewer; ZIP/RAR diteruskan download | Preview hanya untuk ekstensi Office/PDF | Selaras; auth dijalankan sebelum external viewer redirect |
| `GET bimtek.materi.download` — `@download:177` | Baca umum | Semua status | `has_materi=true`, materi milik Bimtek, file ada | — | Download file | Tombol unduh selalu ada | Selaras |

### Efek toggle materi

`BimtekController::toggleMateri()` hanya mengubah `has_materi` dan hanya boleh pada `persiapan`/`registrasi` (`app/Http/Controllers/BimtekController.php:689-705`). View peserta/PIC menyembunyikan tab. `MateriController::ensureMaterialsEnabled()` menolak semua route materi dengan 403 saat false (`MateriController.php:302-307`).

Toggle tidak menghapus record atau file materi yang sudah ada.

Catatan runtime: saat `isPeserta=true` dan `butuh_verifikasi_dokumen=true`, `MateriController@index` mencari pivot melalui `$bimtek->users()` (`MateriController.php:28-32`). `Bimtek` tidak mendefinisikan relasi `users()`; ini berpotensi menghasilkan error untuk peserta eksternal yang sudah melewati middleware verifikasi. Kode tugas memakai relasi `peserta()` untuk kebutuhan yang setara (`TugasController.php:30-37`).

## 3. Absensi

Cakupan tabel: seluruh 16 route absensi, termasuk 10 route yang sebelumnya tidak tersentuh dan jalur normal `scan-qr`.

### Tabel route absensi

| Route | Role yang diizinkan | Status Bimtek yang diizinkan | Prasyarat lain | Validasi input | Efek samping | Pembatasan UI | Selisih UI vs backend |
|---|---|---|---|---|---|---|---|
| `GET bimtek.absensi.index` — `AbsensiController@index:20` | Admin/Kepala/PPK; PIC; Panitia; Peserta; middleware verifikasi | Semua selain `dibatalkan` (`ensureAttendanceAvailable`) | — | — | Baca sesi dan ringkasan kehadiran | Tab disembunyikan saat dibatalkan; scan link hanya peserta, sesi terbuka, belum hadir, dan mode sesuai | UI tidak memeriksa `status=berlangsung` pada link scan; backend POST scan memeriksa |
| `GET bimtek.absensi.create` — `@create:64` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | — | — | Tidak ada | Tombol hanya `canModify` | Dapat membuat sesi pada fase birokrasi awal |
| `POST bimtek.absensi.store` — `@store:74` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | — | Nama required max 255; status `terbuka/ditutup` | Insert `sesi_absensis`, user pembuka = actor | Form create | Tidak membatasi status Bimtek pada fase berlangsung |
| `GET bimtek.absensi.rekap` — `@rekap:485` | Sama seperti index | Semua selain `dibatalkan` | — | — | Baca agregasi peserta/sesi | Link rekap mengacu ke route read; tidak memiliki lock final | Selaras pada akses read |
| `GET bimtek.absensi.show` — `@show:101` | Sama seperti index | Semua selain `dibatalkan` | Sesi milik Bimtek | — | Baca sesi, semua kehadiran, peserta | Tombol kelola manual hanya `canModify` | Read tetap boleh setelah `selesai` karena hanya dibatalkan diblokir |
| `GET bimtek.absensi.edit` — `@edit:131` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek | — | Tidak ada | Link edit hanya `canModify` | Dapat mengubah sesi saat masih ada kehadiran; UI tidak menyembunyikan |
| `PUT bimtek.absensi.update` — `@update:145` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek | Nama; status terbuka/ditutup | Update sesi | Form edit | Tidak ada cek apakah sesi memiliki record kehadiran |
| `DELETE bimtek.absensi.destroy` — `@destroy:174` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek | — | DB cascade menghapus record kehadiran, tetapi bukti online di storage **tidak dihapus** | Tombol zona bahaya hanya `canModify`; pesan UI mengumumkan record hilang | **UI/DB/storage tidak konsisten:** file bukti dapat tertinggal orphan |
| `PATCH .../toggle-status` — `@toggleStatus:192` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek | Tidak ada body validation | Membuka/tutup sesi; saat buka menghasilkan QR baru | Tombol hanya `canModify` | Tidak mensyaratkan fase Bimtek `berlangsung` |
| `GET .../qr` — `@showQr:217` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek; mode bukan online; dapat membuat QR bila kosong | — | Jika kosong, update `qr_code`, waktu generate; `qr_expires_at=null` | Tombol hanya manager, mode bukan online | UI/backend tidak mensyaratkan sesi terbuka; QR dapat dibuat saat sesi ditutup, tetapi tidak valid sampai dibuka |
| `GET .../scan` (`scan-interface`) — `@scanInterface:239` | Hanya peserta Bimtek; middleware verifikasi | Semua selain `dibatalkan` | Sesi milik Bimtek | — | Baca halaman kamera/form online, menghitung `hasAttended` | Link peserta hanya saat sesi terbuka dan belum hadir; mode menentukan QR/online | Direct GET tidak memeriksa sesi terbuka, Bimtek berlangsung, atau mode |
| `POST .../scan` (`scan-qr`) — `@scanQr:263` | Hanya peserta | Hanya `berlangsung` (`isRunning`) | Bukan mode online; belum hadir; sesi milik Bimtek; QR cocok dan sesi terbuka | `qr_code` required string | Insert `absensi_pesertas` status hadir, user actor | Form tersedia hanya dari halaman scan/mode QR | Backend kuat pada POST; `qr_expires_at` tidak dipakai. “Kadaluarsa” berarti sesi ditutup |
| `POST .../hadir-online` — `@hadirOnline:318` | Hanya peserta | Hanya `berlangsung` | Mode online/hybrid; sesi terbuka; belum hadir; sesi milik Bimtek | Gambar required JPG/JPEG/PNG max 4 MB | Upload bukti ke `absensi-bukti-online`; insert attendance | Form UI hanya pada online/hybrid | Direct POST offline ditolak; duplikat dicegah sebelum file disimpan |
| `POST .../tambah-kehadiran` — `@tambahKehadiran:378` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | `user_id` adalah peserta Bimtek; sesi milik Bimtek; belum punya attendance | `user_id` required, exists users | Insert attendance milik `user_id` lain, status selalu `hadir` | Form manual selalu tampil jika `canModify` dan masih ada peserta belum hadir | **UI/backend sama:** tidak mensyaratkan sesi terbuka atau Bimtek berlangsung |
| `DELETE .../kehadiran/{user}` — `@hapusKehadiran:418` | PIC/Panitia | **⚠ LARANGAN:** semua selain locked | Sesi milik Bimtek; record boleh tidak ada | — | Menghapus kehadiran milik `userId`; jika ada bukti online, file storage **dihapus** | Tombol hanya untuk manager pada record yang ditampilkan | Mengubah data peserta lain; tidak memeriksa bahwa user saat ini peserta Bimtek |
| `GET .../bukti` — `@lihatBukti:445` | PIC/Panitia atau pemilik bukti | Semua selain `dibatalkan` | Sesi milik Bimtek; attendance dan bukti ada; pemilik harus peserta | — | Membaca inline file dari storage | Link hanya ditampilkan untuk manager/pemilik | Manager memang dapat membaca bukti peserta lain; peserta lain 403 |

### Jawaban pertanyaan absensi

- **QR kedaluwarsa/divalidasi?** Kode divalidasi persis-sama, dan harus cocok dengan nilai sesi serta sesi berstatus `terbuka`. Tidak ada TTL aktual; `qr_expires_at` selalu `null` saat generate dan tidak dibaca (`SesiAbsensi.php:63-108`).
- **Scan duplikat dicegah?** Ya, query `(sesi,user)` dicegah sebelum insert (`AbsensiController.php:291-299`).
- **Non-peserta bisa scan?** Tidak; `scanInterface` dan `scanQr` memeriksa keanggotaan Bimtek.
- **Manual mensyaratkan sesi terbuka?** Tidak; `tambahKehadiran()` tidak memanggil `isOpen()` dan tidak memeriksa `berlangsung` (`AbsensiController.php:378-415`).
- **Online ditolak pada mode offline?** Ya; hanya `online`/`hybrid` diterima (`AbsensiController.php:333-337`).
- **Sesi dapat diubah/dihapus saat ada kehadiran?** Ya. Tidak ada cek existing attendance. DB cascade menghapus record saat sesi dihapus; controller tidak membersihkan file bukti online saat destroy sesi (`AbsensiController.php:145-189`; migration `2024_01_01_000011_create_absensi_pesertas_table.php:14-25`).

## 4. Pola lintas modul yang perlu diuji

### 4.1 Backend memakai daftar LARANGAN, bukan IZIN

- `Bimtek::isLocked()` hanya melarang `ditolak`, `selesai`, `dibatalkan`.
- Hampir seluruh route mutasi tugas, materi, sesi, manual attendance, dan toggle memakai deny-list ini.
- Akibatnya fase `draft_pic`, `diajukan`, approval, `persiapan`, `registrasi`, dan `persiapan_selesai` dapat melewati mutasi tertentu, kecuali submit/scan yang menambah pengecekan lebih ketat.

### 4.2 UI menyembunyikan tetapi backend tidak memeriksa

- Submit tugas: UI hanya `berlangsung`; backend hanya menolak locked.
- Scan interface: UI hanya ketika sesi terbuka; GET backend dapat diakses saat ditutup/tidak berjalan.
- Form hadir online pada scan page bisa dirender saat direct GET pada status lain, tetapi POST tetap memeriksa running/open/mode.
- Tombol QR/edit/delete/toggle/attendance manual memakai `canModify`, yang mengikuti deny-list; tidak ada kesesuaian UI dengan fase belajar spesifik.

### 4.3 File dan storage

- Tugas update: file instruksi lama dihapus.
- Tugas destroy: instruksi dan semua jawaban dihapus.
- Materi update/destroy: file lama/target dihapus.
- Absensi delete-record: bukti file milik peserta dihapus.
- Absensi destroy session: record DB cascade, tetapi bukti file tidak dibersihkan → risiko orphan.
- Tugas submit: file baru ditulis; re-submit ditolak sebelum file kedua disimpan.

### 4.4 Operasi terhadap data pengguna lain

- Tugas grade: PIC/Panitia mengubah nilai/feedback peserta.
- Tugas destroy: manager menghapus file jawaban seluruh peserta.
- Absensi tambah manual: manager membuat record atas `user_id` peserta lain.
- Absensi delete-record: manager menghapus record/file peserta lain.
- Tugas preview/download jawaban dan Absensi lihat-bukti: PIC/Panitia dapat membaca file peserta lain; peserta lain tidak.

## 5. Pertanyaan keputusan untuk pemilik sistem

Setiap pertanyaan memerlukan keputusan eksplisit A/B; kode saat ini tidak dijadikan dasar untuk menebak aturan.

1. **Status pengelolaan tugas/materi/absensi**
   - **A.** Gunakan daftar status positif (fase pelaksanaan tertentu), konsekuensi: request pada fase birokrasi awal ditolak konsisten dengan state machine.
   - **B.** Pertahankan semua status kecuali locked, konsekuensi: UI harus disebutkan sebagai kontrol kenyamanan, bukan batas backend.

2. **Submit tugas**
   - **A.** Backend hanya menerima saat `berlangsung`, konsekuensi: cocok dengan UI dan frasa “pengumpulan saat berlangsung”.
   - **B.** Izinkan semua status tidak locked, konsekuensi: UI harus membuka form pada lebih banyak fase.

3. **Kirim ulang jawaban**
   - **A.** Tetap satu submission final, konsekuensi: koreksi sebelum deadline tidak dapat dilakukan.
   - **B.** Izinkan overwrite sebelum deadline, konsekuensi: file lama harus dihapus, timestamps/nilai perlu kebijakan reset.

4. **Edit/delete tugas setelah ada pengumpulan**
   - **A.** Dilarang setelah submission pertama, konsekuensi: deadline/instruksi stabil dan file peserta terlindungi.
   - **B.** Diizinkan, konsekuensi: perubahan deadline/file dan cascading delete menjadi perilaku resmi.

5. **Deadline update tugas**
   - **A.** Deadline baru harus masih di masa depan, konsekuensi: tidak dapat dipindah ke masa lalu.
   - **B.** Boleh masa lalu, konsekuensi: manager dapat menutup pengumpulan secara langsung tanpa toggle khusus.

6. **Toggle materi saat false**
   - **A.** Record/file dipertahankan tapi akses diblokir, konsekuensi: mudah mengaktifkan kembali.
   - **B.** Hapus record/file saat dinonaktifkan, konsekuensi: aksi toggle menjadi destruktif dan perlu konfirmasi.

7. **Status baca tugas/materi/absensi pada `dibatalkan`/`selesai`**
   - **A.** Tetap read-only untuk arsip sesuai lock, konsekuensi: file/rekap lama bisa dibaca.
   - **B.** Sembunyikan seluruh modul, konsekuensi: riwayat peserta/Admin tidak tersedia dari endpoint modul.

8. **QR expiry**
   - **A.** Berlaku sampai waktu tertentu (`qr_expires_at`), konsekuensi: QR dirotasi dan kode lama otomatis tidak berlaku.
   - **B.** Berlaku sepanjang sesi terbuka, konsekuensi: dokumentasi harus menghapus istilah kadaluarsa berbasis waktu.

9. **GET halaman scan saat sesi tertutup**
   - **A.** Ditolak backend, konsekuensi: UI/direct URL konsisten dan kamera tidak dibuka.
   - **B.** Tetap boleh dibaca, konsekuensi: validasi final hanya terjadi saat POST.

10. **Kehadiran manual saat sesi ditutup**
    - **A.** Wajib sesi terbuka, konsekuensi: force-presence hanya mengikuti jendela presensi.
    - **B.** Boleh saat ditutup, konsekuensi: panitia dapat koreksi/rekonsiliasi setelah sesi.

11. **Edit/delete sesi yang sudah memiliki kehadiran**
    - **A.** Dilarang atau diperingatkan, konsekuensi: integritas audit lebih kuat.
    - **B.** Diizinkan, konsekuensi: record dapat berubah/hilang; cleanup storage harus diwajibkan.

12. **Destroy sesi dan bukti online**
    - **A.** Hapus record dan semua file storage, konsekuensi: tidak ada orphan file.
    - **B.** Pertahankan file untuk arsip sementara record hilang, konsekuensi: butuh lokasi/retensi dan indeks arsip terpisah.

13. **Pembacaan file jawaban peserta oleh global role**
    - **A.** Admin/Kepala/PPK boleh membaca semua file setelah boleh membuka modul, konsekuensi: periksa kembali kebutuhan audit/privasi.
    - **B.** Hanya PIC/Panitia/pemilik, konsekuensi: perilaku saat ini dijadikan aturan resmi.

14. **Perubahan data peserta oleh Panitia**
    - **A.** PIC/Panitia boleh manual attendance, hapus record, dan grade, konsekuensi: diperlukan audit actor/timestamp untuk semua perubahan.
    - **B.** Batasi ke role/fungsi panitia tertentu, konsekuensi: model relasi `fungsi_panitia` harus masuk otorisasi.

