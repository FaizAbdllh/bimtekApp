# BPMN Alur Pengajuan dan Pelaksanaan Bimtek

Dokumen ini menjelaskan alur BPMN berdasarkan implementasi sistem saat ini. Dokumen ini ditujukan sebagai bahan pemodelan BPMN oleh perancang lain atau AI.

## 1. BPMN Proses Pengajuan Bimtek

### Pool dan Lane

1. PIC/Pegawai Internal
2. Kepala
3. PPK
4. Sistem

### Urutan Alur

#### Lane PIC/Pegawai Internal

1. **Start Event:** Memerlukan penyelenggaraan Bimtek.
2. Membuka formulir pengajuan.
3. Mengisi data:
   - Judul rencana
   - Deskripsi kegiatan
   - Jadwal
   - Lokasi
   - Jenis dan mode pelaksanaan
   - Estimasi jumlah peserta
   - Sumber pembiayaan
   - Anggaran/SBM
   - Kebutuhan fasilitas dan logistik
   - Persyaratan dokumen untuk kegiatan eksternal, jika diperlukan
4. **Gateway:** Disimpan sebagai draft atau langsung diajukan?
   - **Draft:** Sistem menyimpan dengan status `draft_pic`.
   - **Diajukan:** Sistem menyimpan dengan status `diajukan`.
5. Jika draft, PIC dapat membuka dan memperbaiki pengajuan kembali.
6. Jika pengajuan diajukan, alur diteruskan ke Kepala.

#### Lane Kepala

7. Memeriksa pengajuan.
8. **Gateway keputusan Kepala:**
   - **Disetujui**
   - **Perlu revisi**
   - **Ditolak**

##### Cabang Ditolak

9. Sistem mengubah status menjadi `ditolak`.
10. **End Event:** Pengajuan ditolak.

##### Cabang Perlu Revisi

11. Kepala mengisi catatan arahan revisi.
12. Sistem mengubah status menjadi `perlu_revisi`.
13. Alur kembali ke PIC.
14. PIC memperbarui pengajuan.
15. PIC mengajukan ulang.
16. Sistem mengubah status kembali menjadi `diajukan`.
17. Alur kembali ke pemeriksaan Kepala.

##### Cabang Disetujui

18. Kepala memasukkan catatan bila diperlukan.
19. Sistem:
   - Mengubah status menjadi `disetujui_kepala`
   - Menyimpan waktu persetujuan
   - Meneruskan pengajuan ke PPK

#### Lane PPK

20. Memeriksa data pengajuan dan anggaran.
21. Memeriksa kesesuaian harga dengan SBM.
22. **Gateway keputusan PPK:**
   - **Disetujui final**
   - **Perlu revisi anggaran**
   - **Ditolak**

##### Cabang Ditolak

23. PPK wajib mengisi alasan penolakan.
24. Sistem mengubah status menjadi `ditolak`.
25. **End Event:** Pengajuan ditolak PPK.

##### Cabang Perlu Revisi

26. PPK mengisi catatan koreksi.
27. Sistem mengubah status menjadi `perlu_revisi`.
28. PIC memperbaiki rencana atau anggaran.
29. PIC mengajukan ulang.
30. Sistem mengubah status menjadi `diajukan`.
31. Alur kembali ke persetujuan Kepala, bukan langsung ke PPK.

##### Cabang Disetujui Final

32. Sistem:
   - Mengubah status menjadi `disetujui_final`
   - Menyimpan catatan dan waktu persetujuan PPK
   - Menyalin data rencana menjadi data awal Bimtek:
     - Judul final
     - Lokasi aktual
     - Tanggal mulai aktual
     - Tanggal selesai aktual
33. **End Event:** Bimtek berhasil dibuat dan disetujui final.

### Diagram Ringkas Proses Pengajuan

