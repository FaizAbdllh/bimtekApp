# Inventaris Fungsional Sistem dan Cakupan Pengujian

> Disusun pada 3 Desember 2026 berdasarkan route Laravel aktual, method controller, middleware, model state machine, skenario black-box, dan suite test otomatis.

## 1. Kesimpulan

Sistem mempunyai **142 route efektif**, termasuk route framework dan route dengan metode `HEAD`. Route tersebut telah dirangkum menjadi **20 kelompok kebutuhan fungsional utama**.

Status pengujian saat dokumen ini dibuat:

- **Test otomatis:** 192 test lulus, 534 assertion, durasi 32,73 detik.
- **Black-box:** lembar uji tersedia untuk rencana 29 skenario utama, dari BB-01 sampai BB-29, termasuk beberapa varian.
- **Catatan penting:** seluruh test otomatis lulus tidak berarti seluruh fungsi telah diuji. Beberapa modul memiliki route dan logika controller, tetapi belum memiliki test otomatis langsung.
- Fungsi yang cakupan otomatisnya paling kuat: state machine Bimtek, verifikasi dokumen, undangan, akses peserta, kelayakan sertifikat, dan penguncian kegiatan.
- Fungsi yang paling memerlukan penambahan test: administrasi pengguna dan log, aksi approval Kepala/PPK, Koordinator RT, CRUD utama materi/tugas/absensi, serta laporan dan ekspor.

## 2. Aktor Sistem

| Aktor | Bentuk | Tanggung jawab |
|---|---|---|
| Admin IT | Role global | Kelola pengguna, reset password, lihat/ekspor/hapus log, baca pengajuan dan laporan lintas Bimtek |
| Kepala | Role global | Meninjau dan memutuskan pengajuan tahap 1 |
| PPK | Role global | Memvalidasi anggaran/pengajuan tahap 2 dan memberikan persetujuan final |
| Koordinator RT | Role global | Mengelola kebutuhan fasilitas dan status pemenuhan logistik |
| Pegawai Internal | Role global | Membuat dan memperbaiki pengajuan; dapat menjadi PIC, panitia, atau peserta |
| PIC | Peran kontekstual Bimtek | Mengelola persiapan dan pelaksanaan kegiatan tertentu |
| Panitia | Peran kontekstual Bimtek | Mengelola operasional pembelajaran, peserta, absensi, dokumen, tugas, dan sertifikat |
| Peserta Internal | Peran kontekstual Bimtek | Mengikuti materi, tugas, absensi, dan sertifikat |
| Peserta Eksternal | Role global + peran kontekstual | Mendaftar lewat undangan, mengunggah dokumen, dan mengikuti kegiatan |

## 3. Inventaris Fungsional

### KF-01 — Halaman Publik dan Pendaftaran

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Membuka halaman publik | Umum | Halaman awal dapat dibuka |
| Membuka tautan undangan Bimtek | Umum | Sistem memvalidasi kode, status registrasi, jenis kegiatan, dan batas pendaftaran |
| Mendaftarkan akun peserta eksternal | Umum | Akun baru dibuat dan dikaitkan ke Bimtek |
| Mencegah akun lama ditimpa | Umum | Data akun yang sudah ada tidak diubah ketika memakai tautan undangan |
| Bergabung menggunakan akun yang sudah login | Pengguna terautentikasi | Pengguna ditambahkan ke peserta tanpa duplikasi |
| Menolak pendaftaran pada kegiatan internal | Umum | Tautan publik internal ditolak |
| Menolak pendaftaran setelah registrasi ditutup | Umum | Peserta baru tidak dapat bergabung |

### KF-02 — Autentikasi dan Pemulihan Akun

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Login | Semua akun | Kredensial valid masuk; kredensial tidak valid ditolak |
| Logout | Semua akun | Sesi berakhir |
| Konfirmasi password | Akun tertentu | Aksi sensitif hanya dilanjutkan setelah konfirmasi |
| Minta reset password | Pengguna | Tautan reset dibuat/dikirim |
| Reset password | Pengguna | Password diperbarui menggunakan token valid |
| Redirect pascalogin | Semua akun | Pengguna diarahkan sesuai role dan status undangan/dokumen |
| Mencegah cache halaman terautentikasi | Semua akun | Tombol kembali browser tidak menampilkan halaman privat setelah logout |

