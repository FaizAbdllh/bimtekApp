<?php

namespace App\Http\Controllers;

use App\Models\Bimtek;
use App\Models\DokumenPersyaratanPeserta;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ActivationController extends Controller
{
    /**
     * Menampilkan form registrasi mandiri via link kode undangan
     */
    public function showRegistrationForm(Request $request)
    {
        $inviteCode = $request->query('code');
        $bimtek = $inviteCode
            ? Bimtek::where('invite_code', $inviteCode)->first()
            : null;

        if (! $bimtek) {
            return abort(404, 'Link pendaftaran tidak valid atau kelas Bimtek telah ditutup.');
        }

        if (! $bimtek->isRegistrationOpen()) {
            return abort(403, 'Pendaftaran untuk kelas Bimtek ini belum dibuka atau sudah ditutup.');
        }

        // Jika user sudah login, jangan suruh isi form lagi.
        if (Auth::check()) {
            return view('auth.register-join-confirm', compact('bimtek', 'inviteCode'));
        }

        session(['pending_invite_code' => $inviteCode]);

        return view('auth.register', compact('bimtek', 'inviteCode'));
    }

    /**
     * Memproses submit data akun + berkas dari peserta luar
     */
    public function submitRegistration(Request $request)
    {
        $request->validate([
            'invite_code'   => 'required',
            'name'          => 'required|string|max:255',
            'email'         => 'required|email',
            'nip'           => ['required', 'regex:/^(?:[0-9]{18}|-)$/'],
            'asal_instansi' => 'required|string',
            'password'      => 'required|string|min:8|confirmed',
            'dokumen'       => 'nullable|array',
            'dokumen.*'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex'    => 'NIP harus terdiri dari tepat 18 angka atau tanda - jika tidak memiliki NIP.',
        ]);

        $bimtek = Bimtek::where('invite_code', $request->invite_code)->firstOrFail();
        $nip = $request->input('nip') === '-' ? null : $request->input('nip');

        // Proteksi state machine + batas waktu pendaftaran
        if (! $bimtek->isRegistrationOpen()) {
            return back()->withInput()->with(
                'error',
                'Pendaftaran gagal, bimtek ini belum dibuka untuk publik atau masa registrasi telah ditutup.'
            );
        }

        $statusAwal = 'verified';

        if ($bimtek->butuh_verifikasi_dokumen) {
            $syaratWajibIds = $bimtek->syaratDokumens()
                ->where('is_wajib', true)
                ->pluck('id')
                ->map(fn ($id) => (string) $id);

            if ($syaratWajibIds->isEmpty()) {
                return back()
                    ->withInput()
                    ->with('error', 'Pendaftaran tidak dapat dilanjutkan karena persyaratan dokumen wajib belum dikonfigurasi.');
            }

            $dokumenYangDiunggah = collect($request->file('dokumen', []))
                ->filter(fn ($file) => $file && $file->isValid())
                ->keys()
                ->map(fn ($id) => (string) $id);

            $syaratTidakDiunggah = $syaratWajibIds->diff($dokumenYangDiunggah);
            $dokumenDiLuarBimtek = $dokumenYangDiunggah->diff(
                $bimtek->syaratDokumens()->pluck('id')->map(fn ($id) => (string) $id)
            );

            if ($syaratTidakDiunggah->isNotEmpty()) {
                return back()
                    ->withInput()
                    ->with('error', 'Seluruh dokumen persyaratan wajib harus diunggah sebelum pendaftaran dikirim.');
            }

            if ($dokumenDiLuarBimtek->isNotEmpty()) {
                return back()
                    ->withInput()
                    ->with('error', 'Terdapat dokumen persyaratan yang tidak terdaftar pada kegiatan ini.');
            }

            $statusAwal = 'pending';
        }

        return DB::transaction(function () use ($request, $bimtek, $nip, $statusAwal) {

            // Sudah terdaftar di Bimtek ini?
            $existingInBimtek = DB::table('bimtek_pesertas')
                ->join('users', 'bimtek_pesertas.user_id', '=', 'users.id')
                ->where('bimtek_pesertas.bimtek_id', $bimtek->id)
                ->where(function ($query) use ($request, $nip) {
                    $query->where('users.email', $request->email);

                    if ($nip !== null) {
                        $query->orWhere('users.nip', $nip);
                    }
                })
                ->exists();

            if ($existingInBimtek) {
                return redirect()
                    ->route('login', ['invite_code' => $bimtek->invite_code])
                    ->with('info', 'Akun Anda sudah terdaftar di kegiatan ini. Silakan login untuk melanjutkan.');
            }

            // Akun sudah ada secara global?
            $userQuery = User::where('email', $request->email);

            if ($nip !== null) {
                $userQuery->orWhere('nip', $nip);
            }

            if ($userQuery->exists()) {
                return redirect()
                    ->route('login', ['invite_code' => $bimtek->invite_code])
                    ->with('info', 'Akun Anda sudah tersedia. Silakan login untuk melanjutkan pendaftaran.');
            }

            // Role peserta distandarkan: Peserta Eksternal
            $rolePeserta = Role::where('nama_peran', 'Peserta Eksternal')->firstOrFail();

            $user = User::create([
                'name'          => $request->name,
                'email'         => $request->email,
                'password'      => Hash::make($request->password),
                'nip'           => $nip,
                'asal_instansi' => $request->asal_instansi,
                'role_id'       => $rolePeserta->id,
                'is_active'     => 1,
            ]);

            DB::table('bimtek_pesertas')->updateOrInsert(
                [
                    'bimtek_id' => $bimtek->id,
                    'user_id'   => $user->id,
                ],
                [
                    'status_verifikasi' => $statusAwal,
                    'updated_at'        => now(),
                    'created_at'        => now(),
                ]
            );

            // Simpan seluruh berkas persyaratan wajib yang telah divalidasi
            if ($bimtek->butuh_verifikasi_dokumen && $request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $syaratId => $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store("dokumen-persyaratan/{$bimtek->id}", config('filesystems.upload_disk'));

                        DokumenPersyaratanPeserta::updateOrCreate(
                            [
                                'bimtek_id'         => $bimtek->id,
                                'user_id'           => $user->id,
                                'syarat_dokumen_id' => $syaratId,
                            ],
                            [
                                'file_path'   => $path,
                                'file_name'   => $file->getClientOriginalName(),
                                'status'      => 'pending',
                                'uploaded_at' => now(),
                            ]
                        );
                    }
                }
            }

            Auth::login($user);

            if (! $bimtek->butuh_verifikasi_dokumen) {
                $msg = 'Pendaftaran berhasil! Selamat datang di Dasbor.';
            } elseif ($statusAwal === 'pending') {
                $msg = 'Pendaftaran akun berhasil! Berkas administrasi Anda sedang dalam antrean pemeriksaan panitia.';
            } else {
                $msg = 'Pendaftaran akun berhasil! Silakan unggah dokumen persyaratan Anda.';
            }

            return redirect()
                ->route('dashboard')
                ->with('success', $msg);
        });
    }

    public function joinExisting(Request $request)
    {
        $validated = $request->validate([
            'invite_code' => 'required|string',
        ]);

        $bimtek = Bimtek::where('invite_code', $validated['invite_code'])
            ->firstOrFail();

        if (! $bimtek->isRegistrationOpen()) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Masa registrasi bimtek ini telah ditutup.');
        }

        $user = Auth::user();

        if (! $user->isPesertaEksternal()) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Registrasi melalui undangan hanya tersedia untuk peserta eksternal.');
        }

        $isParticipant = DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isParticipant) {
            DB::table('bimtek_pesertas')->insert([
                'bimtek_id'         => $bimtek->id,
                'user_id'           => $user->id,
                'status_verifikasi' => $bimtek->butuh_verifikasi_dokumen ? 'invited' : 'verified',
                'notified_at'       => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        $request->session()->forget('pending_invite_code');

        $status = DB::table('bimtek_pesertas')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->value('status_verifikasi');

        $hasUploadedDocument = DB::table('dokumen_persyaratan_peserta')
            ->where('bimtek_id', $bimtek->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($isParticipant && ($status !== 'invited' || $hasUploadedDocument)) {
            return redirect()
                ->route('dashboard')
                ->with('info', 'Anda sudah terdaftar pada kegiatan ini.');
        }

        if ($bimtek->butuh_verifikasi_dokumen && $status === 'invited') {
            return redirect()
                ->route('bimtek.verifikasi-dokumen.upload-form', $bimtek->id)
                ->with('success', 'Akun berhasil didaftarkan sebagai peserta.');
        }

        return redirect()
            ->route('bimtek.show', $bimtek->id)
            ->with('success', 'Anda berhasil bergabung sebagai peserta.');
    }
}