```text
[Start]
   ↓
[Isi pengajuan]
   ↓
<Simpan draft atau ajukan?>
   │ Draft
   │  ↓
   │ [Simpan draft]
   │  ↓
   └─>[Edit/Lanjutkan]
   │
   │ Ajukan
   ↓
[Validasi dan simpan pengajuan]
   ↓
[Review Kepala]
   ↓
<Keputusan Kepala?>
   ├─ Tolak ───────────────>[Status ditolak] ──>[End]
   ├─ Revisi ──>[Catatan revisi]
   │                  ↓
   │              [PIC revisi]
   │                  ↓
   └──────────────────┴──>[Ajukan ulang] ─────────────┐
   │                                                  ↓
   └─ Setuju ─>[Status disetujui_kepala] ─>[Review PPK]
                                                  ↓
                                          <Keputusan PPK?>
                       ├─ Tolak ─────────>[Status ditolak] ──>[End]
                       ├─ Revisi ─>[PIC revisi] ─>[Ajukan ulang]
                       │                           ↓
                       │                    [Kembali ke Kepala]
                       └─ Setuju
                            ↓
              [Status disetujui_final]
                            ↓
                 [Data Bimtek terbentuk]
                            ↓
                          [End]
```

---

## 2. BPMN Proses Pelaksanaan Bimtek

### Pool dan Lane

1. PIC
2. Panitia
3. Koordinator RT
4. Peserta
5. Sistem

### Urutan Alur

#### Lane Sistem

1. **Start Event:** Bimtek sudah berstatus `disetujui_final`.

#### Lane PIC

2. PIC membuka detail Bimtek untuk pertama kali.
3. Sistem mengubah status dari `disetujui_final` menjadi `persiapan`.
4. PIC/Panitia melengkapi persiapan:
   - Menetapkan panitia dan fungsi panitia
   - Menetapkan pemateri
   - Memastikan data judul, lokasi, dan jadwal aktual
   - Menentukan mode pelaksanaan
   - Mengisi tautan virtual meeting untuk kegiatan online/hybrid
   - Menyusun rundown
   - Mengaktifkan atau menonaktifkan modul materi
   - Mengaktifkan atau menonaktifkan modul tugas
   - Mengaktifkan atau menonaktifkan e-sertifikat
   - Mengatur persyaratan kehadiran dan nilai tugas
   - Mengunggah surat undangan PDF

#### Lane Koordinator RT — Jalur Paralel

5. Koordinator RT melihat kebutuhan fasilitas Bimtek yang telah disetujui final.
6. Koordinator RT memproses setiap fasilitas.
7. Sistem menghitung status pemenuhan:
   - Tidak ada item terpenuhi → `belum_dipenuhi`
   - Sebagian item terpenuhi → `sebagian_dipenuhi`
   - Semua item terpenuhi → `telah_dipenuhi`

#### Lane PIC/Panitia

8. **Gateway:** Persyaratan membuka registrasi terpenuhi?
9. Persyaratan sistem antara lain:
   - PIC aktif
   - Minimal satu panitia
   - Data kegiatan lengkap
   - Jadwal valid
   - Kuota peserta lebih dari nol
   - Surat undangan telah diunggah
   - Tautan meeting tersedia untuk mode online/hybrid
   - Persyaratan dokumen tersedia jika verifikasi aktif
10. Jika belum lengkap, PIC/Panitia melengkapi persiapan dan kembali ke pemeriksaan.
11. Jika lengkap, sistem mengubah status menjadi `registrasi`.

#### Lane Peserta/Panitia

12. Peserta didaftarkan melalui:
   - Penambahan akun yang sudah ada
   - Pembuatan akun baru
   - Impor CSV
   - Tautan undangan untuk kegiatan eksternal
13. **Gateway:** Verifikasi dokumen diaktifkan?

##### Tidak Menggunakan Verifikasi

14. Status verifikasi peserta langsung menjadi `verified`.

##### Menggunakan Verifikasi

15. Peserta mengunggah dokumen persyaratan.
16. Sistem mengubah status peserta menjadi `pending`.
17. Panitia memeriksa dokumen.
18. **Gateway keputusan dokumen:**
   - **Disetujui:** Dokumen menjadi `approved`.
   - **Ditolak:** Peserta mengunggah ulang dokumen.
19. Jika seluruh dokumen wajib telah disetujui, status peserta berubah menjadi `verified`.

#### Lane Panitia

20. Menyiapkan materi jika modul materi aktif.
21. Menyiapkan tugas jika modul tugas aktif.
22. Menyiapkan pemateri.
23. Menyelesaikan penetapan jadwal aktual.

