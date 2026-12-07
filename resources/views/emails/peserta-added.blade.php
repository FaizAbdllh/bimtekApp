<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Kepesertaan Bimtek</title>
    <style>
        @include('emails.partials.styles')
    </style>
</head>
<body>
    <table class="email-wrapper" role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding: 28px 16px;">
                <table class="email-card" role="presentation" cellpadding="0" cellspacing="0">
                    @include('emails.partials.header', ['title' => 'Konfirmasi Kepesertaan Bimtek'])

                    <tr>
                        <td class="email-content">
                            <p class="salutation">Yth. <strong>{{ $peserta->name }}</strong>,</p>
                            <p class="paragraph">
                                Anda telah terdaftar sebagai peserta pada kegiatan Bimbingan Teknis berikut.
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
                                    @if($bimtek->deskripsi)
                                        <tr>
                                            <td class="info-label">Keterangan</td>
                                            <td>{{ $bimtek->deskripsi }}</td>
                                        </tr>
                                    @endif
                                </table>
                            </div>

                            <p class="paragraph">
                                Masuk ke SI Bimtek untuk melihat jadwal, materi, dan informasi kegiatan.
                            </p>

                            @if($bimtek->file_surat_undangan_path && \Illuminate\Support\Facades\Storage::disk(config('filesystems.upload_disk'))->exists($bimtek->file_surat_undangan_path))
                                <div class="notice notice-success">
                                    <strong>Surat undangan terlampir</strong>
                                    Surat undangan resmi tersedia pada lampiran email dalam format PDF.
                                </div>
                            @endif

                            <div class="button-wrap">
                                <a href="{{ $loginUrl }}" target="_blank" rel="noopener" class="email-button">Masuk ke SI Bimtek</a>
                            </div>

                            <p class="paragraph muted">
                                Harap hadir tepat waktu dan menghubungi panitia melalui kontak pada surat undangan apabila membutuhkan bantuan.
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