### KF-03 — Dashboard

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Statistik sesuai role | Semua role global | Ringkasan hanya menampilkan lingkup yang relevan |
| Daftar tugas/antrean persetujuan | Kepala, PPK, RT, PIC | Data yang memerlukan tindakan tampil |
| Daftar kegiatan yang diikuti | Pegawai Internal, peserta | Satu akun dapat terlihat sebagai PIC, panitia, dan peserta tanpa penghitungan ganda |
| Pantauan status peserta | Peserta | Status undangan, dokumen, dan akses kegiatan terlihat |

### KF-04 — Profil dan Password

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Lihat profil | Pengguna | Data akun ditampilkan |
| Ubah profil | Pengguna | Nama/email dapat diperbarui dengan validasi |
| Ubah password | Pengguna | Password lama harus benar |
| Hapus akun sendiri | Pengguna | Diperlukan konfirmasi password |

### KF-05 — Administrasi Pengguna

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat dan mencari pengguna | Admin IT | Daftar pengguna dan perannya tampil |
| Membuat pengguna | Admin IT | Akun dibuat dengan role dan data wajib valid |
| Melihat detail pengguna | Admin IT | Relasi PIC, panitia, dan peserta ditampilkan |
| Mengubah pengguna | Admin IT | Profil, role, status aktif, dan data lain diperbarui |
| Menghapus pengguna lain | Admin IT | Data dihapus sesuai constraint; penghapusan diri sendiri dicegah dari antarmuka |
| Reset password pengguna | Admin IT | Password pengguna dapat dipulihkan |

### KF-06 — Log Sistem

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat dan memfilter log | Admin IT | Log dapat ditelusuri |
| Melihat detail log | Admin IT | Detail pengguna, level, pesan, dan waktu tampil |
| Mengekspor log | Admin IT | Data log diekspor |
| Menghapus satu log | Admin IT | Satu record terhapus |
| Menghapus seluruh log | Admin IT | Seluruh log dapat dibersihkan |

### KF-07 — Pengajuan dan Rencana Bimtek

Pengajuan tidak lagi menggunakan tabel terpisah; atribut pengajuan dan pelaksanaan berada pada `bimteks`.

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Membuat draft pengajuan | Pegawai Internal | Data rencana, jadwal, peserta estimasi, konfigurasi kegiatan, dan anggaran tersimpan |
| Mengajukan pengajuan | Pegawai Internal | Status berpindah dari draft/revisi ke diajukan |
| Melihat pengajuan | Pengaju, Kepala, PPK, Admin IT | Akses dibatasi sesuai otorisasi |
| Mengubah draft/revisi | Pengaju | Perubahan hanya diperbolehkan pada status yang dapat diedit |
| Memvalidasi tanggal | Sistem | Tanggal mulai tidak di masa lalu dan tanggal selesai tidak sebelum mulai |
| Menyimpan kebutuhan anggaran | Pengaju | Item anggaran dan validasi SBM tercatat |
| Menghapus pengajuan | Pengaju | Pengajuan aktif/final yang dilindungi tidak dapat dihapus |
| Melihat waktu persetujuan | Pengguna berwenang | Waktu persetujuan Kepala dan PPK tampil |

### KF-08 — Persetujuan Kepala

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat antrian dan detail | Kepala | Pengajuan tahap 1 tampil |
| Menyetujui | Kepala | Status berpindah ke tahap PPK dan waktu persetujuan tercatat |
| Menolak | Kepala | Status menjadi ditolak dengan catatan |
| Meminta revisi | Kepala | Status kembali untuk diperbaiki pengaju |
| Mencegah aksi oleh Admin IT | Sistem | Admin tetap read-only pada alur birokrasi |

