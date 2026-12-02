<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Baru</title>
    <style>
        @include('emails.partials.styles')
    </style>
</head>
<body>
    <table class="email-wrapper" role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding: 28px 16px;">
                <table class="email-card" role="presentation" cellpadding="0" cellspacing="0">
                    @include('emails.partials.header', ['title' => 'Reset Kata Sandi'])

                    <tr>
                        <td class="email-content">
                            <p class="salutation">Yth. <strong>{{ $user->name }}</strong>,</p>
                            <p class="paragraph">
                                Kata sandi akun SI Bimtek Anda telah diatur ulang oleh administrator. Gunakan kredensial berikut untuk masuk.
                            </p>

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
                                Segera ganti kata sandi sementara melalui menu Profil setelah berhasil masuk.
                            </div>

                            <p class="paragraph muted">
                                Jika Anda tidak meminta pengaturan ulang kata sandi, segera hubungi administrator SI Bimtek.
                            </p>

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