#### Lane PIC/Panitia

24. **Gateway:** Persiapan dapat diselesaikan?
25. Sistem memeriksa:
   - Minimal ada peserta
   - Tidak ada peserta berstatus `invited` atau `pending`
   - Minimal ada peserta berstatus `verified` jika verifikasi aktif
   - Tugas tersedia jika modul tugas aktif
   - Materi tersedia jika modul materi aktif
   - Pemateri tersedia
   - Jadwal aktual lengkap
   - Lokasi lengkap untuk kegiatan offline/hybrid
   - Fasilitas berstatus `telah_dipenuhi` jika diajukan
26. Jika belum sesuai, alur kembali untuk melengkapi persiapan.
27. Jika sesuai, status menjadi `persiapan_selesai`.

#### Lane Panitia

28. Membuat atau membuka minimal satu sesi absensi.

#### Lane PIC

29. **Gateway:** Bimtek siap dimulai?
30. Sistem memeriksa:
   - Status `persiapan_selesai`
   - Tanggal mulai telah tiba
   - Sesi absensi terbuka
   - Pemateri dan panitia tersedia
   - Tautan meeting tersedia untuk online/hybrid
31. Jika belum siap, alur kembali ke persiapan operasional.
32. Jika siap, PIC mengubah status menjadi `berlangsung`.

### Kegiatan Selama Bimtek Berlangsung

#### Lane Panitia

33. Mengelola sesi pembelajaran dan rundown.
34. Membuka atau menutup sesi absensi.
35. Menampilkan QR Code atau menerima bukti presensi online.
36. Menyediakan materi kepada peserta.
37. Mengelola tugas dan deadline.
38. Memeriksa jawaban peserta.
39. Memberikan nilai dan feedback.

#### Lane Peserta

40. Mengakses dan mengunduh materi.
41. Melakukan absensi:
   - Scan QR untuk offline/hybrid
   - Mengunggah bukti presensi untuk online/hybrid
42. Mengumpulkan tugas sebelum deadline.
43. Melihat nilai dan feedback.

### Penyelesaian dan Sertifikat

#### Lane Panitia/PIC

44. Menutup seluruh sesi absensi.
45. Menilai seluruh pengumpulan tugas yang masih belum memiliki nilai.
46. Sistem menghitung kelayakan sertifikat per peserta berdasarkan:
   - Persentase kehadiran
   - Kelengkapan tugas, jika tugas menjadi syarat
   - Seluruh tugas sudah dinilai, jika tugas menjadi syarat
   - Rata-rata nilai minimal tugas
47. **Gateway:** Peserta memenuhi syarat?
   - **Tidak:** Sertifikat tidak diterbitkan.
   - **Ya:** Panitia/PIC memilih peserta yang layak.
48. Panitia/PIC membuat atau generate sertifikat PDF.
49. Sistem:
   - Membuat nomor sertifikat
   - Membuat file PDF
   - Menyimpan data sertifikat

#### Lane PIC

50. Mengajukan penyelesaian kegiatan.
51. **Gateway:** Kegiatan boleh diselesaikan?
52. Sistem memeriksa:
   - Status sedang `berlangsung`
   - Tanggal selesai sudah tercapai
   - Seluruh sesi absensi telah ditutup
   - Semua pengumpulan tugas telah dinilai
   - Seluruh peserta yang layak dan terverifikasi telah diproses sertifikatnya, jika e-sertifikat aktif
53. Jika belum sesuai, PIC/Panitia memperbaiki data.
54. Jika sesuai, status berubah menjadi `selesai`.
55. Bimtek dikunci dari perubahan operasional.

#### Lane Peserta

56. Membuka menu Sertifikat.
57. Sistem memeriksa kepemilikan sertifikat.
58. Peserta melihat pratinjau.
59. Peserta mengunduh sertifikat PDF.
60. **Intermediate End Event:** Peserta memperoleh sertifikat.

#### Lane PIC/Panitia

61. Membuka menu Laporan.
62. Memilih Bimtek terkait.
63. Memilih jenis laporan:
   - Rekap peserta
   - Rekap absensi
   - Rekap nilai
   - Laporan kegiatan
   - Ekspor peserta CSV/Excel
   - Ekspor absensi CSV/Excel
