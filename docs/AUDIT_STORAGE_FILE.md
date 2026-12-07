# Audit Penyimpanan dan Penyajian File

Tanggal audit: 7 Desember 2026

Audit ini bersifat read-only terhadap kode aplikasi. Tidak ada kode aplikasi atau test yang diubah. Sesuai larangan eksplisit untuk tidak mengubah test, test tambahan untuk dokumen verifikasi **tidak ditambahkan** pada audit ini, meskipun paparan di bawah menunjukkan kondisi yang seharusnya diuji.

## 1. Ringkasan eksekutif

- Seluruh unggahan dinamis utama aplikasi saat ini memakai disk `public`.
- Root disk `public` adalah `storage/app/public` dan dipublikasikan melalui symlink/junction `public/storage`.
- Akibatnya, setiap nama/path file di disk `public` dapat dibuka tanpa login bila path-nya diketahui melalui URL `/storage/{path}`. Route berotorisasi yang membungkus download/preview tidak menghapus akses langsung tersebut.
- File sensitif yang terpapar melalui pola ini meliputi jawaban peserta, KTP/Surat Tugas/dokumen persyaratan, bukti kehadiran online, dan sertifikat peserta.
- Materi, instruksi tugas, dan surat undangan juga menggunakan URL publik yang sama. Sensitivitasnya bergantung pada kebijakan distribusi kegiatan, tetapi route normalnya masih mengasumsikan kelas/keanggotaan tertentu.
- Aset di `public/images` memang dirancang publik dan tidak sensitif.
- Laravel yang terkunci di `composer.lock` adalah **Laravel 12.41.1**.

## 2. Inventaris file

“Route berotorisasi” berarti kode aplikasi memeriksa login/role/keanggotaan melalui middleware controller sebelum menyajikan file. “URL publik” berarti file dapat dilayani web server langsung dari `public/storage` tanpa masuk ke route tersebut.