### KF-09 — Persetujuan PPK dan Validasi SBM

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat anggaran dan validasi SBM | PPK | Harga, deviasi, kategori, justifikasi, dan status validasi tampil |
| Menyetujui final | PPK | Pengajuan berpindah ke persiapan dan PIC dapat mengelola Bimtek |
| Menolak | PPK | Status menjadi ditolak |
| Meminta revisi | PPK | Pengajuan dikembalikan kepada pengaju |
| Mencatat keputusan | Sistem | Catatan dan waktu persetujuan disimpan |

### KF-10 — Fasilitas dan Logistik RT

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat Bimtek yang telah disetujui final | Koordinator RT | Daftar, filter, dan detail kegiatan tersedia |
| Mengubah pemenuhan fasilitas | Koordinator RT | Jumlah/status fasilitas dan catatan logistik diperbarui |
| Menetapkan status RT | Koordinator RT | Status dapat menjadi belum/sebagian/telah dipenuhi |
| Menutup kebutuhan logistik | Sistem | Status logistik menjadi prasyarat penyelesaian persiapan |

### KF-11 — Governance dan State Machine Bimtek

Transisi utama: `draft_pic -> diajukan -> disetujui_kepala -> disetujui_ppk/disetujui_final -> persiapan -> registrasi -> persiapan_selesai -> berlangsung -> selesai`, dengan status alternatif `perlu_revisi`, `ditolak`, dan `dibatalkan`.

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat Bimtek dan detail | Akun berwenang | Data dibatasi pada Bimtek yang boleh diakses |
| Mengubah data Bimtek | PIC/Panitia sesuai fungsi | Jadwal, lokasi, mode, quota, dan konfigurasi diperbarui |
| Membuka registrasi | PIC | Prasyarat PIC, panitia, jadwal, undangan, URL online, dokumen, dan validitas kegiatan terpenuhi |
| Menyelesaikan persiapan | PIC/Panitia | Peserta, verifikasi, materi, tugas, pemateri, jadwal, dan logistik valid |
| Memulai kegiatan | PIC | Tanggal valid, pemateri, panitia, URL, dan sesi absensi siap |
| Menyelesaikan kegiatan | PIC | Sesi tertutup, tugas dinilai, dan sertifikat peserta layak telah diproses |
| Membatalkan kegiatan | PIC | Pembatalan hanya dari status yang diizinkan |
| Meminta revisi pascapersetujuan | PIC | Status kembali ke alur revisi sesuai aturan |
| Mengunci kegiatan final | Sistem | Kegiatan `selesai`/`dibatalkan` menjadi read-only pada modul terkait |
| Menetapkan fungsi panitia | PIC | Panitia internal memperoleh fungsi kontekstual |
| Menambah/menghapus pemateri | PIC/Panitia | Data pemateri non-akun dikelola |
| Mengatur fitur | PIC | Materi, tugas, sertifikat, dan kriteria tugas dapat diaktifkan/nonaktifkan pada fase yang diizinkan |
| Mengatur URL pertemuan | PIC | Dibutuhkan untuk kegiatan online/hybrid |
| Mengatur rundown | PIC/Panitia | Deskripsi jadwal/rundown diperbarui |

### KF-12 — Surat Undangan dan Kode Aktivasi

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Unggah/ganti surat undangan | PIC/Panitia | File PDF tervalidasi dan pengunggah/waktu tercatat |
| Preview/unduh surat | Akun berwenang | File dapat dibuka atau diunduh |
| Membuat kode undangan | PIC/Panitia | Tautan publik hanya dibuat untuk kegiatan eksternal dan status yang valid |
| Mengekspor activation token | PIC/Panitia | Informasi aktivasi dapat diekspor |

