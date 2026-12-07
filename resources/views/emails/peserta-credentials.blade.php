<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Akun SI Bimtek</title>
    <style>
        @include('emails.partials.styles')
    </style>
</head>
<body>
    <table class="email-wrapper" role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding: 28px 16px;">
                <table class="email-card" role="presentation" cellpadding="0" cellspacing="0">
                    @include('emails.partials.header', ['title' => 'Informasi Akun SI Bimtek'])

                    <tr>
                        <td class="email-content">
                            <p class="salutation">Yth. <strong>{{ $user->name }}</strong>,</p>

                            @if($bimtek)
                                <p class="paragraph">
                                    Akun Anda telah dibuat dan terdaftar pada kegiatan Bimbingan Teknis berikut.
                                </p>
                                <div class="info-box">
                                    <h2 class="section-title">{{ $bimtek->judul_final ?? $bimtek->judul_rencana ?? $bimtek->judul }}</h2>
                                    <table class="info-table" role="presentation">
                                        @if($bimtek->tanggal_mulai)
                                            <tr>
                                                <td class="info-label">Tanggal</td>
                                                <td class="info-value">
                                                    {{ \Carbon\Carbon::parse($bimtek->tanggal_mulai)->isoFormat('D MMMM YYYY') }}
                                                    @if($bimtek->tanggal_selesai && $bimtek->tanggal_selesai != $bimtek->tanggal_mulai)
                                                        s.d. {{ \Carbon\Carbon::parse($bimtek->tanggal_selesai)->isoFormat('D MMMM YYYY') }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                        @if($bimtek->lokasi_aktual || $bimtek->lokasi_rencana || $bimtek->lokasi)
                                            <tr>
                                                <td class="info-label">Lokasi</td>
                                                <td class="info-value">{{ $bimtek->lokasi_aktual ?? $bimtek->lokasi_rencana ?? $bimtek->lokasi }}</td>
                                            </tr>
                                        @endif
                                    </table>
                                </div>

                                @if($bimtek->file_surat_undangan_path && \Illuminate\Support\Facades\Storage::disk(config('filesystems.upload_disk'))->exists($bimtek->file_surat_undangan_path))
                                    <div class="notice notice-success">
                                        <strong>Surat undangan terlampir</strong>
                                        Surat undangan resmi tersedia pada lampiran email dalam format PDF.
                                    </div>
                                @endif
                            @else
                                <p class="paragraph">
                                    Akun SI Bimtek BBPMP Provinsi Sumatera Barat telah berhasil dibuat untuk Anda.
                                </p>
                            @endif

                            <div class="info-box">
                                <h2 class="small-title">Kredensial Akun</h2>
                                <table class="credential-table" role="presentation">
                                    <tr>
                                        <td class="credential-label">Email</td>
                                        <td><span class="credential-value">{{ $user->email }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="credential-label">Kata sandi</td>
                                        <td><span class="credential-value">{{ $password }}</span></td>
                                    </tr>
                                </table>
                            </div>

                            <div class="notice notice-warning">
                                <strong>Penting untuk keamanan akun</strong>
                                Segera ganti kata sandi sementara melalui menu Profil setelah pertama kali berhasil masuk.
                            </div>

                            <div class="button-wrap">
                                <a href="{{ url('/login') }}" target="_blank" rel="noopener" class="email-button">Masuk ke SI Bimtek</a>
                            </div>
                        </td>
                    </tr>

                    @include('emails.partials.footer')
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