| Fitur | Disk | Direktori/path | Nama fisik | Cara dibaca | File dan baris kode |
|---|---|---|---|---|---|
| Instruksi tugas | `public` | `tugas/bimtek-{bimtek_id}` | Acak dari `UploadedFile::store()`; mempertahankan ekstensi unggahan | Route download/preview berotorisasi; **juga URL publik**; Office dikirim ke Google Viewer dengan URL publik | `app/Http/Controllers/TugasController.php:94`, `:178`, `:232`, `:249-264` |
| Jawaban tugas | `public` | `pengumpulan/bimtek-{bimtek_id}/tugas-{tugas_id}` | Acak; ekstensi unggahan | Route download/preview membatasi pemilik, PIC, atau Panitia; **juga URL publik**; Office dikirim ke Google Viewer | `app/Http/Controllers/TugasController.php:313`, `:361`, `:389-404` |
| Materi | `public` | `materi/bimtek-{bimtek_id}` | Acak; ekstensi unggahan | Route download/preview berotorisasi; **juga URL publik**; Office dikirim ke Google Viewer | `app/Http/Controllers/MateriController.php:85`, `:142`, `:187`, `:204-219` |
| Bukti presensi online | `public` | `absensi-bukti-online` | Acak; JPG/JPEG/PNG | Route `lihatBukti` membatasi pemilik/PIC/Panitia; **juga URL publik** | `app/Http/Controllers/AbsensiController.php:356`, `:471-478` |
| Dokumen verifikasi peserta pada upload/re-upload | `public` | `dokumen-persyaratan/{bimtek_id}` | Fisik acak; nama asli disimpan di kolom `file_name` | Route preview/download membatasi pemilik, PIC/Panitia, dan pada kode tertentu Admin IT; **juga URL publik** | `app/Http/Controllers/VerifikasiDokumenController.php:117-137`, `:342`, `:365-375` |
| Dokumen verifikasi saat pendaftaran/aktivasi | `public` | `dokumen-persyaratan/{bimtek_id}` | Fisik acak; nama asli disimpan di `file_name` | Route verifikasi atau **URL publik** langsung | `app/Http/Controllers/ActivationController.php:176-186` |
| Surat undangan | `public` | `surat-undangan` | Acak; PDF | Route preview/download berotorisasi; lampiran email; **juga URL publik** | `app/Http/Controllers/BimtekController.php:497`, `:523`, `:540` |
| Surat undangan sebagai lampiran email | Dari `public` | Menggunakan path `file_surat_undangan_path` | Fisik acak; nama lampiran dibuat sebagai `surat-undangan-{slug-judul}.pdf` | Lampiran MIME di email, bukan file baru; file sumber tetap publik | `app/Mail/PesertaAddedToBimtekMail.php:64-74`, `app/Mail/PesertaBimtekInvitedMail.php:64-74`, `app/Mail/PesertaCredentialsMail.php:67-77` |
| Sertifikat peserta (PDF) | `public` | `sertifikat/bimtek-{bimtek_id}` | `sertifikat_{nomor-dibersihkan}_{user_id}.pdf`; nama deterministik dari nomor dan user | Route preview/download membatasi pemilik atau PIC/Panitia; **juga URL publik** | `app/Http/Controllers/SertifikatController.php:179-217`, `:246-255`, `:359-379` |
| Template sertifikat standar yang digunakan saat generate | Filesystem source, bukan disk upload | `resources/templates/sertifikat_standar.docx` | Nama tetap `sertifikat_standar.docx` | Diakses lokal melalui konstanta/service; implementasi rendering saat ini membangun HTML sendiri dan konstanta tidak dipakai oleh `renderAsHtml` | `app/Services/SertifikatTemplateService.php:14`, `:82-105` |
| Template sertifikat lama/warisan di storage | `public` | `template-sertifikat` | Acak DOCX | Tidak ada controller/route aktif pada audit ini; karena berada di disk `public`, tetap berpotensi dapat diakses langsung | `storage/app/public/template-sertifikat/`; referensi model di `app/Models/TemplateSertifikat.php:7-19` |
| Logo pada PDF sertifikat dan PDF laporan | `public web assets` | `public/images/logo-bbpmp.png` | Nama tetap | Dibaca langsung dari filesystem lalu di-embed sebagai base64 (sertifikat) atau path lokal DomPDF (laporan) | `app/Services/SertifikatTemplateService.php:98-105`, `resources/views/laporan/pdf/partials/kop.blade.php:10` |
| Aset gambar statis | `public web assets` | `public/images` | `logo-bbpmp.png`, `logo-tutwuri.png`, `logo-tutwuri.svg`, `bbpmp-bg.jpg` | URL publik `/images/...` melalui `asset()` atau akses web langsung | `resources/views/layouts/app.blade.php:26`, `resources/views/layouts/sidebar.blade.php:8`, `resources/views/layouts/guest.blade.php:30`, `resources/views/emails/partials/header.blade.php:4` |
| QR absensi | Tidak disimpan sebagai file | Data URI di memori | Nama file tidak ada | `<img src="data:...">`; token QR disimpan pada record sesi | `app/Models/SesiAbsensi.php:88`, `resources/views/absensi/show-qr.blade.php:32` |
| Rekap peserta PDF | Tidak disimpan | `php://memory`/stream DomPDF | Nama deterministik berdasarkan judul | Route laporan berotorisasi; stream/download langsung ke browser | `app/Http/Controllers/LaporanController.php:72-76` |
| Rekap absensi PDF | Tidak disimpan | Stream DomPDF | Nama deterministik berdasarkan judul | Route laporan berotorisasi; stream/download langsung | `app/Http/Controllers/LaporanController.php:125-129` |
| Rekap nilai PDF | Tidak disimpan | Stream DomPDF | Nama deterministik berdasarkan judul | Route laporan berotorisasi; stream/download langsung | `app/Http/Controllers/LaporanController.php:184-188` |
| Daftar Bimtek PDF | Tidak disimpan | Stream DomPDF | `Daftar_Bimtek_{tahun}.pdf` | Hanya Admin IT/Kepala/PPK; stream/download langsung | `app/Http/Controllers/LaporanController.php:225-229` |
| Laporan kegiatan PDF | Tidak disimpan | Stream DomPDF | Nama deterministik berdasarkan judul | Route laporan berotorisasi; stream/download langsung | `app/Http/Controllers/LaporanController.php:281-285` |
| Ekspor peserta CSV dari laporan | Tidak disimpan | `php://output` | `Peserta_{judul}_{tanggal}.csv` | Route laporan berotorisasi; response stream | `app/Http/Controllers/LaporanController.php:301-332` |
| Ekspor absensi CSV dari laporan | Tidak disimpan | `php://output` | `Absensi_{judul}_{tanggal}.csv` | Route laporan berotorisasi; response stream | `app/Http/Controllers/LaporanController.php:350-396` |
| Ekspor peserta CSV kelas | Tidak disimpan | `php://output` | `peserta_{judul}_{tanggal}.csv` | Route kelas berotorisasi; response stream | `app/Http/Controllers/PesertaController.php:507-530` |
| Template impor peserta CSV | Tidak disimpan | `php://output` | `template_import_peserta.csv` | Route hanya `auth`; stream langsung | `app/Http/Controllers/PesertaController.php:533-548`, `routes/web.php:214` |
| Impor peserta CSV | File unggahan sementara | Path temporary upload PHP; tidak dipindahkan ke Storage | Nama unggahan asli digunakan hanya untuk membaca temporary file | Dibaca server-side saat request, kemudian tidak disimpan | `app/Http/Controllers/PesertaController.php:229-273` |
| Ekspor log sistem CSV | Tidak disimpan | `php://output` | `Log_Sistem_{tanggal_waktu}.csv` | Route Admin IT; response stream | `app/Http/Controllers/Admin/LogSistemController.php:105-159`, `routes/web.php:62` |
| Ekspor activation token | Tidak ada implementasi aktif ditemukan | — | — | Route masih terdaftar, tetapi `BimtekController::exportActivationTokens()` tidak ditemukan pada kode aktif sehingga tidak dapat disimpulkan sebagai penyaji file saat ini | `routes/web.php:150` |
| Contoh template sertifikat statis | `public web assets` | Root `public` | `contoh_template_sertifikat.pdf`, `contoh_template_sertifikat_landscape.pdf` | URL publik langsung `/contoh_template_sertifikat*.pdf`; tidak ditemukan pemakaian runtime | `public/contoh_template_sertifikat.pdf`, `public/contoh_template_sertifikat_landscape.pdf` |