### KF-13 — Manajemen Peserta

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat peserta | PIC/Panitia | Status dan data peserta tampil |
| Menambah peserta dari akun yang ada | PIC/Panitia | User dikaitkan tanpa duplikasi; email dikirim bila relevan |
| Membuat akun peserta baru | PIC/Panitia | Akun dibuat, kredensial dan undangan dikirim sesuai verifikasi |
| Impor CSV | PIC/Panitia | Baris valid diproses; error menunjukkan nomor baris dan peserta lama dilewati |
| Unduh template CSV | PIC/Panitia | Template impor tersedia |
| Ekspor peserta | PIC/Panitia | Daftar peserta dapat diekspor |
| Menghapus satu/banyak peserta | PIC/Panitia | Keanggotaan peserta dihapus pada fase yang valid |
| Mengubah peran kontekstual | PIC/Panitia | Peserta dapat dipindahkan perannya sesuai aturan |
| Membatasi kuota dan status | Sistem | Penambahan hanya pada `persiapan`/`registrasi` dan kapasitas tidak dilampaui |

### KF-14 — Syarat dan Verifikasi Dokumen

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Menentukan persyaratan dokumen | PIC/Panitia | Syarat wajib per Bimtek tersedia |
| Mengunggah satu/beberapa dokumen | Peserta | File tervalidasi, disimpan tanpa tabrakan, dan status menjadi pending |
| Mengunggah ulang dokumen ditolak | Peserta | Dokumen revisi menggantikan versi terkait |
| Melihat dashboard verifikasi | PIC/Panitia | Dokumen peserta dan statusnya tampil |
| Menyetujui dokumen | PIC/Panitia | Jika seluruh dokumen wajib disetujui, status peserta menjadi verified |
| Menolak dokumen | PIC/Panitia | Catatan wajib dan peserta diarahkan memperbaiki dokumen |
| Preview/unduh dokumen | Pemilik, PIC, Panitia | Akses file dibatasi; PDF dan gambar dapat dipreview |
| Menegakkan middleware verifikasi | Sistem | Peserta `invited`, `pending`, atau `rejected` diblokir dari ruang kelas sesuai aturan |

### KF-15 — Materi Pembelajaran

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Melihat materi | Peserta, PIC, Panitia | Materi hanya terlihat bagi anggota Bimtek dan ketika modul aktif |
| Membuat materi/panduan | PIC/Panitia | Judul, tipe, ukuran, dan format file tervalidasi |
| Mengubah materi | PIC/Panitia | Kepemilikan terhadap Bimtek diperiksa |
| Menghapus materi | PIC/Panitia | File lama dan record dihapus |
| Preview/unduh materi | Anggota Bimtek | File tersedia sesuai otorisasi |
| Menolak perubahan saat terkunci | Sistem | Bimtek selesai/dibatalkan tidak dapat diubah |

### KF-16 — Tugas dan Penilaian

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Membuat tugas | PIC/Panitia | Judul, deskripsi, file instruksi, dan deadline tersimpan |
| Mengubah/menghapus tugas | PIC/Panitia | Hanya saat Bimtek tidak terkunci dan tugas milik Bimtek tersebut |
| Preview/unduh instruksi | Anggota Bimtek | File instruksi tersedia |
| Mengumpulkan jawaban | Peserta | Jenis/ukuran file dan deadline divalidasi |
| Preview/unduh jawaban | Pemilik, PIC, Panitia | Peserta tidak dapat membuka jawaban peserta lain |
| Menilai jawaban | PIC/Panitia | Nilai dan feedback disimpan |
| Memastikan penilaian lengkap | Sistem | Penyelesaian kegiatan dan kelayakan sertifikat menggunakan kelengkapan penilaian |

