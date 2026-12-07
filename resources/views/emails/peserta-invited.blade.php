<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Bimbingan Teknis</title>
    <style>
        @include('emails.partials.styles')
    </style>
</head>
<body>
    <table class="email-wrapper" role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding: 28px 16px;">
                <table class="email-card" role="presentation" cellpadding="0" cellspacing="0">
                    @include('emails.partials.header', ['title' => 'Undangan Bimbingan Teknis'])

                    <tr>
                        <td class="email-content">
                            <p class="salutation">Yth. <strong>{{ $peserta->name }}</strong>,</p>
                            <p class="paragraph">
                                Anda terdaftar sebagai calon peserta pada kegiatan Bimbingan Teknis berikut.
                            </p>

                            <div class="info-box">
                                <h2 class="section-title">{{ $bimtek->judul_final ?? $bimtek->judul_rencana ?? $bimtek->judul }}</h2>
                                <table class="info-table" role="presentation">
                                    <tr>
                                        <td class="info-label">Tanggal mulai</td>
                                        <td class="info-value">{{ \Carbon\Carbon::parse($bimtek->tanggal_mulai)->isoFormat('dddd, D MMMM YYYY') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Tanggal selesai</td>
                                        <td class="info-value">{{ \Carbon\Carbon::parse($bimtek->tanggal_selesai)->isoFormat('dddd, D MMMM YYYY') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="info-label">Lokasi</td>
                                        <td class="info-value">{{ $bimtek->lokasi_aktual ?? $bimtek->lokasi_rencana ?? $bimtek->lokasi ?? 'Akan diinformasikan panitia' }}</td>
                                    </tr>
                                </table>
                            </div>

                            <div class="notice notice-warning">
                                <strong>Verifikasi dokumen diperlukan</strong>
                                Lengkapi dokumen persyaratan sebelum mengikuti kegiatan dan mengisi presensi.
                            </div>

                            @if($bimtek->file_surat_undangan_path && \Illuminate\Support\Facades\Storage::disk(config('filesystems.upload_disk'))->exists($bimtek->file_surat_undangan_path))
                                <div class="notice notice-success">
                                    <strong>Surat undangan terlampir</strong>
                                    Surat undangan resmi tersedia pada lampiran email dalam format PDF.
                                </div>
                            @endif

                            <h3 class="small-title">Tahapan verifikasi</h3>
                            <ol class="step-list">
                                <li>Buka halaman unggah dokumen.</li>
                                <li>Unggah seluruh dokumen persyaratan yang diminta.</li>
                                <li>Tunggu pemeriksaan dokumen oleh panitia.</li>
                                <li>Masuk dan gunakan fitur kegiatan setelah dokumen disetujui.</li>
                            </ol>

                            <div class="button-wrap">
                                <a href="{{ $uploadUrl }}" target="_blank" rel="noopener" class="email-button">Unggah Dokumen</a>
                            </div>

                            <p class="paragraph muted">
                                Mohon selesaikan proses verifikasi sebelum kegiatan dimulai agar kepesertaan dapat diproses tepat waktu.
                            </p>
                        </td>
                    </tr>

                    @include('emails.partials.footer')
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