### Catatan legacy/orphan

Direktori `dokumen_persyaratan`, `dokumen_peserta`, `surat-draft`, dan `surat-final` berisi file pada storage aktual, tetapi tidak lagi direferensikan oleh kode simpan aktif yang diaudit. File lama tersebut tetap berada di disk `public`, sehingga tetap dapat dipanggil melalui `/storage/...` bila path diketahui.

Model `TemplateSertifikat` dan tool console/debug menyiratkan alur upload/download template lama. Tidak ditemukan route/controller aktif untuk fitur tersebut. File `resources/templates/sertifikat_standar.docx` ada dan berstatus aset source, sedangkan render aktif sertifikat memakai HTML pada `SertifikatTemplateService`.

## 3. Klasifikasi sensitivitas

### Sensitif

| Kategori | Alasan |
|---|---|
| Dokumen verifikasi/KTP/Surat Tugas/SPPD | Data identitas dan hubungan kerja; sangat sensitif dan berisi data pribadi |
| Jawaban tugas | Karya peserta, nilai proses belajar, dan metadata identitas |
| Bukti presensi online | Dapat menunjukkan layar akun, lokasi virtual, identitas, waktu kehadiran, atau data rapat |
| Sertifikat | Nama, NIP, instansi, nomor sertifikat, kegiatan, dan tanggal |
| Ekspor peserta, rekap nilai, rekap absensi | Nama, email, NIP, instansi, nilai, atau kehadiran |
| Log sistem | Nama pengguna, aktivitas, waktu, pesan sistem, dan kemungkinan detail operasi internal |
| Rekap/laporan kegiatan | Data pelaksanaan dan personil internal |

### Potensial internal/terbatas

- Instruksi tugas, materi, dan surat undangan dapat dibagikan secara resmi kepada peserta, tetapi saat ini bukan alasan untuk menjadi publik internet; visibilitas seharusnya mengikuti kebijakan kelas.
- Template impor CSV berisi data contoh fiktif dan bukan data pribadi nyata, tetapi endpointnya tetap hanya membutuhkan login.

### Memang publik

- Logo BBPMP.
- Logo Tut Wuri.
- Gambar latar aplikasi.
- Contoh template sertifikat yang memang ditempatkan di root `public`.
- Gambar QR per-respons tidak disimpan; QR ditampilkan sebagai data URI.

## 4. Semua pembuat/pemakai URL file publik

### URL disk `public`

Konfigurasi berikut secara struktural membuka seluruh isi `storage/app/public`:

```php
'public' => [
    'driver' => 'local',
    'root' => storage_path('app/public'),
    'url' => env('APP_URL').'/storage',
    'visibility' => 'public',
],

'links' => [
    public_path('storage') => storage_path('app/public'),
],
```

Junction/link `public/storage` sudah ada dan mengarah ke `storage/app/public`. Karena itu pola berikut dapat diakses tanpa middleware aplikasi:

`http(s)://{APP_URL}/storage/{path}`

Termasuk:

