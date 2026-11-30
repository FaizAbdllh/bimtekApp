<x-app-layout>
    <x-slot name="header">
        Edit Pengajuan Kegiatan
    </x-slot>

@php
    // REFAKTORISASI: Menyelaraskan pemetaan draf data anggaran ke properti kolom baru satuan_1 & satuan_2
    $anggaranData = $pengajuan->kebutuhanAnggarans->map(function($item) {
        return [
            'sbm_master_id' => $item->sbm_master_id ?? '',
            'nama_item' => $item->nama_item,
            'kategori' => $item->kategori,
            'volume_1' => $item->volume_1,
            'satuan_primary' => $item->satuan_1 ?? $item->satuan_primary ?? '',
            'satuan_primary_suggestion' => '',
            'volume_2' => $item->volume_2,
            'satuan_secondary' => $item->satuan_2 ?? $item->satuan_secondary ?? '',
            'satuan_secondary_suggestion' => '',
            'harga_satuan' => $item->harga_satuan,
            'harga_satuan_sbm' => $item->harga_satuan_sbm ?? 0,
            'total_biaya' => $item->total_biaya
        ];
    })->toArray();
    
    if (empty($anggaranData)) {
        $anggaranData = [[
            'sbm_master_id' => '',
            'nama_item' => '',
            'kategori' => 'lainnya',
            'volume_1' => '',
            'satuan_primary' => '',
            'satuan_primary_suggestion' => '',
            'volume_2' => '',
            'satuan_secondary' => '',
            'satuan_secondary_suggestion' => '',
            'harga_satuan' => '',
            'harga_satuan_sbm' => '',
            'total_biaya' => 0
        ]];
    }
    
    // Memetakan riwayat draf fasilitas logistik Rumah Tangga
    $predefinedSatuans = ['Unit', 'Buah', 'Set', 'Ruang', 'Meter', 'Paket', 'Lembar'];
    $fasilitasData = [];
    
    if ($pengajuan->fasilitasLogistiks && $pengajuan->fasilitasLogistiks->count() > 0) {
        foreach ($pengajuan->fasilitasLogistiks as $item) {
            $satuan = $item->satuan ?? 'Unit';
            $isPredefined = in_array($satuan, $predefinedSatuans);
            $fasilitasData[] = [
                'nama' => $item->nama_fasilitas,
                'jumlah' => $item->jumlah,
                'satuan' => $isPredefined ? $satuan : 'Lainnya',
                'satuanCustom' => $isPredefined ? '' : $satuan
            ];
        }
    }
    
    if (empty($fasilitasData)) {
        $fasilitasData = [['nama' => '', 'jumlah' => 1, 'satuan' => 'Unit', 'satuanCustom' => '']];
    }
    
    
    $oldDocNames = old('syarat_dokumen');
    $oldDocDescriptions = old('deskripsi_syarat', []);

    if ($oldDocNames !== null) {
        $docTypesData = collect($oldDocNames)
            ->values()
            ->map(function ($name, $index) use ($oldDocDescriptions) {
                return [
                    'nama' => is_array($name) ? ($name['nama_dokumen'] ?? '') : $name,
                    'deskripsi' => is_array($name)
                        ? ($name['deskripsi_syarat'] ?? '')
                        : ($oldDocDescriptions[$index] ?? ''),
                ];
            })
            ->filter(fn ($doc) => $doc['nama'] !== '')
            ->values()
            ->toArray();
    } else {
        $docTypesData = $pengajuan->syaratDokumens
            ->map(fn ($doc) => [
                'nama' => $doc->nama_dokumen,
                'deskripsi' => $doc->deskripsi_syarat ?? '',
            ])
            ->values()
            ->toArray();
    }
@endphp

@push('head-scripts')
<style>
    /* Sembunyikan tombol spinner bawaan browser agar input volume angka terlihat rapi */
    .no-spin::-webkit-outer-spin-button,
    .no-spin::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .no-spin {
        -moz-appearance: textfield;
    }
