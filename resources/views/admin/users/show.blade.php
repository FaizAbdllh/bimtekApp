<x-app-layout>
    @section('title', 'Detail Pengguna')

    <x-slot name="header">
        Detail Akun Pengguna
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Profil --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">{{ $user->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $user->email }}</p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <a href="{{ route('admin.users.edit', $user->id) }}"
                           class="px-3 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">Ubah</a>
                        <a href="{{ route('admin.users.index') }}"
                           class="px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900">Kembali</a>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500">NIP</dt>
                        <dd class="font-medium text-gray-900">{{ $user->nip ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Asal Instansi</dt>
                        <dd class="font-medium text-gray-900">{{ $user->asal_instansi ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Role</dt>
                        <dd class="font-medium text-gray-900">{{ $user->role?->nama_peran ?? 'Anggota Luar' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Status Akun</dt>
                        <dd class="font-medium {{ $user->is_active ? 'text-green-700' : 'text-red-700' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- PIC --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-3">
                    Sebagai PIC ({{ $user->bimteksSebagaiPic->count() }})
                </h3>
                @forelse ($user->bimteksSebagaiPic as $b)
                    <div class="py-2 border-b border-gray-100 last:border-0 text-sm">
                        <a href="{{ route('bimtek.show', $b->id) }}" class="text-primary-600 hover:underline">
                            {{ $b->judul_final ?? $b->judul_rencana ?? $b->judul }}
                        </a>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Tidak menjadi PIC pada Bimtek manapun.</p>
                @endforelse
            </div>

            {{-- Panitia --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-3">
                    Sebagai Panitia ({{ $user->bimteksSebagaiPanitia->count() }})
                </h3>
                @forelse ($user->bimteksSebagaiPanitia as $b)
                    <div class="py-2 border-b border-gray-100 last:border-0 text-sm flex justify-between gap-4">
                        <a href="{{ route('bimtek.show', $b->id) }}" class="text-primary-600 hover:underline">
                            {{ $b->judul_final ?? $b->judul_rencana ?? $b->judul }}
                        </a>
                        <span class="text-gray-500">{{ $b->pivot->fungsi_panitia ?? '-' }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Tidak menjadi panitia pada Bimtek manapun.</p>
                @endforelse
            </div>

            {{-- Peserta --}}
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-3">
                    Sebagai Peserta ({{ $user->bimteksSebagaiPeserta->count() }})
                </h3>
                @forelse ($user->bimteksSebagaiPeserta as $b)
                    <div class="py-2 border-b border-gray-100 last:border-0 text-sm flex justify-between gap-4">
                        <a href="{{ route('bimtek.show', $b->id) }}" class="text-primary-600 hover:underline">
                            {{ $b->judul_final ?? $b->judul_rencana ?? $b->judul }}
                        </a>
                        <span class="text-gray-500">{{ $b->pivot->status_verifikasi ?? '-' }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Tidak menjadi peserta pada Bimtek manapun.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>