<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Verifikasi Dokumen</title>
    <style>
        @include('emails.partials.styles')
    </style>
</head>
<body>
    <table class="email-wrapper" role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding: 28px 16px;">
                <table class="email-card" role="presentation" cellpadding="0" cellspacing="0">
                    @include('emails.partials.header', ['title' => 'Hasil Verifikasi Dokumen'])

                    <tr>
                        <td class="email-content">
                            <p class="salutation">Yth. <strong>{{ $peserta->name ?? 'Peserta' }}</strong>,</p>

                            @if($status === 'verified')
                                <span class="status-badge status-success">Dokumen disetujui</span>
                                <p class="paragraph">
                                    Dokumen persyaratan Anda telah diperiksa dan dinyatakan lengkap serta memenuhi syarat.
                                </p>

                                <div class="info-box">
                                    <h2 class="section-title">{{ $bimtek->judul_final ?? $bimtek->judul_rencana }}</h2>
                                    <p style="margin: 0; color: #166534; font-size: 13px; font-weight: 700;">
                                        Status: Dokumen terverifikasi
                                    </p>
                                </div>

                                <p class="paragraph">Anda sekarang dapat mengakses fasilitas kegiatan berikut:</p>
                                <ul class="step-list">
                                    <li>Pengisian presensi kegiatan.</li>
                                    <li>Pengunduhan modul dan materi.</li>
                                    <li>Pengumpulan tugas.</li>
                                    <li>Pengunduhan sertifikat setelah memenuhi ketentuan kelulusan.</li>
                                </ul>

                                <div class="button-wrap">
                                    <a href="{{ route('login') }}" target="_blank" rel="noopener" class="email-button">Masuk ke Dasbor</a>
                                </div>
                            @else
                                <span class="status-badge status-danger">Dokumen perlu diperbaiki</span>
                                <p class="paragraph">
                                    Hasil pemeriksaan menunjukkan bahwa dokumen persyaratan Anda masih perlu dilengkapi atau diperbaiki.
                                </p>

                                <div class="info-box">
                                    <h2 class="section-title">{{ $bimtek->judul_final ?? $bimtek->judul_rencana }}</h2>
                                    <p style="margin: 0; color: #b91c1c; font-size: 13px; font-weight: 700;">
                                        Status: Perlu perbaikan
                                    </p>

                                    @if(!empty($catatan))
                                        <div class="notice notice-danger" style="margin: 14px 0 0;">
                                            <strong>Catatan dari panitia</strong>
                                            {{ $catatan }}
                                        </div>
                                    @endif
                                </div>

                                <h3 class="small-title">Langkah perbaikan</h3>
                                <ol class="step-list">
                                    <li>Siapkan dokumen yang sesuai dengan catatan panitia.</li>
                                    <li>Masuk ke SI Bimtek dan buka halaman verifikasi dokumen.</li>
                                    <li>Unggah kembali dokumen yang telah diperbaiki.</li>
                                    <li>Tunggu hasil pemeriksaan ulang dari panitia.</li>
                                </ol>

                                <div class="button-wrap">
                                    <a href="{{ $uploadUrl ?? route('login') }}" target="_blank" rel="noopener" class="email-button email-button-danger">Unggah Ulang Dokumen</a>
                                </div>
                            @endif
                        </td>
                    </tr>

                    @include('emails.partials.footer')
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