</style>
<script>
    window.initialAnggaranData = @json($anggaranData);
    window.initialFasilitasData = @json($fasilitasData);
    window.initialDocTypes = @json($docTypesData);
    
    window.pengajuanForm = function() {
        return {
            jenisKegiatan: @json(old('jenis_kegiatan', $pengajuan->jenis_kegiatan)),
            butuhVerifikasi: @json((bool) old('butuh_verifikasi_dokumen', $pengajuan->butuh_verifikasi_dokumen)),
            anggaranItems: JSON.parse(JSON.stringify(window.initialAnggaranData)),
            fasilitasItems: JSON.parse(JSON.stringify(window.initialFasilitasData)),
            // 💡 PERBAIKAN 2: Sinkronisasi draf syarat dokumen
            docTypes: JSON.parse(JSON.stringify(window.initialDocTypes)),
            newDocType: '',
            newDocDesc: '',
            predefinedDocType: '',
            predefinedOptions: ['Surat Tugas', 'SPPD', 'Sertifikat Pendidikan', 'Izin Atasan', 'Surat Keterangan Sehat'],
            
            get grandTotal() {
                return this.anggaranItems.reduce((sum, item) => sum + (parseFloat(item.total_biaya) || 0), 0);
            },
            
            syncVerifikasiByJenis() {
                if (this.jenisKegiatan === 'internal') {
                    this.butuhVerifikasi = false;
                }
            },
            
            formatRupiah(amount) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(amount || 0);
            },

            onSbmChange(item, event) {
                const selectedOption = event.target.options[event.target.selectedIndex];
                if (selectedOption.value) {
                    item.sbm_master_id = selectedOption.value;
                    item.nama_item = selectedOption.dataset.nama || '';
                    item.kategori = selectedOption.dataset.kategori || 'lainnya';
                    const suggestedPrimary = selectedOption.dataset.satuanPrimary || '';
                    const suggestedSecondary = selectedOption.dataset.satuanSecondary || '';
                    
                    item.satuan_primary = suggestedPrimary;
                    item.satuan_secondary = suggestedSecondary;
                    item.satuan_primary_suggestion = '';
                    item.satuan_secondary_suggestion = '';
                    item.harga_satuan = parseFloat(selectedOption.dataset.harga) || 0;
                    item.harga_satuan_sbm = parseFloat(selectedOption.dataset.harga) || 0;
                    this.calculateTotal(item);
                }
            },

            calculateTotal(item) {
                const hasInput = [item.volume_1, item.volume_2, item.harga_satuan]
                    .some((value) => value !== '' && value !== null && value !== undefined);
                if (!hasInput) {
                    item.total_biaya = '';
                    return;
                }

                const vol1 = Number(item.volume_1) || 0;
                const vol2 = Number(item.volume_2) || 1;
                const harga = Number(item.harga_satuan) || 0;
                item.total_biaya = vol1 * (vol2 > 0 ? vol2 : 1) * harga;
            },

            addAnggaran() {
                this.anggaranItems.push({
                    sbm_master_id: '',
                    nama_item: '',
                    kategori: 'lainnya',
                    volume_1: '',
                    satuan_primary: '',
                    satuan_primary_suggestion: '',
                    volume_2: '',
                    satuan_secondary: '',
                    satuan_secondary_suggestion: '',
                    harga_satuan: '',
                    harga_satuan_sbm: '',
                    total_biaya: 0
                });
            },

            removeAnggaran(index) {
                if (this.anggaranItems.length > 1) {
                    this.anggaranItems.splice(index, 1);
                }
            },

            addFasilitas() {
                this.fasilitasItems.push({ nama: '', jumlah: 1, satuan: 'Unit', satuanCustom: '' });
            },

            removeFasilitas(index) {
                if (this.fasilitasItems.length > 1) {
                    this.fasilitasItems.splice(index, 1);
                }
            },

            addFasilitasSuggestion(nama, satuan = 'Unit') {
                const exists = this.fasilitasItems.some(f => f.nama === nama);
                if (!exists) {
                    const lastItem = this.fasilitasItems[this.fasilitasItems.length - 1];
                    if (!lastItem.nama) {
                        lastItem.nama = nama;
                        lastItem.jumlah = 1;
                        lastItem.satuan = satuan;
                        lastItem.satuanCustom = '';
                    } else {
                        this.fasilitasItems.push({ nama: nama, jumlah: 1, satuan: satuan, satuanCustom: '' });
                    }
                }
            },

            getSatuan(item) {
                return item.satuan === 'Lainnya' ? item.satuanCustom : item.satuan;
            },

            addDocType() {
                const value = this.newDocType.trim();
                if (!value) return;

                const exists = this.docTypes.some(
                    (item) => item.nama.toLowerCase() === value.toLowerCase()
                );

                if (!exists) {
                    this.docTypes.push({
                        nama: value,
                        deskripsi: this.newDocDesc.trim()
                    });
                }

                this.newDocType = '';
                this.newDocDesc = '';
            },

            addPredefinedDocType() {
                const value = this.predefinedDocType.trim();
                if (!value) return;

                const exists = this.docTypes.some(
                    (item) => item.nama.toLowerCase() === value.toLowerCase()
                );

                if (!exists) {
                    this.docTypes.push({
                        nama: value,
                        deskripsi: this.newDocDesc.trim()
                    });
                }

                this.predefinedDocType = '';
                this.newDocDesc = '';
            },

            removeDocType(index) {
                this.docTypes.splice(index, 1);
            },

            init() {
                this.syncVerifikasiByJenis();
            }
        };
    };