### KF-17 — Absensi

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Membuat/mengubah/menghapus sesi | PIC/Panitia | Sesi absensi dikelola selama Bimtek belum terkunci |
| Membuka/menutup sesi | PIC/Panitia | Status QR/presensi diubah |
| Menampilkan QR | PIC/Panitia | Kode QR aktif sesuai waktu kedaluwarsa |
| Scan QR | Peserta | Peserta resmi mencatat hadir dan QR kadaluarsa/invalid ditolak |
| Presensi online | Peserta | Hanya tersedia untuk mode online/hybrid dan bukti gambar tersimpan |
| Tambah kehadiran manual | PIC/Panitia | Status hadir/izin/sakit/alfa dapat dicatat |
| Hapus kehadiran | PIC/Panitia | Record peserta dapat dihapus |
| Melihat bukti presensi | Pemilik, PIC, Panitia | Peserta tidak dapat melihat bukti peserta lain |
| Melihat rekap | Anggota/Pengelola | Persentase kehadiran dan syarat minimal tampil |

### KF-18 — Sertifikat

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Mengaktifkan/nonaktifkan sertifikat | PIC | Hanya pada fase yang diizinkan |
| Mengatur syarat kehadiran dan tugas | PIC | Kriteria tersimpan dan konsisten saat Bimtek diperbarui |
| Melihat kelayakan | PIC/Panitia/Peserta | Status layak/tidak layak dan alasannya tersedia |
| Generate sertifikat | PIC/Panitia | Hanya peserta layak diproses; nomor unik dan PDF dibuat |
| Preview/unduh sertifikat | Pemilik, PIC, Panitia | File hanya diakses pihak berwenang |
| Menghapus sertifikat | PIC/Panitia | Diizinkan hanya saat Bimtek belum terkunci |
| Menyelesaikan evaluasi tanpa sertifikat | Sistem | Peserta yang tidak layak tidak menghalangi penyelesaian kegiatan |

### KF-19 — Pelaporan

| Fungsi | Aktor | Hasil yang diharapkan |
|---|---|---|
| Rekap peserta PDF | Admin IT, Kepala, PPK, PIC/Panitia terkait | Daftar peserta sesuai lingkup akses |
| Rekap absensi PDF | Aktor laporan | Status dan persentase kehadiran benar |
| Rekap nilai PDF | Aktor laporan | Pengumpulan dan nilai tugas benar |
| Daftar Bimtek | Aktor laporan | Filter dan ringkasan kegiatan tersedia |
| Laporan kegiatan PDF | Aktor laporan | Statistik kegiatan, termasuk sertifikat terbit, benar |
| Ekspor peserta Excel | Aktor laporan | File Excel berisi data peserta |
| Ekspor absensi Excel | Aktor laporan | File Excel berisi data presensi |

### KF-20 — Otorisasi dan Integritas

Syarat lintas modul:

- Role global dan peran kontekstual Bimtek harus diperiksa secara terpisah.
- Admin IT hanya read-only pada modul operasional Bimtek.
- Peserta hanya dapat mengakses Bimtek tempat dirinya terdaftar.
- Peserta hanya dapat membaca jawaban, dokumen, bukti presensi, dan sertifikat miliknya.
- PIC/Panitia hanya mengelola Bimtek tempat dirinya ditetapkan.
- Peserta eksternal dapat diblokir oleh status verifikasi dokumen.
- Bimtek `selesai` dan `dibatalkan` tidak dapat diubah pada submodul pengelolaan.
- Foreign key, PK komposit, dan constraint penghapusan harus tetap mencegah data yatim.

## 4. Matriks Cakupan Pengujian

Keterangan:

- **Kuat**: memiliki beberapa test otomatis untuk jalur normal, validasi, dan otorisasi, serta skenario black-box.
- **Sebagian**: fungsi utama sudah diuji, tetapi belum mencakup seluruh route/aksi.
- **Black-box saja**: skenario manual tersedia, tetapi tidak ada test otomatis langsung yang ditemukan.
- **Minim**: hanya permukaan tampilan, satu batasan, atau test regresi terbatas.