- `/storage/tugas/...`
- `/storage/pengumpulan/...`
- `/storage/materi/...`
- `/storage/absensi-bukti-online/...`
- `/storage/dokumen-persyaratan/...`
- `/storage/dokumen_persyaratan/...`
- `/storage/dokumen_peserta/...`
- `/storage/surat-undangan/...`
- `/storage/surat-draft/...`
- `/storage/surat-final/...`
- `/storage/sertifikat/...`
- `/storage/template-sertifikat/...`

Route download/preview yang berotorisasi memang memeriksa akses, tetapi tidak melindungi URL fisik `/storage/...`.

### Generator URL publik eksplisit

1. Materi Office: `Storage::disk('public')->url(...)` pada `MateriController.php:204`, lalu URL diteruskan ke Google Docs Viewer pada `:217-219`.
2. Instruksi tugas Office: URL publik dibuat pada `TugasController.php:249`, lalu Google Viewer pada `:262-264`.
3. Jawaban tugas Office: URL publik dibuat pada `TugasController.php:389`, lalu Google Viewer pada `:402-404`.
4. Aset statis: `asset('images/logo-bbpmp.png')` pada beberapa layout dan email.
5. `DokumenPersyaratanPeserta::getFileUrlAttribute()` pada `app/Models/DokumenPersyaratanPeserta.php:83-85` memanggil `Storage::url()`. Karena tidak menspesifikasikan disk `public`, accessor menggunakan disk default. Default saat ini adalah `local`, bukan disk tempat file benar-benar disimpan. Aksesori ini tidak konsisten dan tidak ditemukan dipakai oleh view/controller aktif dalam audit.

### Google Viewer

Terdapat tiga endpoint yang berpotensi mengirim URL file ke Google:

| Kategori | Lokasi |
|---|---|
| Materi Office | `app/Http/Controllers/MateriController.php:215-219` |
| Instruksi tugas Office | `app/Http/Controllers/TugasController.php:261-264` |
| Jawaban tugas Office | `app/Http/Controllers/TugasController.php:401-404` |

URL yang dikirim ke Google merujuk file pada disk `public`. Ini berarti akses pihak ketiga bergantung pada `/storage/...` tetap dapat dijangkau secara publik; bila file dipindah ke disk privat, mekanisme Google Viewer saat ini tidak lagi cukup tanpa URL terbatas/bertanda tangan.

## 5. Dokumen verifikasi: akses `/storage/...` tanpa login

**Ya, dokumen KTP, Surat Tugas, SPPD, dan persyaratan peserta dapat dibuka tanpa login melalui URL `/storage/...` bila path fisiknya diketahui.**

Buktinya:

1. Upload menyimpan ke disk `public`: `app/Http/Controllers/VerifikasiDokumenController.php:117` dan `app/Http/Controllers/ActivationController.php:176`.
2. Root disk `public` adalah `storage/app/public`: `config/filesystems.php:36`.
3. URL disk adalah `{APP_URL}/storage`: `config/filesystems.php:38`.
4. `public/storage` ditautkan ke `storage/app/public`: `config/filesystems.php:77`.
5. Ada 42 file di `storage/app/public/dokumen-persyaratan`; file lama KTP/Surat Tugas juga terdapat di `dokumen_persyaratan`.
6. Nama fisik acak memberikan ketidakjelasan, tetapi bukan autentikasi dan tidak menghapus akses langsung.

Tidak ada test yang ditambahkan ke `Batch2Stage0ProbeTest.php` karena instruksi utama audit melarang perubahan test dan hanya mengizinkan pembuatan dokumen ini.

Skenario test ATURAN yang dibutuhkan (belum ditambahkan):

```php
// // BUG?
// Dokumen verifikasi KTP/Surat Tugas tidak boleh tersedia tanpa login melalui URL /storage/...
```

Test harus menggunakan `Storage::fake('public')`, membuat dokumen fisik, kemudian membuktikan bahwa URL fisik tidak boleh dapat dilayani tanpa autentikasi. Dalam konfigurasi saat ini ekspektasi itu akan merah.

## 6. Versi Laravel dan konfigurasi filesystem

- Laravel Framework: **12.41.1** (`composer.lock:1465-1466`).
- Default disk: `local`.
- Root disk `local`: **`storage/app/private`**, karena `config/filesystems.php:29-34` memakai `storage_path('app/private')`.
- Disk `local` memiliki `serve => true`. Ini adalah mekanisme URL Laravel yang berbeda dari symlink `public/storage`.
- Root disk `public`: `storage/app/public`.
- URL disk `public`: `{APP_URL}/storage`.
- Link publik: `public/storage` ke `storage/app/public`.
- Konfigurasi `s3` tersedia, tetapi tidak ada penyimpanan fitur aktif yang memilih disk `s3`.