</script>
@endpush

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            {{-- Breadcrumb Navigasi --}}
            <nav class="flex mb-6" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3">
                    <li class="inline-flex items-center">
                        <a href="{{ route('pengajuan.index') }}" class="text-gray-500 hover:text-primary-600 text-sm font-medium">
                            Pengajuan
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span class="ml-1 text-sm text-gray-700 font-medium">Edit Pengajuan</span>
                        </div>
                    </li>
                </ol>
            </nav>

            @if($pengajuan->status === 'perlu_revisi' && $pengajuan->catatan_kepala)
            <div class="mb-6 p-3 bg-orange-50 border border-orange-100 text-orange-800 text-sm rounded-lg flex items-start">
                <svg class="w-5 h-5 mt-0.5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h4 class="text-sm font-semibold">Catatan Koreksi Hasil Telaah Kepala:</h4>
                    <p class="mt-1 text-sm">{{ $pengajuan->catatan_kepala }}</p>
                </div>
            </div>
            @endif

            <form action="{{ route('pengajuan.update', $pengajuan->id) }}" method="POST" id="pengajuanForm" x-data="pengajuanForm()" x-init="init()">
                @csrf
                @method('PUT')

                {{-- Section 1: Informasi Umum Kegiatan --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-100 mb-6">
                    <div class="px-6 py-4 border-b border-gray-200 bg-primary-50">
                        <h3 class="text-lg font-bold text-primary-800">1. Informasi Umum Perencanaan</h3>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {{-- Jenis Kegiatan --}}
                            <div>
                                <label for="jenis_kegiatan" class="block text-sm font-semibold text-gray-700">
                                    Jenis Sasaran Kegiatan <span class="text-red-500">*</span>
                                </label>
                                <select name="jenis_kegiatan" id="jenis_kegiatan" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('jenis_kegiatan') border-red-500 @enderror text-sm"
                                    x-model="jenisKegiatan"
                                    @change="syncVerifikasiByJenis()">
                                    <option value="">Pilih Jenis Kegiatan</option>
                                    <option value="internal" {{ old('jenis_kegiatan', $pengajuan->jenis_kegiatan) == 'internal' ? 'selected' : '' }}>Internal (Peserta dari BBPMP)</option>
                                    <option value="eksternal" {{ old('jenis_kegiatan', $pengajuan->jenis_kegiatan) == 'eksternal' ? 'selected' : '' }}>Eksternal (Peserta dari Luar)</option>
                                </select>
                                @error('jenis_kegiatan')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Mode Pelaksanaan --}}
                            <div>
                                <label for="mode_pelaksanaan" class="block text-sm font-semibold text-gray-700">
                                    Mode Pelaksanaan <span class="text-red-500">*</span>
                                </label>
                                <select name="mode_pelaksanaan" id="mode_pelaksanaan" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('mode_pelaksanaan') border-red-500 @enderror text-sm">
                                    <option value="">Pilih Mode Pelaksanaan</option>
                                    <option value="offline" {{ old('mode_pelaksanaan', $pengajuan->mode_pelaksanaan) == 'offline' ? 'selected' : '' }}>Offline</option>
                                    <option value="online" {{ old('mode_pelaksanaan', $pengajuan->mode_pelaksanaan) == 'online' ? 'selected' : '' }}>Online</option>
                                    <option value="hybrid" {{ old('mode_pelaksanaan', $pengajuan->mode_pelaksanaan) == 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                                </select>
                                @error('mode_pelaksanaan')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {{-- Nama Kegiatan --}}
                            <div>
                                <label for="judul_rencana" class="block text-sm font-semibold text-gray-700">
                                    Nama Kegiatan <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="judul_rencana" id="judul_rencana" value="{{ old('judul_rencana', $pengajuan->judul_rencana) }}" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('judul_rencana') border-red-500 @enderror text-sm"
                                    placeholder="Contoh: Workshop Pengimbasan...">
                                @error('judul_rencana')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Sumber Pembiayaan --}}
                            <div>
                                <label for="sumber_pembiayaan" class="block text-sm font-semibold text-gray-700">
                                    Sumber Pembiayaan <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="sumber_pembiayaan" id="sumber_pembiayaan" value="{{ old('sumber_pembiayaan', $pengajuan->sumber_pembiayaan) }}" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('sumber_pembiayaan') border-red-500 @enderror text-sm">
                                @error('sumber_pembiayaan')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Tanggal Rencana --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="tanggal_mulai_rencana" class="block text-sm font-semibold text-gray-700">
                                    Tanggal Mulai Rencana <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="tanggal_mulai_rencana" id="tanggal_mulai_rencana" value="{{ old('tanggal_mulai_rencana', $pengajuan->tanggal_mulai_rencana?->format('Y-m-d')) }}" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('tanggal_mulai_rencana') border-red-500 @enderror text-sm">
                                @error('tanggal_mulai_rencana')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="tanggal_selesai_rencana" class="block text-sm font-semibold text-gray-700">
                                    Tanggal Selesai Rencana <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="tanggal_selesai_rencana" id="tanggal_selesai_rencana" value="{{ old('tanggal_selesai_rencana', $pengajuan->tanggal_selesai_rencana?->format('Y-m-d')) }}" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('tanggal_selesai_rencana') border-red-500 @enderror text-sm">
                                @error('tanggal_selesai_rencana')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Tempat Kegiatan Rencana --}}
                        <div>
                            <label for="tempat_kegiatan_rencana" class="block text-sm font-semibold text-gray-700">
                                Rencana Tempat Kegiatan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="tempat_kegiatan_rencana" id="tempat_kegiatan_rencana" value="{{ old('tempat_kegiatan_rencana', $pengajuan->tempat_kegiatan_rencana) }}" required
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('tempat_kegiatan_rencana') border-red-500 @enderror text-sm"
                                placeholder="Contoh: Aula BBPMP Prov. Sumbar...">
                            @error('tempat_kegiatan_rencana')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Deskripsi Pokok Usulan --}}
                        <div>
                            <label for="deskripsi_rencana" class="block text-sm font-semibold text-gray-700">
                                Deskripsi / Latar Belakang
                            </label>
                            <textarea name="deskripsi_rencana" id="deskripsi_rencana" rows="4" 
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('deskripsi_rencana') border-red-500 @enderror text-sm"
                                placeholder="Jelaskan dasar pelaksanaan kegiatan...">{{ old('deskripsi_rencana', $pengajuan->deskripsi_rencana) }}</textarea>
                            @error('deskripsi_rencana')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Target Jumlah Peserta --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="jumlah_peserta" class="block text-sm font-semibold text-gray-700">
                                    Jumlah Target Peserta <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="jumlah_peserta" id="jumlah_peserta" value="{{ old('jumlah_peserta', $pengajuan->jumlah_peserta) }}" min="1" step="1" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 @error('jumlah_peserta') border-red-500 @enderror text-sm"
                                    placeholder="Contoh: 40">
                                @error('jumlah_peserta')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Panel Aturan Unggah Dokumen Kelulusan Peserta Luar --}}
                        <div class="border-t border-gray-200 pt-4" x-show="jenisKegiatan === 'eksternal'" x-cloak>
                            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                                <label class="flex items-start gap-3">
                                    <input type="checkbox" name="butuh_verifikasi_dokumen" value="1"
                                        {{ old('butuh_verifikasi_dokumen', $pengajuan->butuh_verifikasi_dokumen) ? 'checked' : '' }}
                                        class="mt-1 rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                        id="toggle_verifikasi"
                                        x-model="butuhVerifikasi">
                                    <span>
                                        <span class="block text-sm font-semibold text-yellow-800">Aktifkan verifikasi dokumen persyaratan peserta eksternal</span>
                                        <span class="block text-sm text-yellow-700 mt-1">Peserta dari instansi luar wajib mengunggah berkas persyaratan sebelum diperbolehkan melakukan absensi.</span>
                                    </span>
                                </label>

                                <div id="dokumen_options" class="mt-4 ml-7" x-show="butuhVerifikasi && jenisKegiatan === 'eksternal'" x-cloak>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Jenis Dokumen yang Wajib Diupload Peserta:</label>
                                    <div class="space-y-2 mb-3" x-show="docTypes.length">
                                        <template x-for="(doc, index) in docTypes" :key="index">
                                            <div class="flex flex-col rounded-lg border border-gray-200 px-3 py-2 bg-white">
                                                <div class="flex items-center justify-between">
                                                    <div class="flex items-center">
                                                        <input type="hidden"
                                                            name="syarat_dokumen[]"
                                                            :value="doc.nama"
                                                            :disabled="!butuhVerifikasi || jenisKegiatan === 'internal'">

                                                        <input type="hidden"
                                                            name="deskripsi_syarat[]"
                                                            :value="doc.deskripsi"
                                                            :disabled="!butuhVerifikasi || jenisKegiatan === 'internal'">

                                                        <span class="text-sm font-medium text-gray-900"
                                                            x-text="doc.nama"></span>
                                                    </div>

                                                    <button type="button"
                                                            class="text-sm font-medium text-red-600 hover:text-red-800"
                                                            @click="removeDocType(index)">
                                                        Hapus
                                                    </button>
                                                </div>

                                                <div class="mt-1 text-sm text-gray-500"
                                                    x-show="doc.deskripsi"
                                                    x-text="doc.deskripsi"></div>
                                            </div>
                                        </template>
                                        <textarea x-model="newDocDesc"
                                                    rows="2"
                                                    maxlength="500"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                                                    placeholder="Contoh: Dokumen harus ditandatangani atasan dan dibubuhi cap resmi."></textarea>
                                    </div>
                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="space-y-2">
                                            <select x-model="predefinedDocType"
                                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm">
                                                <option value="">Pilih dokumen dari master</option>
                                                <template x-for="option in predefinedOptions" :key="option">
                                                    <option :value="option" x-text="option"></option>
                                                </template>
                                            </select>
                                            <button type="button" class="w-full px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-100 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" @click="addPredefinedDocType()">
                                                Tambah dari Master
                                            </button>
                                        </div>
                                        <div class="space-y-2">
                                            <input type="text" x-model="newDocType" placeholder="Contoh: Surat Rekomendasi"
                                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                                                @keydown.enter.prevent="addDocType()">
                                            <button type="button" class="w-full px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-100 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" @click="addDocType()">
                                                Tambah Manual
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Rancangan Anggaran Biaya (RAB) --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-100 mb-6">
                    <div class="px-6 py-4 border-b border-gray-200 bg-primary-50 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-primary-800">2. Rancangan Anggaran Biaya (RAB) SBM</h3>
                        <button type="button" @click="addAnggaran()" class="inline-flex items-center px-4 py-2 text-sm font-semibold bg-primary-600 text-white rounded-lg hover:bg-primary-800 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Tambah Item Belanja
                        </button>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="w-full table-fixed min-w-[950px]">
                                <colgroup>
                                    <col style="width: 4%;">
                                    <col style="width: 22%;">
                                    <col style="width: 7%;">
                                    <col style="width: 7%;">
                                    <col style="width: 7%;">
                                    <col style="width: 7%;">
                                    <col style="width: 11%;">
                                    <col style="width: 15%;">
                                    <col style="width: 20%;">
                                </colgroup>
                                <thead>
                                    <tr class="border-b border-gray-200 bg-gray-50 text-gray-500 font-semibold text-xs uppercase tracking-wider">
                                        <th class="px-2 py-3 text-center">No</th>
                                        <th class="px-2 py-3 text-left pl-4">Nama Item Belanja</th>
                                        <th class="px-2 py-3 text-center">Vol 1</th>
                                        <th class="px-2 py-3 text-center">Satuan 1</th>
                                        <th class="px-2 py-3 text-center">Vol 2</th>
                                        <th class="px-2 py-3 text-center">Satuan 2</th>
                                        <th class="px-2 py-3 text-right">Harga Satuan</th>
                                        <th class="px-2 py-3 text-right">Total Biaya</th>
                                        <th class="px-2 py-3 text-left">Referensi Master SBM</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <template x-for="(item, index) in anggaranItems" :key="index">
                                        <tr class="hover:bg-gray-100 transition-colors">
                                            <td class="px-2 py-3 text-sm text-gray-500 text-center align-middle" x-text="index + 1"></td>
                                            <td class="px-2 py-3 pl-4 align-middle">
                                                <input type="text" x-model="item.nama_item" :name="'anggaran['+index+'][nama_item]'" required
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-1"
                                                    placeholder="Nama item belanja...">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <input type="number" x-model.number="item.volume_1" :name="'anggaran['+index+'][volume_1]'" required
                                                    @input="calculateTotal(item)"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-center no-spin py-1"
                                                    min="1" placeholder="0">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <input type="text" x-model="item.satuan_primary" :name="'anggaran['+index+'][satuan_primary]'" required
                                                    :placeholder="item.satuan_primary_suggestion || 'Satuan'"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-center py-1">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <input type="number" x-model.number="item.volume_2" :name="'anggaran['+index+'][volume_2]'"
                                                    @input="calculateTotal(item)"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-center no-spin py-1"
                                                    min="0" placeholder="Opsi">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <input type="text" x-model="item.satuan_secondary" :name="'anggaran['+index+'][satuan_secondary]'"
                                                    :placeholder="item.satuan_secondary_suggestion || 'Opsi'"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-center py-1">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <input type="number" x-model.number="item.harga_satuan" :name="'anggaran['+index+'][harga_satuan]'" required
                                                    @input="calculateTotal(item)"
                                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-right no-spin py-1"
                                                    min="0" placeholder="0">
                                                <input type="hidden" x-model="item.harga_satuan_sbm" :name="'anggaran['+index+'][harga_satuan_sbm]'">
                                            </td>
                                            <td class="px-2 py-3 text-right text-sm font-semibold text-gray-900 align-middle">
                                                <span x-text="formatRupiah(item.total_biaya)"></span>
                                                <input type="hidden" x-model="item.total_biaya" :name="'anggaran['+index+'][total_biaya]'">
                                                <input type="hidden" x-model="item.kategori" :name="'anggaran['+index+'][kategori]'">
                                            </td>
                                            <td class="px-2 py-3 align-middle">
                                                <div class="flex items-center gap-1">
                                                    <select x-model="item.sbm_master_id" :name="'anggaran['+index+'][sbm_master_id]'"
                                                        @change="onSbmChange(item, $event)"
                                                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-xs py-1">
                                                        <option value="">Pilih Standar SBM</option>
                                                        @foreach ($sbmMasters as $kategori => $items)
                                                            <optgroup label="{{ $kategori }}">
                                                                @foreach ($items as $sbm)
                                                                    <option value="{{ $sbm->id }}" 
                                                                        data-nama="{{ $sbm->nama_item }}"
                                                                        data-kategori="{{ $sbm->kategori }}"
                                                                        data-satuan-primary="{{ $sbm->satuan_primary }}"
                                                                        data-satuan-secondary="{{ $sbm->satuan_secondary }}"
                                                                        data-harga="{{ $sbm->harga_satuan }}">{{ $sbm->nama_item }} (Rp {{ number_format($sbm->harga_satuan, 0, ',', '.') }})</option>
                                                                @endforeach
                                                            </optgroup>
                                                        @endforeach
                                                    </select>
                                                    <button type="button" @click="removeAnggaran(index)" x-show="anggaranItems.length > 1"
                                                        class="text-red-500 hover:text-red-700 transition-colors flex-shrink-0">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 border-t border-gray-200 pt-4 flex justify-end">
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-right min-w-[240px]">
                                <p class="text-xs font-semibold text-gray-500 mb-1 uppercase tracking-wider">Total Anggaran RAB Usulan:</p>
                                <p class="text-2xl font-semibold text-primary-600" x-text="formatRupiah(grandTotal)"></p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 3: Kebutuhan Fasilitas & Logistik --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-100 mb-6">
                    <div class="px-6 py-4 border-b border-gray-200 bg-primary-50 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-primary-800">3. Kebutuhan Sarana Fasilitas & Logistik</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            {{-- Checklist Pilihan Fasilitas --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-3">Daftar Sarana Lapangan yang Diminta:</label>
                                <div class="space-y-2">
                                    <template x-for="(fasilitas, index) in fasilitasItems" :key="index">
                                        <div class="flex items-center space-x-2">
                                            <input type="number" :name="'fasilitas[' + index + '][jumlah]'" x-model.number="fasilitas.jumlah" min="1" required
                                                class="w-16 rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm text-center py-1">
                                            <select x-model="fasilitas.satuan"
                                                class="w-24 rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-1 bg-white">
                                                <option value="Unit">Unit</option>
                                                <option value="Buah">Buah</option>
                                                <option value="Set">Set</option>
                                                <option value="Ruang">Ruang</option>
                                                <option value="Meter">Meter</option>
                                                <option value="Paket">Paket</option>
                                                <option value="Lembar">Lembar</option>
                                                <option value="Lainnya">Lainnya...</option>
                                            </select>
                                            
                                            {{-- 💡 PERBAIKAN UTAMA: Mengubah required statis menjadi conditional :required --}}
                                            <input type="text" x-model="fasilitas.satuanCustom" x-show="fasilitas.satuan === 'Lainnya'" :required="fasilitas.satuan === 'Lainnya'"
                                                class="w-20 rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-1"
                                                placeholder="Satuan...">
                                                
                                            <input type="hidden" :name="'fasilitas[' + index + '][satuan]'" :value="fasilitas.satuan === 'Lainnya' ? fasilitas.satuanCustom : fasilitas.satuan">
                                            <input type="text" :name="'fasilitas[' + index + '][nama]'" x-model="fasilitas.nama" required
                                                class="flex-1 rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm py-1"
                                                placeholder="Nama fasilitas (misal: Aula Utama / Proyektor)...">
                                            <button type="button" @click="removeFasilitas(index)" class="text-red-500 hover:text-red-700 transition-colors" x-show="fasilitasItems.length > 1">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                            <button type="button" @click="addFasilitas()" class="text-primary-600 hover:text-primary-800 transition-colors" x-show="index === fasilitasItems.length - 1">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </template>
                                </div>

                                {{-- Saran Klik Instan --}}
                                <div class="mt-4">
                                    <p class="text-xs font-semibold text-gray-500 mb-2 uppercase tracking-wider">Saran Cepat Rumah Tangga:</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="addFasilitasSuggestion('Aula Utama', 'Ruang')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Aula Utama</button>
                                        <button type="button" @click="addFasilitasSuggestion('Proyektor', 'Unit')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Proyektor</button>
                                        <button type="button" @click="addFasilitasSuggestion('Layar Proyektor', 'Unit')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Layar</button>
                                        <button type="button" @click="addFasilitasSuggestion('Mic Wireless UHF', 'Unit')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Mic Wireless</button>
                                        <button type="button" @click="addFasilitasSuggestion('Sound System', 'Set')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Sound System</button>
                                        <button type="button" @click="addFasilitasSuggestion('Kabel Roll 10 Meter', 'Buah')" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg text-xs font-medium text-gray-700 transition-colors">+ Kabel Roll</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Catatan Petunjuk Tata Letak RT --}}
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-3">Catatan / Instruksi Khusus Penataan RT:</label>
                                <textarea name="catatan_logistik" id="catatan_logistik" rows="7" 
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                                    placeholder="Contoh:&#10;1. Mohon setup meja bentuk U-Shape di Aula Utama.&#10;2. Snack pagi disajikan jam 10.00 di meja luar ruangan.">{{ old('catatan_logistik', $pengajuan->catatan_logistik ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Panel Form Buttons --}}
                <div class="bg-white overflow-hidden shadow-sm rounded-xl border border-gray-100 p-4">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('pengajuan.show', $pengajuan->id) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Batal
                        </a>
                        <div class="flex items-center space-x-3">
                            {{-- Simpan Draft --}}
                            <button type="submit" name="save_draft" value="1" formnovalidate
                                class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-sm text-gray-700 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                Simpan Draft
                            </button>
                            
                            {{-- Kirim Pengajuan --}}
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-primary-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                @if($pengajuan->status === 'draft_pic')
                                    Ajukan Telaah Staf
                                @else
                                    Simpan & Ajukan Ulang
                                @endif
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>