| Kelompok | Black-box yang berkaitan | Test otomatis saat ini | Status |
|---|---|---|---|
| Halaman dan pendaftaran undangan | BB-04, BB-05, BB-19, BB-20, BB-23 | `ActivationControllerTest` | Kuat |
| Login/logout/reset/cache | BB-01, BB-02, BB-29 | Test folder `Auth` | Kuat |
| Dashboard | BB-20, BB-23 | Sebagian pada `ActivationControllerTest` dan `BimtekGovernanceWorkflowTest` | Sebagian |
| Profil/password | BB-01, terkait KF akun | `ProfileTest`, `PasswordUpdateTest` | Kuat |
| Administrasi pengguna | BB-06, BB-07, BB-08 | Tidak ditemukan test controller Admin pengguna | Black-box saja |
| Log sistem | BB-07 atau kebutuhan audit terkait | Tidak ditemukan test controller log sistem | Belum tercakup otomatis |
| Pengajuan | BB-09, BB-10, BB-11 | Test draft, tanggal edit, detail/waktu approval; CRUD dan kalkulasi anggaran belum lengkap | Sebagian |
| Approval Kepala | BB-12, BB-13 | Tampilan waktu approval; aksi setuju/tolak/revisi belum diuji langsung | Minim |
| Approval PPK/SBM | BB-14, BB-15 | Tampilan validasi SBM/waktu; aksi keputusan belum diuji langsung | Minim |
| Koordinator RT | BB-17 | Tidak ditemukan test `RtController` | Black-box saja |
| State machine Bimtek | BB-18 | `BimtekStateMachineValidationTest`, `BimtekGovernanceWorkflowTest` | Kuat |
| Governance/penguncian | BB-18, BB-19, BB-24 | PIC/Panitia, toggle fitur, penguncian, URL, rundown, pemateri | Kuat untuk aturan; CRUD detail masih sebagian |
| Surat undangan | BB-16 | `SuratUndanganWorkflowTest` | Kuat |
| Kode undangan/export token | BB-19, BB-20 | Pembatasan internal/dibatalkan; jalur sukses dan ekspor belum lengkap | Sebagian |
| Manajemen peserta | BB-20, BB-21 | Tambah peserta, email, import, validasi CSV | Sebagian; hapus/bulk hapus/change-role/export/template minim |
| Verifikasi dokumen | BB-21, BB-22, BB-23 | `VerifikasiDokumenControllerTest`, middleware, unit model | Kuat |
| Materi | BB-24, BB-29 | Toggle modul, akses, file oversize, penguncian | Sebagian; CRUD/preview/download jalur normal belum lengkap |
| Tugas dan jawaban | BB-25 | Kriteria nilai/kelayakan dan penguncian | Sebagian; CRUD, submit, deadline, preview/download, grade belum lengkap |
| Absensi | BB-26 | Tampilan manual, bukti, penguncian, beberapa syarat state | Sebagian; sesi CRUD, QR expiry/scan, presensi online, rekap belum lengkap |
| Sertifikat | BB-27 | Generate, format, kelayakan, kriteria tugas, penguncian | Kuat untuk aturan; preview/download/hapus file normal masih sebagian |
| Laporan | BB-28 | Statistik sertifikat terbit | Minim |
| Ekspor laporan/log | BB-07, BB-28 | Tidak ada test endpoint ekspor langsung yang ditemukan | Belum tercakup otomatis |
| Otorisasi lintas modul | BB-29 | Middleware peserta, bukti, dokumen, penguncian, dan role tertentu | Kuat pada sebagian modul; belum merata ke semua controller |

## 5. Celah Pengujian Prioritas

### Prioritas 1 — harus diuji sebelum menyatakan seluruh fungsi selesai

1. **Pengajuan end-to-end:** buat draft, simpan, ajukan, edit revisi, hapus, dan penghitungan/validasi seluruh item anggaran.
2. **Approval Kepala:** setuju, tolak, revisi, status tidak valid, pengguna role salah, dan pencatatan waktu/catatan.
3. **Approval PPK:** keputusan final, keputusan ulang yang tidak sah, validasi SBM/deviasi, dan transisi ke persiapan.
4. **Koordinator RT:** akses hanya setelah approval final, ubah fasilitas, status parsial/penuh, dan dampak terhadap transisi persiapan.
5. **CRUD tugas:** membuat/mengubah/menghapus, deadline, submit peserta, submit ulang, preview/download file, dan penilaian.
6. **CRUD absensi:** membuat/mengubah/menghapus sesi, buka/tutup, QR valid/kadaluarsa/palsu, presensi manual/online, dan bukti.
7. **Admin pengguna:** seluruh CRUD, filter, nonaktifkan akun, reset password, role, penghapusan diri sendiri, dan FK terkait.
8. **Laporan:** seluruh PDF dan Excel, filter, pembatasan akses, isi data, nama file, file kosong, dan format file.