Isi efektif `config/filesystems.php`:

```php
'default' => env('FILESYSTEM_DISK', 'local'),

'disks' => [
    'local' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'serve' => true,
        'throw' => false,
        'report' => false,
    ],

    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',
        'visibility' => 'public',
        'throw' => false,
        'report' => false,
    ],

    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION'),
        'bucket' => env('AWS_BUCKET'),
        'url' => env('AWS_URL'),
        'endpoint' => env('AWS_ENDPOINT'),
        'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT'),
        'throw' => false,
        'report' => false,
    ],
],

'links' => [
    public_path('storage') => storage_path('app/public'),
],
```

## 7. Jumlah file aktual per direktori `storage/app/public`

Penghitungan dilakukan secara rekursif pada 7 Desember 2026. Root dihitung menurut direktori tingkat pertama dan mencakup file lama/orphan.

| Direktori tingkat pertama | Jumlah file |
|---|---:|
| Root `storage/app/public` (`.gitignore`) | 1 |
| `absensi-bukti-online` | 7 |
| `dokumen_persyaratan` | 28 |
| `dokumen_peserta` | 5 |
| `dokumen-persyaratan` | 42 |
| `materi` | 24 |
| `pengumpulan` | 14 |
| `sertifikat` | 13 |
| `surat-draft` | 2 |
| `surat-final` | 2 |
| `surat-undangan` | 20 |
| `template-sertifikat` | 1 |
| `tugas` | 17 |
| **Total** | **176** |

Direktori `materi`, `pengumpulan`, `sertifikat`, `tugas`, dan `dokumen-persyaratan` memiliki subdirektori berdasarkan UUID Bimtek/ID tugas. `dokumen-persyaratan` menggunakan nama acak, sedangkan beberapa file lama memakai pola timestamp/revisi.

## 8. Test yang memakai disk `public`

Pencarian pola:

- `Storage::fake('public')`
- `Storage::disk('public')->assertExists(...)`
- `Storage::disk('public')->assertMissing(...)`

| File test | Jumlah test terdampak | Cakupan |
|---|---:|---|
| `tests/Feature/Batch2Stage0ProbeTest.php` | 1 test storage | Probe URL publik dan disk |
| `tests/Feature/BimtekGovernanceWorkflowTest.php` | 3 test | Bukti presensi; fake/assert pada tiga test terkait |
| `tests/Feature/BimtekStateMachineValidationTest.php` | 46 test | `Storage::fake('public')` di `setUp()`, berlaku ke seluruh 46 test kelas |
| `tests/Feature/SertifikatGenerationTest.php` | 1 test | Generate sertifikat pada disk fake |
| `tests/Feature/SuratUndanganWorkflowTest.php` | 7 test | Fake disk di `setUp()`, berlaku ke seluruh kelas; dua test memakai assertion exists/missing langsung |
| `tests/Feature/VerifikasiDokumenControllerTest.php` | 26 test | Fake disk di `setUp()`, berlaku ke seluruh kelas; upload/re-upload memakai assertion |

Total test terdampak oleh fake/assertion disk `public`: **84**.

Catatan: angka `Batch2Stage0ProbeTest` hanya menghitung test yang benar-benar memakai disk `public`; test materi terpisah pada kelas yang sama tidak dihitung.

## 9. Risiko utama dan prioritas

1. **Kritis — URL publik KTP/Surat Tugas:** pindahkan file identitas ke disk privat `local` dan sajikan hanya melalui route berotorisasi.
2. **Tinggi — Jawaban dan bukti presensi publik:** path acak tidak setara autentikasi; jawaban peserta dan bukti online perlu disk privat.
3. **Tinggi — Google Viewer menerima data sensitif:** jawaban Office dikirim ke Google. Gunakan preview internal/konversi server-side atau URL kedaluwarsa yang ketat bila kebijakan mengizinkan.
4. **Tinggi — Sertifikat publik:** nama file deterministik relatif mudah ditebak dari UUID peserta/nomor.
5. **Sedang — Materi/instruksi/surat di disk publik:** putuskan apakah distribusi memang publik; bila terbatas kelas, pindahkan ke disk privat.
6. **Operasional — file orphan:** direktori lama dan file lama tidak dikelola kode aktif tetapi tetap dapat dipublikasi.
7. **Konsistensi — accessor file URL:** `Storage::url()` memakai default `local`, sementara file sebenarnya di `public`.
8. **Route rusak/warisan:** route ekspor activation token menunjuk method yang tidak ditemukan; route/template sertifikat lama juga menyisakan artefak storage.