64. Sistem menghasilkan dan mengunduh laporan.
65. **End Event:** Laporan dapat diakses oleh PIC/Panitia.

### Diagram Ringkas Proses Pelaksanaan

```text
[Start: Bimtek disetujui final]
   ↓
[PIC membuka detail Bimtek]
   ↓
[Sistem mengubah status ke Persiapan]
   ↓
┌──────────────────────┬────────────────────────┐
│ PIC/Panitia          │ Koordinator RT         │
│ Lengkapi persiapan   │ Proses fasilitas       │
│ + Surat              │ + Catatan pemenuhan    │
│ + Panitia/Pemateri   │                        │
└──────────────────────┴────────────────────────┘
   ↓
<Persyaratan registrasi lengkap?>
   ├─ Tidak ──>[Lengkapi data] ───────────────┐
   └─ Ya                                      │
        ↓                                     │
[Status Registrasi]  <────────────────────────┘
   ↓
[Tambah/daftar peserta]
   ↓
<Verifikasi dokumen aktif?>
   ├─ Tidak ──>[Peserta verified]
   └─ Ya
        ↓
      [Peserta upload dokumen]
        ↓
      [Panitia periksa]
        ↓
      <Dokumen disetujui?>
         ├─ Tidak ──>[Upload ulang]
         └─ Ya ──>[Peserta verified]
                         ↓
[Siapkan materi, tugas, pemateri, jadwal dan logistik]
                         ↓
<Seluruh persiapan lengkap?>
   ├─ Tidak ──>[Lengkapi persiapan]
   └─ Ya
        ↓
[Status Persiapan Selesai]
        ↓
[Buka sesi absensi]
        ↓
<Siap mulai?>
   ├─ Belum ──>[Tunggu/lengkapi]
   └─ Ya
        ↓
[Status Berlangsung]
        ↓
┌───────────────────────┬────────────────────────┐
│ Peserta               │ Panitia                │
│ Akses materi          │ Kelola sesi absensi    │
│ Absensi               │ Periksa tugas          │
│ Kumpulkan tugas       │ Memberi nilai          │
└───────────────────────┴────────────────────────┘
        ↓
[Tutup seluruh sesi absensi]
        ↓
[Nilai seluruh tugas]
        ↓
<Sertifikat aktif?>
   ├─ Tidak
   └─ Ya
        ↓
  [Hitung kelayakan peserta]
        ↓
  [Generate sertifikat peserta layak]
        ↓
<Penuhi syarat penyelesaian?>
   ├─ Tidak ──>[Perbaiki/selesaikan data]
   └─ Ya
        ↓
[Status Selesai]
        ↓
┌─────────────────────────────┬───────────────────────────┐
│ Peserta                     │ PIC/Panitia               │
│ Pratinjau sertifikat        │ Pilih jenis laporan       │
│ Unduh sertifikat            │ Unduh laporan             │
└─────────────────────────────┴───────────────────────────┘
                              ↓
                            [End]
```

---

## Catatan Penting agar BPMN Sesuai Sistem Saat Ini

1. Persetujuan PPK langsung mengubah status menjadi `disetujui_final`; tidak ada langkah terpisah yang membuat record Bimtek baru.
2. Ketika PIC membuka detail Bimtek, sistem mengubah status menjadi `persiapan` melalui proses GET.
3. Revisi setelah PPK selalu kembali ke proses `diajukan`, sehingga harus diperiksa ulang oleh Kepala.
4. Koordinator RT berjalan paralel setelah persetujuan final, tetapi logistik wajib selesai sebelum persiapan dinyatakan selesai.
5. Sertifikat harus sudah diproses sebelum Bimtek dapat diubah menjadi `selesai`.
6. Peserta yang memenuhi syarat dapat mengunduh sertifikat miliknya sendiri.
7. PIC/Panitia hanya dapat mengakses laporan Bimtek tempat mereka terlibat.
8. Admin IT, Kepala, dan PPK dapat mengakses laporan lintas Bimtek, sedangkan Peserta tidak memiliki menu laporan.