### Prioritas 2 — penting untuk konsistensi dan keamanan akses

1. Assign/hapus panitia dan perubahan `fungsi_panitia`.
2. Hapus satu/banyak peserta, ubah peran, ekspor peserta, dan template CSV.
3. Kode undangan jalur sukses, masa berlaku, batas peserta, dan ekspor activation token.
4. Materi CRUD serta preview/download PDF, gambar, dan file tidak didukung.
5. Preview/download/hapus sertifikat pada kondisi normal dan setelah status terkunci.
6. Akses silang Bimtek untuk semua controller, termasuk user yang kebetulan memiliki beberapa peran kontekstual.
7. Dashboard untuk masing-masing role dan pencegahan statistik ganda.
8. Log sistem: lihat/filter/export/hapus serta perlindungan terhadap role selain Admin IT.

### Prioritas 3 — hardening dan regresi

1. Integrasi perubahan email, MIME, ukuran file, dan penghapusan file lama.
2. Race condition pada generate nomor sertifikat dan kuota peserta.
3. Validasi parameter URL/Bimtek ID yang tidak cocok dengan child record.
4. Konsistensi hasil saat storage file hilang atau database berhasil berubah tetapi file gagal dibuat.
5. Uji browser untuk seluruh skenario black-box yang sebelumnya memiliki temuan UI.

## 6. Daftar Minimum untuk Menyatakan Cakupan Penuh

Sebelum menyatakan seluruh fungsional telah diuji, pastikan setiap kelompok berikut mempunyai sekurangnya:

- satu jalur normal;
- satu jalur input tidak valid;
- satu jalur status/urutan bisnis tidak valid;
- satu jalur aktor tidak berwenang;
- satu jalur data di luar Bimtek/record yang diminta;
- satu jalur file valid dan tidak valid bila fungsi memakai file;
- satu jalur state final `selesai`/`dibatalkan`;
- pemeriksaan database dan file storage, bukan hanya HTTP status;
- uji ulang browser untuk bug yang pernah tercatat pada lembar black-box.

## 7. Cara Penggunaan Dokumen Ini

1. Gunakan tabel bagian 3 sebagai **daftar kebutuhan fungsional sistem saat ini**.
2. Gunakan bagian 4 untuk mencentang apakah fungsi telah memiliki test otomatis dan/atau black-box.
3. Bila ada perubahan fungsi atau route, perbarui inventaris ini sebelum laporan pengujian difinalkan.
4. Simpan bukti manual dan nama test otomatis pada skenario yang sama agar mudah ditelusuri.
5. Jangan menggunakan angka **192 test lulus** sebagai satu-satunya indikator cakupan; gunakan ketertelusuran tiap KF, BB, route, dan test.

## 8. Sumber Pemeriksaan

- [routes/web.php](../routes/web.php)
- [routes/auth.php](../routes/auth.php)
- [app/Http/Controllers](../app/Http/Controllers)
- [app/Http/Middleware](../app/Http/Middleware)
- [app/Models/Bimtek.php](../app/Models/Bimtek.php)
- [tests](../tests)
- [Lembar Pengujian Black Box - Sistem Informasi Bimtek.docx](<./Lembar Pengujian Black Box - Sistem Informasi Bimtek.docx>)
- [laporan-perubahan-copilot.md](./laporan-perubahan-copilot.md)
- [SKEMA_DATABASE_AKTUAL.md](./SKEMA_DATABASE_AKTUAL.md)
