<x-app-layout>
    <x-slot name="header">
        Detail Ruang Kelas Bimtek
    </x-slot>

    @php
        /* ============ Kelas Tailwind yang dipakai berulang ============ */
        $focusRing = 'focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2';
        $btnPrimary = "inline-flex items-center justify-center px-4 py-2 text-sm font-semibold rounded-lg transition-colors bg-primary-600 hover:bg-primary-800 text-white {$focusRing}";
        $btnSecondary = "inline-flex items-center justify-center px-4 py-2 text-sm font-semibold rounded-lg transition-colors bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 {$focusRing}";
        $btnDangerOutline = "inline-flex items-center justify-center px-4 py-2 text-sm font-semibold rounded-lg transition-colors bg-white border border-red-300 text-red-700 hover:bg-red-50 {$focusRing}";
        $btnSmall = "inline-flex shrink-0 items-center px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 {$focusRing}";
        $btnGhost = 'inline-flex items-center px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors';
        $link = 'text-sm font-medium text-primary-600 hover:text-primary-800 transition-colors';
        $linkDanger = 'text-sm font-medium text-red-600 hover:text-red-800 transition-colors';

        $card = 'overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm';
        $cardHead = 'flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-4';
        $cardTitle = 'text-lg font-bold text-gray-800';
        $sectionTitle = 'text-base font-bold text-gray-800';
        $tabHead = 'mb-5 flex flex-col gap-2 border-b border-gray-200 pb-4 sm:flex-row sm:items-center sm:justify-between';
        $row = 'flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3';
        $empty = 'py-6 text-center text-sm text-gray-500';
        $badge = 'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold';
        $avatar = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold';
        $dt = 'text-xs text-gray-500';
        $dd = 'mt-1 text-sm font-medium text-gray-900';
        $label = 'block text-sm font-semibold text-gray-700';
        $input = 'mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500';
        $switchTrack = "relative h-6 w-11 rounded-full bg-gray-300 transition-colors duration-200 ease-in-out peer-focus:ring-2 peer-focus:ring-primary-500 peer-focus:ring-offset-2 peer-checked:bg-primary-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform after:duration-200 after:content-[''] peer-checked:after:translate-x-5";

        /* ============ Status & hak akses ============ */
        $statusColors = [
            'disetujui_final' => 'bg-gray-100 text-gray-800',
            'persiapan' => 'bg-yellow-100 text-yellow-800',
            'registrasi' => 'bg-primary-100 text-primary-800',
            'persiapan_selesai' => 'bg-secondary-100 text-secondary-800',
            'berlangsung' => 'bg-green-100 text-green-800',
            'selesai' => 'bg-green-100 text-green-800',
            'dibatalkan' => 'bg-red-100 text-red-800',
        ];
        $statusLabels = [
            'disetujui_final' => 'Disetujui',
            'persiapan' => 'Persiapan',
            'registrasi' => 'Registrasi',
            'persiapan_selesai' => 'Persiapan Selesai',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $canManage = ! $bimtek->isLocked()
            && ($bimtek->pic_user_id === auth()->id() || $bimtek->panitia()->where('user_id', auth()->id())->exists() || auth()->user()->isAdminIt());
        $isPic = $bimtek->pic_user_id === auth()->id();

        /* ============ Verifikasi dokumen peserta ============ */
        $isPeserta = $bimtek->peserta->contains(auth()->id());
        if ($isPeserta && $bimtek->butuh_verifikasi_dokumen) {
            $pesertaPivot = Illuminate\Support\Facades\DB::table('bimtek_pesertas')
                ->where('bimtek_id', $bimtek->id)
                ->where('user_id', auth()->id())
                ->first();
            $statusVerifikasi = $pesertaPivot ? $pesertaPivot->status_verifikasi : 'pending';
        } else {
            $statusVerifikasi = null;
        }
        $isLocked = $isPeserta && $bimtek->butuh_verifikasi_dokumen && $statusVerifikasi !== 'verified';

        /* ============ Periode ============ */
        $tglMulai = $bimtek->tanggal_mulai_aktual ?? $bimtek->tanggal_mulai_rencana;
        $tglSelesai = $bimtek->tanggal_selesai_aktual;

        /* ============ Daftar tab ============ */
        $tabs = [
            'ringkasan' => 'Ringkasan',
            'administrasi' => 'Administrasi',
        ];
        if ($bimtek->has_materi) { $tabs['materi'] = 'Materi'; }
        if ($bimtek->has_tugas && $bimtek->status !== 'dibatalkan') { $tabs['tugas'] = 'Penugasan'; }
        if ($bimtek->status !== 'dibatalkan') { $tabs['absensi'] = 'Presensi'; }
        $tabs['peserta_tab'] = 'Peserta';
        if ($bimtek->has_sertifikat) { $tabs['sertifikat'] = 'Sertifikat'; }
    @endphp

    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <x-back-link :href="route('bimtek.index')" label="Kembali ke Daftar Kelas" />

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
                {{-- ============ KOLOM UTAMA ============ --}}
                <div class="min-w-0 space-y-6 lg:col-span-2">

                    {{-- Kartu header: identitas, ringkasan, tahapan --}}
                    <div class="{{ $card }}">
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <span class="{{ $badge }} {{ $statusColors[$bimtek->status] ?? 'bg-gray-100 text-gray-800' }}">
                                        {{ $statusLabels[$bimtek->status] ?? ucfirst($bimtek->status) }}
                                    </span>
                                    <h2 class="mt-2 text-xl font-bold text-gray-800">
                                        {{ $bimtek->judul_final ?? $bimtek->judul_rencana }}
                                    </h2>
                                </div>

                                @if($canManage && !auth()->user()->isAdminIt() && $bimtek->isEditable())
                                    <a href="{{ route('bimtek.edit', $bimtek->id) }}" class="{{ $btnSmall }}">Edit Data</a>
                                @endif
                            </div>

                            <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-gray-200 pt-5 sm:grid-cols-3">
                                <div>
                                    <dt class="{{ $dt }}">Mode pelaksanaan</dt>
                                    <dd class="mt-1">
                                        <span class="{{ $badge }} bg-gray-100 text-gray-800">{{ $bimtek->mode_pelaksanaan_label }}</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="{{ $dt }}">Lokasi pelaksanaan</dt>
                                    <dd class="{{ $dd }}">{{ $bimtek->lokasi_aktual ?? $bimtek->tempat_kegiatan_rencana ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="{{ $dt }}">Periode pelaksanaan</dt>
                                    <dd class="{{ $dd }}">
                                        @if($tglMulai)
                                            {{ $tglMulai->locale('id')->translatedFormat('d M Y') }}
                                            @if($tglSelesai && !$tglSelesai->isSameDay($tglMulai))
                                                - {{ $tglSelesai->locale('id')->translatedFormat('d M Y') }}
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="{{ $dt }}">Alokasi anggaran DIPA</dt>
                                    <dd class="{{ $dd }}">Rp {{ number_format($bimtek->kebutuhanAnggarans->sum('total_biaya') ?? 0, 0, ',', '.') }}</dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="{{ $dt }}">Sumber dana</dt>
                                    <dd class="{{ $dd }} break-words">{{ $bimtek->sumber_pembiayaan ?? '-' }}</dd>
                                </div>
                            </dl>

                            {{-- Link virtual meeting (hanya relevan untuk online/hybrid) --}}
                            @if($bimtek->virtual_meeting_url || in_array($bimtek->mode_pelaksanaan, ['online', 'hybrid']))
                                <div class="mt-4 border-t border-gray-200 pt-4">
                                    <div class="{{ $dt }}">Link virtual meeting</div>
                                    @if($bimtek->virtual_meeting_url)
                                        <a href="{{ $bimtek->virtual_meeting_url }}" target="_blank" rel="noopener"
                                           class="{{ $link }} mt-1 inline-block break-all">
                                            {{ $bimtek->virtual_meeting_url }}
                                        </a>
                                        @if($canManage)
                                            <div class="mt-2 flex flex-wrap gap-2" x-data="{ copied: false }">
                                                <button type="button"
                                                        @click="navigator.clipboard.writeText(@js($bimtek->virtual_meeting_url)); copied = true; setTimeout(() => copied = false, 2000)"
                                                        class="{{ $btnSmall }}">
                                                    <span x-text="copied ? 'Tersalin' : 'Salin Link'">Salin Link</span>
                                                </button>
                                                @if($bimtek->status === 'persiapan')
                                                    <button type="button" @click="$dispatch('open-modal', 'virtual-meeting-modal')" class="{{ $btnSmall }}">Ubah Link</button>
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <span class="text-sm text-gray-500">Belum ditentukan.</span>
                                            @if($canManage && $bimtek->status === 'persiapan')
                                                <button type="button" x-data @click="$dispatch('open-modal', 'virtual-meeting-modal')" class="{{ $link }}">Tambahkan Link</button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Tahapan & aksi operasional (PIC / panitia) --}}
                        @if($canManage)
                            @php
                                $tahapan = [
                                    'persiapan'         => 'Persiapan',
                                    'registrasi'        => 'Registrasi',
                                    'persiapan_selesai' => 'Persiapan Selesai',
                                    'berlangsung'       => 'Berlangsung',
                                    'selesai'           => 'Selesai',
                                ];
                                $dibatalkan = $bimtek->status === 'dibatalkan';
                                $idxAktif   = array_search($bimtek->status, array_keys($tahapan));
                                $idxAktif   = $idxAktif === false ? -1 : $idxAktif;
                                $semuaSelesai = $bimtek->status === 'selesai';
                            @endphp

                            <div class="border-t border-gray-200 bg-gray-50 px-6 py-5">
                                <h3 class="{{ $sectionTitle }} mb-4">Tahapan kegiatan</h3>

                                @if($dibatalkan)
                                    <div class="mb-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-800">
                                        <i class="fas fa-ban mr-1"></i> <span class="font-semibold">Pelaksanaan Bimtek ini telah dibatalkan.</span>
                                    </div>
                                @endif

                                <ol class="mb-5 flex w-full items-start {{ $dibatalkan ? 'opacity-50' : '' }}">
                                    @foreach($tahapan as $key => $label)
                                        @php
                                            $i        = $loop->index;
                                            $selesai  = !$dibatalkan && ($i < $idxAktif || $semuaSelesai);
                                            $aktif    = !$dibatalkan && !$semuaSelesai && $i === $idxAktif;
                                            $tercapai = !$dibatalkan && $i <= $idxAktif;
                                        @endphp
                                        <li class="relative flex flex-1 flex-col items-center text-center" @if($aktif) aria-current="step" @endif>
                                            @if(!$loop->first)
                                                <div class="absolute top-4 -left-1/2 h-0.5 w-full {{ $tercapai ? 'bg-primary-600' : 'bg-gray-200' }}"></div>
                                            @endif

                                            <div class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold
                                                {{ $selesai ? 'bg-primary-600 text-white' : ($aktif ? 'bg-white text-primary-600 border-2 border-primary-600 ring-4 ring-primary-100' : 'bg-white text-gray-500 border-2 border-gray-200') }}">
                                                @if($selesai)
                                                    <i class="fas fa-check text-xs"></i>
                                                @else
                                                    {{ $i + 1 }}
                                                @endif
                                            </div>

                                            <span class="mt-2 px-1 text-xs leading-tight {{ $aktif ? 'font-bold text-primary-700' : ($selesai ? 'font-medium text-gray-700' : 'text-gray-500') }}">
                                                {{ $label }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ol>

                                {{-- Pesan dari controller --}}
                                @if(session('error'))
                                    <div class="mb-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-800">
                                        <strong class="font-semibold"><i class="fas fa-exclamation-circle mr-1"></i> Transisi Ditolak:</strong> {{ session('error') }}
                                    </div>
                                @endif

                                @if(session('error_validasi'))
                                    <div class="mb-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-800">
                                        <span class="font-semibold"><i class="fas fa-clipboard-list mr-1"></i> Peralihan status ditolak karena syarat berikut belum terpenuhi:</span>
                                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
                                            @foreach(session('error_validasi') as $errorMessage)
                                                <li>{{ $errorMessage }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if(session('success'))
                                    <div class="mb-4 rounded-lg border border-green-100 bg-green-50 p-3 text-sm text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                                    </div>
                                @endif

                                @if($transitionReadiness)
                                    <div class="mb-5 rounded-lg border {{ $transitionReadiness['allowed'] ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50' }} p-4">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <h4 class="text-sm font-semibold {{ $transitionReadiness['allowed'] ? 'text-green-900' : 'text-amber-900' }}">
                                                    Kesiapan menuju tahap berikutnya
                                                </h4>
                                                <p class="mt-1 text-xs {{ $transitionReadiness['allowed'] ? 'text-green-800' : 'text-amber-800' }}">
                                                    {{ $transitionReadiness['fulfilled_count'] }} dari {{ $transitionReadiness['total_count'] }} syarat telah terpenuhi.
                                                </p>
                                            </div>
                                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $transitionReadiness['allowed'] ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $transitionReadiness['allowed'] ? 'Siap dilanjutkan' : 'Belum siap' }}
                                            </span>
                                        </div>

                                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                                            @foreach($transitionReadiness['requirements'] as $requirement)
                                                <li class="flex items-start gap-2 rounded-md border bg-white px-3 py-2 text-sm {{ $requirement['fulfilled'] ? 'border-green-200' : 'border-red-200' }}">
                                                    <i class="fas {{ $requirement['fulfilled'] ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600' }} mt-0.5"></i>
                                                    <div>
                                                        <p class="{{ $requirement['fulfilled'] ? 'text-gray-700' : 'font-medium text-red-800' }}">{{ $requirement['label'] }}</p>
                                                        @unless($requirement['fulfilled'])
                                                            <p class="mt-0.5 text-xs leading-relaxed text-red-700">{{ $requirement['error'] }}</p>
                                                        @endunless
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-3">
                                    @if($bimtek->status === 'persiapan')
                                        <form action="{{ route('bimtek.update-status', $bimtek->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="registrasi">
                                            <button type="submit" class="{{ $transitionReadiness['allowed'] ? $btnPrimary : $btnSecondary }}" @disabled(!$transitionReadiness['allowed']) onclick="return confirm('Apakah Anda yakin ingin membuka fase pendaftaran peserta?')">Buka Registrasi Peserta</button>
                                        </form>
                                    @endif

                                    @if($bimtek->status === 'registrasi')
                                        <form action="{{ route('bimtek.update-status', $bimtek->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="persiapan_selesai">
                                            <button type="submit" class="{{ $transitionReadiness['allowed'] ? $btnPrimary : $btnSecondary }}" @disabled(!$transitionReadiness['allowed']) onclick="return confirm('Kunci pendaftaran dan selesaikan tahapan persiapan?')">Selesaikan Persiapan</button>
                                        </form>
                                    @endif

                                    @if($bimtek->status === 'persiapan_selesai')
                                        <form action="{{ route('bimtek.update-status', $bimtek->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="berlangsung">
                                            <button type="submit" class="{{ $transitionReadiness['allowed'] ? $btnPrimary : $btnSecondary }}" @disabled(!$transitionReadiness['allowed']) onclick="return confirm('Mulai pelaksanaan kegiatan Bimtek sekarang?')">Mulai Kick-Off Kegiatan</button>
                                        </form>
                                    @endif

                                    @if($bimtek->status === 'berlangsung')
                                        <form action="{{ route('bimtek.update-status', $bimtek->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="selesai">
                                            <button type="submit" class="{{ $transitionReadiness['allowed'] ? $btnPrimary : $btnSecondary }}" @disabled(!$transitionReadiness['allowed']) onclick="return confirm('Selesaikan kelas? Seluruh rekap matriks nilai akan dikunci untuk penerbitan sertifikat.')">Tutup &amp; Selesaikan Kelas</button>
                                        </form>
                                    @endif

                                    {{-- Pembatalan: hanya PIC utama, dipisahkan dari aksi utama --}}
                                    @if($isPic && in_array($bimtek->status, ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung']))
                                        <form action="{{ route('bimtek.update-status', $bimtek->id) }}" method="POST" class="sm:ml-auto">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dibatalkan">
                                            <button type="submit" class="{{ $btnDangerOutline }}" onclick="return confirm('Apakah Anda yakin ingin MEMBATALKAN pelaksanaan bimtek ini?')">Batalkan Pelaksanaan</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Peringatan verifikasi dokumen untuk peserta --}}
                    @if($isLocked)
                        <div class="rounded-xl border border-yellow-100 bg-yellow-50 p-4 text-sm text-yellow-800">
                            <h3 class="text-sm font-semibold">
                                @if($statusVerifikasi === 'pending')
                                    Dokumen persyaratan menunggu pemeriksaan panitia
                                @else
                                    Berkas persyaratan administrasi belum lengkap atau ditolak
                                @endif
                            </h3>
                            <p class="mt-1">
                                @if($statusVerifikasi === 'pending')
                                    Berkas Anda sedang diperiksa oleh tim pokja. Presensi dan pengerjaan tugas akan terbuka setelah berkas dinyatakan sah.
                                @else
                                    Lampirkan berkas persyaratan (Surat Tugas / SPPD resmi) terlebih dahulu agar dapat mengikuti kegiatan ini.
                                @endif
                            </p>
                            <a href="{{ route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id) }}" class="{{ $btnPrimary }} mt-3">Unggah Berkas</a>
                        </div>
                    @endif

                    {{-- Pengaturan kelas (gabungan konfigurasi penugasan & sertifikat) --}}
                    @if($canManage)
                        <div class="{{ $card }}">
                            <div class="border-b border-gray-200 px-6 py-4">
                                <h3 class="{{ $cardTitle }}">Pengaturan kelas</h3>
                                <p class="mt-0.5 text-sm text-gray-500">
                                    Kebutuhan materi dapat diubah selama <span class="font-semibold">Persiapan atau Registrasi</span>. Fitur tugas dan sertifikat dikunci setelah Persiapan.
                                </p>
                            </div>

                            <div class="divide-y divide-gray-200">
                                <form action="{{ route('bimtek.toggle-materi', $bimtek->id) }}" method="POST" class="flex items-center justify-between gap-4 px-6 py-4">
                                    @csrf
                                    @method('PATCH')
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-semibold text-gray-800">Materi kegiatan</h4>
                                        <p class="mt-0.5 text-sm text-gray-500">Wajibkan minimal satu berkas materi sebelum persiapan dinyatakan selesai.</p>
                                    </div>
                                    <label class="relative inline-flex shrink-0 items-center {{ !in_array($bimtek->status, ['persiapan', 'registrasi']) ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                        <input type="checkbox" name="has_materi" value="1" class="peer sr-only"
                                               aria-label="Wajibkan materi kegiatan"
                                               {{ $bimtek->has_materi ? 'checked' : '' }}
                                               {{ !in_array($bimtek->status, ['persiapan', 'registrasi']) ? 'disabled' : '' }}
                                               onchange="this.form.submit()">
                                        <div class="{{ $switchTrack }}"></div>
                                        <span class="ml-3 w-16 text-sm font-semibold {{ $bimtek->has_materi ? 'text-primary-700' : 'text-gray-500' }}">
                                            {{ $bimtek->has_materi ? 'Wajib' : 'Tidak' }}
                                        </span>
                                    </label>
                                </form>

                                <form action="{{ route('bimtek.toggle-tugas', $bimtek->id) }}" method="POST" class="flex items-center justify-between gap-4 px-6 py-4">
                                    @csrf
                                    @method('PATCH')
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-semibold text-gray-800">Penugasan peserta</h4>
                                        <p class="mt-0.5 text-sm text-gray-500">Aktifkan modul pengumpulan dan penilaian tugas. Pengaruhnya terhadap sertifikat diatur terpisah.</p>
                                        @if($bimtek->has_tugas && $bimtek->status !== 'dibatalkan')
                                            <p class="mt-1 text-xs text-primary-700">Unggah minimal satu tugas di tab Penugasan sebelum acara dimulai.</p>
                                        @endif
                                    </div>
                                    <label class="relative inline-flex shrink-0 items-center {{ $bimtek->status !== 'persiapan' ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                        <input type="checkbox" name="has_tugas" value="1" class="peer sr-only"
                                               aria-label="Aktifkan penugasan peserta"
                                               {{ $bimtek->has_tugas ? 'checked' : '' }}
                                               {{ $bimtek->status !== 'persiapan' ? 'disabled' : '' }}
                                               onchange="this.form.submit()">
                                        <div class="{{ $switchTrack }}"></div>
                                        <span class="ml-3 w-16 text-sm font-semibold {{ $bimtek->has_tugas ? 'text-primary-700' : 'text-gray-500' }}">
                                            {{ $bimtek->has_tugas ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </label>
                                </form>

                                @if($bimtek->has_tugas && $bimtek->has_sertifikat && !auth()->user()->isAdminIt())
                                    <form action="{{ route('bimtek.kriteria-tugas', $bimtek->id) }}" method="POST" class="px-6 py-4">
                                        @csrf
                                        @method('PATCH')
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                            <div class="min-w-0 flex-1">
                                                <h4 class="text-sm font-semibold text-gray-800">Kriteria tugas pada sertifikat</h4>
                                                <p class="mt-0.5 text-sm text-gray-500">Jika aktif, seluruh tugas harus terkumpul dan dinilai sebelum peserta dinyatakan lulus.</p>

                                                <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                                                    <input type="hidden" name="syarat_tugas_wajib" value="0">
                                                    <input type="checkbox" name="syarat_tugas_wajib" value="1"
                                                           class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                                           {{ old('syarat_tugas_wajib', $bimtek->syarat_tugas_wajib) ? 'checked' : '' }}
                                                           {{ $bimtek->status !== 'persiapan' ? 'disabled' : '' }}>
                                                    Jadikan tugas sebagai syarat kelulusan
                                                </label>
                                            </div>

                                            <div class="w-full sm:w-56">
                                                <label for="syarat_tugas_persen" class="block text-sm font-semibold text-gray-700">Nilai minimum tugas</label>
                                                <div class="mt-1 flex items-center gap-2">
                                                    <input type="number" name="syarat_tugas_persen" id="syarat_tugas_persen"
                                                           value="{{ old('syarat_tugas_persen', $bimtek->syarat_tugas_persen ?? 70) }}"
                                                           min="0" max="100" required
                                                           class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                                           {{ $bimtek->status !== 'persiapan' ? 'disabled' : '' }}>
                                                    <span class="text-sm text-gray-500">/ 100</span>
                                                </div>
                                            </div>

                                            @if($bimtek->status === 'persiapan')
                                                <button type="submit" class="inline-flex justify-center rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-primary-700">
                                                    Simpan Kriteria
                                                </button>
                                            @endif
                                        </div>
                                        @error('syarat_tugas_persen')
                                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </form>
                                @endif

                                @if(!auth()->user()->isAdminIt())
                                    <form action="{{ route('bimtek.toggle-sertifikat', $bimtek->id) }}" method="POST" class="flex items-center justify-between gap-4 px-6 py-4">
                                        @csrf
                                        @method('PATCH')
                                        <div class="min-w-0">
                                            <h4 class="text-sm font-semibold text-gray-800">E-sertifikat</h4>
                                            <p class="mt-0.5 text-sm text-gray-500">Peserta yang memenuhi kriteria kelulusan dapat memperoleh e-sertifikat.</p>
                                        </div>
                                        <label class="relative inline-flex shrink-0 items-center {{ $bimtek->status !== 'persiapan' ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                            <input type="checkbox" name="has_sertifikat" value="1" class="peer sr-only"
                                                   aria-label="Aktifkan e-sertifikat"
                                                   {{ $bimtek->has_sertifikat ? 'checked' : '' }}
                                                   {{ $bimtek->status !== 'persiapan' ? 'disabled' : '' }}
                                                   onchange="this.form.submit()">
                                            <div class="{{ $switchTrack }}"></div>
                                            <span class="ml-3 w-16 text-sm font-semibold {{ $bimtek->has_sertifikat ? 'text-primary-700' : 'text-gray-500' }}">
                                                {{ $bimtek->has_sertifikat ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </label>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Konten bertab --}}
                    <div class="{{ $card }}" x-data="{ tab: 'ringkasan' }">
                        <div class="border-b border-gray-200 px-6">
                            <nav class="no-scrollbar -mb-px flex space-x-6 overflow-x-auto text-sm font-medium" role="tablist" aria-label="Konten kelas">
                                @foreach($tabs as $key => $label)
                                    <button type="button" role="tab"
                                            @click="tab = '{{ $key }}'"
                                            :aria-selected="tab === '{{ $key }}'"
                                            :class="tab === '{{ $key }}' ? 'border-primary-600 text-primary-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                            class="whitespace-nowrap border-b-2 px-1 py-3 transition-colors {{ $focusRing }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </nav>
                        </div>

                        <div class="p-6">

                            {{-- ===== TAB: RINGKASAN ===== --}}
                            <div x-show="tab === 'ringkasan'" x-cloak>
                                <div class="divide-y divide-gray-200">
                                    @if($bimtek->deskripsi_rencana)
                                        <section class="pb-6">
                                            <h3 class="{{ $sectionTitle }}">Latar belakang kegiatan</h3>
                                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $bimtek->deskripsi_rencana }}</p>
                                        </section>
                                    @endif

                                    @if($canManage || $bimtek->deskripsi_jadwal)
                                        <section class="{{ $bimtek->deskripsi_rencana ? 'pt-6' : '' }}">
                                            <div class="flex items-center justify-between gap-3">
                                                <h3 class="{{ $sectionTitle }}">Detail pelaksanaan kegiatan</h3>
                                                @if($canManage && $bimtek->isEditable())
                                                    <button type="button" x-data @click="$dispatch('open-modal', 'rundown-modal')" class="{{ $btnSmall }}">
                                                        {{ $bimtek->deskripsi_jadwal ? 'Edit Data' : 'Tambah Data' }}
                                                    </button>
                                                @endif
                                            </div>
                                            @if($bimtek->deskripsi_jadwal)
                                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $bimtek->deskripsi_jadwal }}</p>
                                            @else
                                                <p class="mt-2 text-sm text-gray-500">Rundown pelaksanaan belum diisi.</p>
                                            @endif
                                        </section>
                                    @endif
                                </div>

                                @if(!$bimtek->deskripsi_rencana && !($canManage || $bimtek->deskripsi_jadwal))
                                    <p class="{{ $empty }}">Belum ada deskripsi kegiatan.</p>
                                @endif
                            </div>

                            {{-- ===== TAB: ADMINISTRASI ===== --}}
                            <div x-show="tab === 'administrasi'" x-cloak>
                                <div class="divide-y divide-gray-200">

                                    {{-- Fasilitas & logistik --}}
                                    <section class="pb-6">
                                        <h3 class="{{ $sectionTitle }} mb-3">Pemenuhan kebutuhan fasilitas dan logistik</h3>
                                        @if($bimtek->fasilitasLogistiks->count() > 0)
                                            <ul class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                                @foreach($bimtek->fasilitasLogistiks as $fasilitas)
                                                    <li class="{{ $row }}">
                                                        <div class="min-w-0">
                                                            <p class="truncate text-sm font-medium text-gray-900">{{ $fasilitas->nama_fasilitas }}</p>
                                                            <p class="mt-0.5 text-xs text-gray-500">{{ $fasilitas->jumlah }} {{ $fasilitas->satuan ?? 'Unit' }}</p>
                                                        </div>
                                                        @if($fasilitas->status === 'tersedia')
                                                            <span class="{{ $badge }} bg-green-50 text-green-700"><span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>Tersedia</span>
                                                        @elseif($fasilitas->status === 'tidak_tersedia')
                                                            <span class="{{ $badge }} bg-red-50 text-red-700"><span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>Tidak Tersedia</span>
                                                        @else
                                                            <span class="{{ $badge }} bg-yellow-50 text-yellow-700"><span class="h-1.5 w-1.5 rounded-full bg-yellow-600"></span>Belum Diperiksa</span>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-sm text-gray-500">Belum ada kebutuhan fasilitas atau logistik yang diajukan.</p>
                                        @endif
                                    </section>

                                    {{-- Surat undangan --}}
                                    <section class="py-6">
                                        <div class="mb-3 flex items-center justify-between gap-3">
                                            <h3 class="{{ $sectionTitle }}">Surat undangan peserta</h3>
                                            @if($canManage && in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi', 'persiapan_selesai']))
                                                <button type="button" x-data @click="$dispatch('open-modal', 'upload-undangan-modal')" class="{{ $btnSmall }}">
                                                    {{ $bimtek->file_surat_undangan_path ? 'Ganti Berkas' : 'Unggah Surat' }}
                                                </button>
                                            @endif
                                        </div>

                                        @if($bimtek->file_surat_undangan_path)
                                            <div class="{{ $row }}">
                                                <div class="flex min-w-0 items-center gap-3">
                                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600">
                                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/>
                                                        </svg>
                                                    </div>
                                                    <span class="truncate text-sm font-medium text-gray-900">{{ basename($bimtek->file_surat_undangan_path) }}</span>
                                                </div>
                                                <div class="flex shrink-0 gap-3">
                                                    <a href="{{ route('bimtek.preview-draft', $bimtek->id) }}" target="_blank" class="{{ $link }}">Lihat</a>
                                                    <a href="{{ route('bimtek.download-draft', $bimtek->id) }}" class="{{ $link }}">Unduh</a>
                                                </div>
                                            </div>
                                        @else
                                            <p class="text-sm text-gray-500">Belum ada berkas surat undangan yang diunggah.</p>
                                        @endif
                                    </section>

                                    {{-- Dokumen persyaratan --}}
                                    @if($bimtek->butuh_verifikasi_dokumen && $bimtek->syaratDokumens->isNotEmpty())
                                        <section class="py-6">
                                            <h3 class="{{ $sectionTitle }} mb-1">Dokumen persyaratan administrasi</h3>
                                            <ul class="divide-y divide-gray-100">
                                                @foreach($bimtek->syaratDokumens as $syarat)
                                                    <li class="flex items-center justify-between gap-3 py-2.5">
                                                        <span class="text-sm text-gray-900">{{ $syarat->nama_dokumen }}</span>
                                                        <span class="{{ $badge }} {{ $syarat->is_wajib ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-700' }}">
                                                            {{ $syarat->is_wajib ? 'Wajib' : 'Opsional' }}
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </section>
                                    @endif

                                    {{-- Link registrasi --}}
                                    @if($canManage && $bimtek->isEksternal())
                                        <section class="pt-6">
                                            <h3 class="{{ $sectionTitle }}">Link registrasi peserta</h3>
                                            <p class="mb-3 mt-0.5 text-sm text-gray-500">Calon peserta mendaftar sendiri melalui link ini.</p>
                                            @if($bimtek->invite_code)
                                                <div class="flex items-center gap-2" x-data="{ copied: false }">
                                                    <input id="invite-link" readonly
                                                           class="min-w-0 flex-1 rounded-lg border-gray-300 text-sm text-gray-700 shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                                           value="{{ url('/register?code=' . $bimtek->invite_code) }}">
                                                    <button type="button"
                                                            @click="navigator.clipboard.writeText(document.getElementById('invite-link').value); copied = true; setTimeout(() => copied = false, 2000)"
                                                            class="{{ $btnSmall }}">
                                                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                                    </button>
                                                </div>
                                            @else
                                                @if($bimtek->status === 'registrasi')
                                                    <form action="{{ route('bimtek.generate-invite', $bimtek->id) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="{{ $btnPrimary }}">Buat Link Registrasi</button>
                                                    </form>
                                                @else
                                                    <p class="text-sm text-gray-500">Link dapat dibuat setelah status kegiatan masuk fase Registrasi.</p>
                                                @endif
                                            @endif
                                        </section>
                                    @elseif($canManage && $bimtek->isInternal())
                                        <section class="pt-6">
                                            <h3 class="{{ $sectionTitle }}">Peserta internal</h3>
                                            <p class="mt-0.5 text-sm text-gray-500">Peserta dipilih dari akun Pegawai Internal. Kegiatan internal tidak menyediakan registrasi publik.</p>
                                        </section>
                                    @endif
                                </div>
                            </div>

                            {{-- ===== TAB: MATERI ===== --}}
                            <div x-show="tab === 'materi'" x-cloak>
                                <div class="{{ $tabHead }}">
                                    <div class="flex items-center gap-3">
                                        <h3 class="{{ $sectionTitle }}">Materi dan panduan</h3>
                                        <span class="{{ $badge }} bg-gray-100 text-gray-800">{{ $bimtek->materis->count() }} Berkas</span>
                                    </div>
                                    <a href="{{ route('bimtek.materi.index', $bimtek->id) }}" class="{{ $link }} shrink-0">Buka Modul Materi</a>
                                </div>

                                @if($bimtek->materis->count() > 0)
                                    <div class="space-y-3">
                                        @foreach($bimtek->materis->take(5) as $materi)
                                            <div class="{{ $row }} transition-colors hover:bg-gray-50">
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span class="truncate text-sm font-medium text-gray-900">{{ $materi->judul }}</span>
                                                    <span class="{{ $badge }} capitalize {{ $materi->tipe === 'materi' ? 'bg-primary-100 text-primary-800' : 'bg-secondary-100 text-secondary-800' }}">{{ $materi->tipe }}</span>
                                                </div>
                                                <a href="{{ route('bimtek.materi.download', [$bimtek->id, $materi->id]) }}" class="{{ $link }} shrink-0">Unduh</a>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="{{ $empty }}">Belum ada materi yang diunggah. Buka modul materi untuk menambahkan.</p>
                                @endif
                            </div>

                            {{-- ===== TAB: PENUGASAN ===== --}}
                            @if($bimtek->has_tugas && $bimtek->status !== 'dibatalkan')
                                <div x-show="tab === 'tugas'" x-cloak>
                                    @if($isLocked)
                                        <p class="{{ $empty }}">Akses tugas dikunci. Selesaikan verifikasi berkas administrasi Anda terlebih dahulu.</p>
                                    @else
                                        <div class="{{ $tabHead }}">
                                            <div class="flex items-center gap-3">
                                                <h3 class="{{ $sectionTitle }}">Lembar tugas mandiri</h3>
                                                <span class="{{ $badge }} bg-gray-100 text-gray-800">{{ $bimtek->tugas->count() }} Modul</span>
                                            </div>
                                            <a href="{{ route('bimtek.tugas.index', $bimtek->id) }}" class="{{ $link }} shrink-0">Buka Modul Tugas</a>
                                        </div>

                                        @if($bimtek->tugas->count() > 0)
                                            <div class="space-y-3">
                                                @foreach($bimtek->tugas->take(5) as $tugas)
                                                    <div class="{{ $row }} transition-colors hover:bg-gray-50">
                                                        <div class="flex min-w-0 flex-col">
                                                            <a href="{{ route('bimtek.tugas.show', [$bimtek->id, $tugas->id]) }}" class="truncate text-sm font-medium text-gray-900 transition-colors hover:text-primary-600">{{ $tugas->judul }}</a>
                                                            <span class="mt-0.5 text-xs text-gray-500">Batas pengumpulan: {{ $tugas->deadline?->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                                                        </div>
                                                        <span class="{{ $link }} shrink-0">Buka</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="{{ $empty }}">Belum ada tugas yang diterbitkan oleh instruktur.</p>
                                        @endif
                                    @endif
                                </div>
                            @endif

                            {{-- ===== TAB: PRESENSI ===== --}}
                            @if($bimtek->status !== 'dibatalkan')
                            <div x-show="tab === 'absensi'" x-cloak>
                                @if($isLocked)
                                    <p class="{{ $empty }}">Akses presensi dikunci hingga berkas administrasi Anda disetujui panitia.</p>
                                @else
                                    <div class="{{ $tabHead }}">
                                        <div class="flex items-center gap-3">
                                            <h3 class="{{ $sectionTitle }}">Sesi presensi harian</h3>
                                            <span class="{{ $badge }} bg-gray-100 text-gray-800">{{ $bimtek->sesiAbsensis->count() }} Sesi</span>
                                        </div>
                                        <a href="{{ route('bimtek.absensi.index', $bimtek->id) }}" class="{{ $link }} shrink-0">Kelola Sesi Presensi</a>
                                    </div>

                                    @if($bimtek->sesiAbsensis->count() > 0)
                                        <div class="space-y-3">
                                            @foreach($bimtek->sesiAbsensis->take(5) as $sesi)
                                                <div class="{{ $row }}">
                                                    <div class="flex min-w-0 flex-col">
                                                        <h4 class="truncate text-sm font-medium text-gray-900">{{ $sesi->nama_sesi }}</h4>
                                                        <span class="mt-0.5 text-xs text-gray-500">Dibuat: {{ $sesi->created_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                                                    </div>
                                                    <span class="{{ $badge }} {{ $sesi->isOpen() ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">{{ $sesi->isOpen() ? 'Terbuka' : 'Ditutup' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="{{ $empty }}">Belum ada sesi presensi.</p>
                                    @endif
                                @endif
                            </div>
                            @endif

                            {{-- ===== TAB: PESERTA / ANGGOTA KELAS ===== --}}
                            <div x-show="tab === 'peserta_tab'" x-cloak>
                                @php
                                    $countPic = $bimtek->pic_user_id ? 1 : 0;
                                    $countPanitia = $bimtek->panitia->count();
                                    $countPeserta = $bimtek->peserta->count();
                                @endphp

                                <div class="{{ $tabHead }}">
                                    <h3 class="{{ $sectionTitle }}">Anggota kelas</h3>
                                </div>

                                <dl class="mb-5 grid grid-cols-3 gap-3">
                                    <div class="rounded-lg bg-gray-50 p-3 text-center">
                                        <dd class="text-lg font-semibold text-gray-800">{{ $countPic }}</dd>
                                        <dt class="mt-0.5 text-xs text-gray-500">PIC utama</dt>
                                    </div>
                                    <div class="rounded-lg bg-gray-50 p-3 text-center">
                                        <dd class="text-lg font-semibold text-gray-800">{{ $countPanitia }}</dd>
                                        <dt class="mt-0.5 text-xs text-gray-500">Tim pokja</dt>
                                    </div>
                                    <div class="rounded-lg bg-gray-50 p-3 text-center">
                                        <dd class="text-lg font-semibold text-gray-800">{{ $countPeserta }}</dd>
                                        <dt class="mt-0.5 text-xs text-gray-500">Peserta</dt>
                                    </div>
                                </dl>

                                <div class="space-y-3">
                                    @if($bimtek->pic)
                                        <div class="{{ $row }}">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="{{ $avatar }} bg-primary-100 text-primary-800">PIC</div>
                                                <div class="min-w-0">
                                                    <h4 class="truncate text-sm font-medium text-gray-900">{{ $bimtek->pic->name }}</h4>
                                                    <p class="text-xs text-gray-500">Penanggung jawab utama</p>
                                                </div>
                                            </div>
                                            <span class="{{ $badge }} bg-primary-100 text-primary-800">PIC</span>
                                        </div>
                                    @endif

                                    @foreach($bimtek->panitia->take(3) as $p)
                                        <div class="{{ $row }}">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="{{ $avatar }} bg-secondary-100 text-secondary-800">{{ strtoupper(substr($p->name, 0, 2)) }}</div>
                                                <div class="min-w-0">
                                                    <h4 class="truncate text-sm font-medium text-gray-900">{{ $p->name }}</h4>
                                                    <p class="truncate text-xs text-gray-500">{{ $p->pivot->fungsi_panitia ?? 'Panitia Pelaksana' }}</p>
                                                </div>
                                            </div>
                                            <span class="{{ $badge }} bg-secondary-100 text-secondary-800">Tim Pokja</span>
                                        </div>
                                    @endforeach

                                    @foreach($bimtek->peserta->take(3) as $pe)
                                        <div class="{{ $row }}">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="{{ $avatar }} bg-gray-100 text-gray-800">{{ strtoupper(substr($pe->name, 0, 2)) }}</div>
                                                <div class="min-w-0">
                                                    <h4 class="truncate text-sm font-medium text-gray-900">{{ $pe->name }}</h4>
                                                    <p class="text-xs text-gray-500">Peserta kegiatan</p>
                                                </div>
                                            </div>
                                            <span class="{{ $badge }} bg-gray-100 text-gray-800">Peserta</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- ===== TAB: SERTIFIKAT ===== --}}
                            @if($bimtek->has_sertifikat)
                                <div x-show="tab === 'sertifikat'" x-cloak>
                                    @if($isLocked)
                                        <p class="{{ $empty }}">Modul sertifikat terkunci hingga seluruh berkas administrasi diverifikasi oleh panitia.</p>
                                    @else
                                        <div class="{{ $tabHead }}">
                                            <h3 class="{{ $sectionTitle }}">Penerbitan sertifikat kelulusan</h3>
                                            <a href="{{ route('bimtek.sertifikat.index', $bimtek->id) }}" class="{{ $link }} shrink-0">Kelola Kelulusan</a>
                                        </div>

                                        @if($bimtek->sertifikats->count() > 0)
                                            <div class="space-y-3">
                                                @foreach($bimtek->sertifikats->take(5) as $cert)
                                                    <div class="{{ $row }}">
                                                        <div class="flex min-w-0 flex-col">
                                                            <h4 class="truncate text-sm font-medium text-gray-900">{{ $cert->user->name ?? '-' }}</h4>
                                                            <span class="mt-0.5 text-xs text-gray-500">No: {{ $cert->nomor_sertifikat }}</span>
                                                        </div>
                                                        <span class="{{ $badge }} bg-green-100 text-green-800">Tersedia</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="{{ $empty }}">Belum ada sertifikat kelulusan yang diterbitkan.</p>
                                        @endif
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ============ SIDEBAR ============ --}}
                <div class="space-y-6">

                    {{-- Verifikasi dokumen: menonjol hanya jika ada antrean --}}
                    @if($bimtek->isEksternal() && $bimtek->butuh_verifikasi_dokumen && $canManage)
                        @php
                            $pendingCount = Illuminate\Support\Facades\DB::table('bimtek_pesertas')->where('bimtek_id', $bimtek->id)->where('status_verifikasi', 'pending')->count();
                        @endphp
                        @if($pendingCount > 0)
                            <div class="overflow-hidden rounded-xl bg-gradient-to-r from-primary-600 to-primary-500 p-5 text-white shadow-lg">
                                <h3 class="{{ $cardTitle }} !text-white">Verifikasi dokumen peserta</h3>
                                <p class="mb-4 mt-1 text-sm text-white/90">{{ $pendingCount }} berkas peserta menunggu untuk ditinjau.</p>
                                <a href="{{ route('bimtek.verifikasi-dokumen.index', $bimtek->id) }}" class="{{ $btnSecondary }} w-full">Periksa Berkas</a>
                            </div>
                        @else
                            <div class="{{ $card }} p-5">
                                <h3 class="{{ $cardTitle }}">Verifikasi dokumen peserta</h3>
                                <p class="mb-4 mt-1 text-sm text-gray-500">Tidak ada berkas yang menunggu ditinjau.</p>
                                <a href="{{ route('bimtek.verifikasi-dokumen.index', $bimtek->id) }}" class="{{ $btnSecondary }} w-full">Periksa Berkas</a>
                            </div>
                        @endif
                    @endif

                    {{-- Panitia --}}
                    <div class="{{ $card }}">
                        <div class="{{ $cardHead }}">
                            <h3 class="{{ $cardTitle }}">Panitia</h3>
                            @if($isPic && $bimtek->status === 'persiapan')
                                <button type="button" x-data @click="$dispatch('open-modal', 'assign-panitia')" class="{{ $link }} shrink-0">+ Tambah</button>
                            @endif
                        </div>
                        <div class="px-5 py-4">
                            @if($bimtek->panitia->count() > 0)
                                <ul class="divide-y divide-gray-100">
                                    @foreach($bimtek->panitia as $panitiaUser)
                                        <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="{{ $avatar }} bg-secondary-100 text-secondary-800">{{ strtoupper(substr($panitiaUser->name, 0, 2)) }}</div>
                                                <div class="min-w-0">
                                                    <h4 class="truncate text-sm font-medium text-gray-900">{{ $panitiaUser->name }}</h4>
                                                    <p class="truncate text-xs text-gray-500">{{ $panitiaUser->pivot->fungsi_panitia ?? 'Anggota Pelaksana' }}</p>
                                                </div>
                                            </div>
                                            @if($isPic && $bimtek->status === 'persiapan')
                                                <form action="{{ route('bimtek.remove-peserta', [$bimtek->id, $panitiaUser->id]) }}" method="POST" onsubmit="return confirm('Cabut kewenangan kepanitiaan pegawai ini?')" class="shrink-0">
                                                    @csrf
                                                    <button type="submit" class="{{ $linkDanger }}">Hapus</button>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-gray-500">Belum ada panitia pelaksana.{{ $isPic && $bimtek->status === 'persiapan' ? ' Klik + Tambah untuk menunjuk anggota.' : '' }}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Pemateri --}}
                    <div class="{{ $card }}">
                        <div class="{{ $cardHead }}">
                            <h3 class="{{ $cardTitle }}">Pemateri</h3>
                            @if($canManage && in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi']))
                                <button type="button" x-data @click="$dispatch('open-modal', 'add-pemateri-modal')" class="{{ $link }} shrink-0">+ Tambah</button>
                            @endif
                        </div>
                        <div class="px-5 py-4">
                            @if($bimtek->pemateris->count() > 0)
                                <ul class="divide-y divide-gray-100">
                                    @foreach($bimtek->pemateris as $pemateri)
                                        <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="{{ $avatar }} bg-primary-100 text-primary-800">{{ strtoupper(substr($pemateri->nama_pemateri, 0, 2)) }}</div>
                                                <div class="min-w-0">
                                                    <h4 class="truncate text-sm font-medium text-gray-900">{{ $pemateri->nama_pemateri }}</h4>
                                                    <p class="truncate text-xs text-gray-500">{{ $pemateri->asal_instansi }}</p>
                                                </div>
                                            </div>
                                            @if($canManage && in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi']))
                                                <form action="{{ route('bimtek.remove-pemateri', [$bimtek->id, $pemateri->id]) }}" method="POST" onsubmit="return confirm('Hapus narasumber ini dari daftar pengajaran kelas?')" class="shrink-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="{{ $linkDanger }}">Hapus</button>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-gray-500">Belum ada pemateri.{{ $canManage && in_array($bimtek->status, ['disetujui_final', 'persiapan', 'registrasi']) ? ' Klik + Tambah untuk mendaftarkan narasumber.' : '' }}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Peserta terdaftar --}}
                    <div class="{{ $card }}">
                        <div class="{{ $cardHead }}">
                            <h3 class="{{ $cardTitle }}">Peserta ({{ $bimtek->peserta->count() }})</h3>
                            @if($canManage)
                                <a href="{{ route('bimtek.peserta.index', $bimtek->id) }}" class="{{ $link }} shrink-0">Kelola</a>
                            @endif
                        </div>
                        <div class="px-5 py-4">
                            @if($bimtek->peserta->count() > 0)
                                <ul class="max-h-60 divide-y divide-gray-100 overflow-y-auto pr-1">
                                    @foreach($bimtek->peserta->take(8) as $pesertaUser)
                                        <li class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                                            <div class="{{ $avatar }} bg-gray-100 text-gray-800">{{ strtoupper(substr($pesertaUser->name, 0, 2)) }}</div>
                                            <span class="truncate text-sm font-medium text-gray-900">{{ $pesertaUser->name }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if($bimtek->peserta->count() > 8)
                                    <p class="mt-3 border-t border-gray-200 pt-3 text-center text-sm text-gray-500">+ {{ $bimtek->peserta->count() - 8 }} peserta lainnya</p>
                                @endif
                            @else
                                <p class="text-sm text-gray-500">Belum ada peserta yang terdaftar.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ MODAL ============ --}}

    {{-- Tambah panitia --}}
    <x-modal name="assign-panitia" :show="false" maxWidth="md">
        <form action="{{ route('bimtek.assign-panitia', $bimtek->id) }}" method="POST" class="p-6">
            @csrf
            <h3 class="{{ $cardTitle }} mb-4">Tambah panitia pokja</h3>
            <div class="mb-5">
                <label class="{{ $label }}">Pegawai internal</label>
                <select name="user_id" class="{{ $input }}" required>
                    <option value="">Pilih pegawai</option>
                    @foreach($availableUsers as $avUser)
                        <option value="{{ $avUser->id }}">{{ $avUser->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-5">
                <label class="{{ $label }}">Fungsi dalam kepanitiaan</label>
                <select name="fungsi_panitia" class="{{ $input }}" required>
                    <option value="">Pilih fungsi</option>
                    <option value="Ketua Pelaksana">Ketua Pelaksana</option>
                    <option value="Sekretaris">Sekretaris</option>
                    <option value="Bendahara">Bendahara</option>
                    <option value="Anggota Tim Administrasi">Anggota Tim Administrasi</option>
                    <option value="Anggota Tim Teknis Lapangan">Anggota Tim Teknis Lapangan</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">Simpan Data</button>
            </div>
        </form>
    </x-modal>

    {{-- Unggah surat undangan --}}
    <x-modal name="upload-undangan-modal" :show="$errors->has('surat_draft')" maxWidth="md">
        <form action="{{ route('bimtek.upload-draft', $bimtek->id) }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf
            <h3 class="{{ $cardTitle }} mb-1">Unggah surat undangan</h3>
            <p class="mb-4 text-sm leading-relaxed text-gray-500">Unggah surat undangan resmi BBPMP dalam format PDF (maksimal 5 MB).</p>
            <div class="mb-5">
                <label class="{{ $label }}">Berkas surat</label>
                <input type="file" name="surat_draft" accept=".pdf" class="{{ $input }} @error('surat_draft') border-red-500 @enderror" required>
                @error('surat_draft')
                    <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">Unggah</button>
            </div>
        </form>
    </x-modal>

    {{-- Tambah pemateri --}}
    <x-modal name="add-pemateri-modal" :show="false" maxWidth="md">
        <form action="{{ route('bimtek.add-pemateri', $bimtek->id) }}" method="POST" class="p-6">
            @csrf
            <h3 class="{{ $cardTitle }} mb-4">Tambah pemateri / narasumber</h3>
            <div class="mb-5">
                <label class="{{ $label }}">Nama lengkap beserta gelar</label>
                <input type="text" name="nama_pemateri" class="{{ $input }}" placeholder="Dr. Ir. Hermawan, M.T." required>
            </div>
            <div class="mb-5">
                <label class="{{ $label }}">Asal instansi / lembaga</label>
                <input type="text" name="asal_instansi" class="{{ $input }}" placeholder="Direktorat Kebijakan PMP / Universitas Negeri" required>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">Simpan Data</button>
            </div>
        </form>
    </x-modal>

    {{-- Ubah link virtual meeting --}}
    <x-modal name="virtual-meeting-modal" :show="false" maxWidth="md">
        <form action="{{ route('bimtek.virtual-meeting.update', $bimtek->id) }}" method="POST" class="p-6">
            @csrf
            @method('PATCH')
            <h3 class="{{ $cardTitle }} mb-1">
                {{ $bimtek->virtual_meeting_url ? 'Ubah link virtual meeting' : 'Tambahkan link virtual meeting' }}
            </h3>
            <p class="mb-4 text-sm text-gray-500">Tempelkan link Zoom, Google Meet, atau platform virtual meeting lainnya.</p>
            <input type="url" name="virtual_meeting_url" value="{{ old('virtual_meeting_url', $bimtek->virtual_meeting_url) }}" required class="{{ $input }}">
            <div class="mt-5 flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">Simpan Link</button>
            </div>
        </form>
    </x-modal>

    {{-- Ubah rundown --}}
    <x-modal name="rundown-modal" :show="false" maxWidth="lg">
        <form action="{{ route('bimtek.rundown.update', $bimtek->id) }}" method="POST" class="p-6">
            @csrf
            @method('PATCH')
            <h3 class="{{ $cardTitle }} mb-1">
                {{ $bimtek->deskripsi_jadwal ? 'Ubah rundown pelaksanaan' : 'Isi rundown pelaksanaan' }}
            </h3>
            <p class="mb-4 text-sm text-gray-500">Tuliskan urutan acara, waktu pelaksanaan, sesi materi, istirahat, atau catatan teknis lainnya.</p>

            <textarea name="deskripsi_jadwal" rows="8" maxlength="10000" class="{{ $input }} mt-0"
                      placeholder="Contoh:
08.00 - 08.30 Registrasi peserta
08.30 - 09.00 Pembukaan
09.00 - 10.30 Sesi materi pertama">{{ old('deskripsi_jadwal', $bimtek->deskripsi_jadwal) }}</textarea>

            @error('deskripsi_jadwal')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="mt-5 flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                <button type="button" x-on:click="$dispatch('close')" class="{{ $btnGhost }}">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">Simpan Rundown</button>
            </div>
        </form>
    </x-modal>
</x-app-layout>