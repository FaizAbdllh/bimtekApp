<?php

namespace Tests\Support;

use App\Models\Bimtek;
use App\Models\AbsensiPeserta;
use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Role;
use App\Models\SesiAbsensi;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Batch2TestFactory
{
    public static function assertRejected(TestCase $test, TestResponse $response, string $message): void
    {
        $test->assertLessThan(500, $response->getStatusCode(), $message);

        if ($response->getStatusCode() >= 400) {
            return;
        }

        $response->assertRedirect();
        $session = session();
        $test->assertTrue(
            $session->has('error') || $session->has('info'),
            $message.' Redirect harus membawa pesan error/info.'
        );
    }

    public static function tugasScenario(string $status = 'berlangsung', bool $requiresVerification = true): array
    {
        $roles = [
            'pic' => self::role('Pegawai Internal'),
            'participant' => self::role('Peserta Eksternal'),
            'kepala' => self::role('Kepala'),
            'ppk' => self::role('PPK'),
            'admin' => self::role('Admin IT'),
        ];

        $pic = User::factory()->create(['role_id' => $roles['pic']->id, 'name' => 'PIC Terkait']);
        $panitia = User::factory()->create(['role_id' => $roles['pic']->id, 'name' => 'Panitia Terkait']);
        $employee = User::factory()->create(['role_id' => $roles['pic']->id, 'name' => 'Pegawai Non Panitia']);
        $participant = User::factory()->create(['role_id' => $roles['participant']->id, 'name' => 'Peserta Pemilik']);
        $otherParticipant = User::factory()->create(['role_id' => $roles['participant']->id, 'name' => 'Peserta Lain Rahasia']);
        $otherBimtekParticipant = User::factory()->create(['role_id' => $roles['participant']->id, 'name' => 'Peserta Bimtek Lain']);

        $nonVerified = [];
        foreach (['invited', 'pending', 'rejected'] as $verificationStatus) {
            $nonVerified[$verificationStatus] = User::factory()->create([
                'role_id' => $roles['participant']->id,
                'name' => 'Peserta '.ucfirst($verificationStatus),
            ]);
        }

        $otherPic = User::factory()->create(['role_id' => $roles['pic']->id, 'name' => 'PIC Bimtek Lain']);
        $otherPanitia = User::factory()->create(['role_id' => $roles['pic']->id, 'name' => 'Panitia Bimtek Lain']);
        $kepala = User::factory()->create(['role_id' => $roles['kepala']->id, 'name' => 'Kepala Global']);
        $ppk = User::factory()->create(['role_id' => $roles['ppk']->id, 'name' => 'PPK Global']);
        $admin = User::factory()->create(['role_id' => $roles['admin']->id, 'name' => 'Admin Global']);

        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'has_tugas' => true,
            'butuh_verifikasi_dokumen' => $requiresVerification,
            'jenis_kegiatan' => 'eksternal',
        ]);
        $otherBimtek = Bimtek::factory()->create([
            'pic_user_id' => $otherPic->id,
            'status' => $status,
            'has_tugas' => true,
            'butuh_verifikasi_dokumen' => $requiresVerification,
            'jenis_kegiatan' => 'eksternal',
        ]);

        $bimtek->panitia()->attach($panitia->id, ['fungsi_panitia' => 'Panitia']);
        $otherBimtek->panitia()->attach($otherPanitia->id, ['fungsi_panitia' => 'Panitia']);
        $bimtek->peserta()->attach($participant->id, ['status_verifikasi' => 'verified']);
        $bimtek->peserta()->attach($otherParticipant->id, ['status_verifikasi' => 'verified']);
        foreach ($nonVerified as $verificationStatus => $user) {
            $bimtek->peserta()->attach($user->id, ['status_verifikasi' => $verificationStatus]);
        }
        $otherBimtek->peserta()->attach($otherBimtekParticipant->id, ['status_verifikasi' => 'verified']);

        return compact(
            'bimtek',
            'otherBimtek',
            'pic',
            'panitia',
            'employee',
            'participant',
            'otherParticipant',
            'otherBimtekParticipant',
            'nonVerified',
            'otherPic',
            'otherPanitia',
            'kepala',
            'ppk',
            'admin'
        );
    }

    public static function actors(array $scenario): array
    {
        return [
            'pic' => $scenario['pic'],
            'panitia' => $scenario['panitia'],
            'pegawai_non_panitia' => $scenario['employee'],
            'peserta_verified' => $scenario['participant'],
            'participant_other' => $scenario['otherParticipant'],
            'peserta_bimtek_lain' => $scenario['otherBimtekParticipant'],
            'pic_bimtek_lain' => $scenario['otherPic'],
            'panitia_bimtek_lain' => $scenario['otherPanitia'],
            'kepala' => $scenario['kepala'],
            'ppk' => $scenario['ppk'],
            'admin_it' => $scenario['admin'],
            'tamu' => null,
        ] + collect($scenario['nonVerified'])
            ->mapWithKeys(fn (User $user, string $status) => ["peserta_{$status}" => $user])
            ->all();
    }

    public static function task(Bimtek $bimtek, ?string $instructionPath = null, ?Carbon $deadline = null): Tugas
    {
        return Tugas::factory()->create([
            'bimtek_id' => $bimtek->id,
            'judul' => 'Tugas Audit '.str()->upper(str()->random(5)),
            'deadline' => $deadline ?? now()->addDay(),
            'file_instruksi_path' => $instructionPath,
        ]);
    }

    public static function putSubmission(Bimtek $bimtek, Tugas $task, User $participant, ?string $path = null): PengumpulanTugas
    {
        $path ??= "pengumpulan/bimtek-{$bimtek->id}/tugas-{$task->id}/jawaban.pdf";
        Storage::disk(config('filesystems.upload_disk'))->put($path, "%PDF-1.4\njawaban");

        DB::table('pengumpulan_tugas')->insert([
            'tugas_id' => $task->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'file_jawaban_path' => $path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return PengumpulanTugas::where('tugas_id', $task->id)
            ->where('user_id', $participant->id)
            ->firstOrFail();
    }

    public static function snapshot(): array
    {
        return [
            'tugas' => DB::table('tugas')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'materis' => DB::table('materis')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'sesi' => DB::table('sesi_absensis')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            'absensi' => DB::table('absensi_pesertas')->orderBy('sesi_absensi_id')->orderBy('user_id')->get()->map(fn ($row) => (array) $row)->all(),
            'pengumpulan' => DB::table('pengumpulan_tugas')->orderBy('tugas_id')->orderBy('user_id')->get()->map(fn ($row) => (array) $row)->all(),
            'files' => collect(Storage::disk(config('filesystems.upload_disk'))->allFiles())
                ->sort()
                ->mapWithKeys(fn (string $path) => [$path => Storage::disk(config('filesystems.upload_disk'))->get($path)])
                ->all(),
        ];
    }

    public static function material(Bimtek $bimtek, ?string $path = null): Materi
    {
        $path ??= "materi/bimtek-{$bimtek->id}/materi.pdf";
        Storage::disk(config('filesystems.upload_disk'))->put($path, "%PDF-1.4\nmateri");

        return Materi::create([
            'bimtek_id' => $bimtek->id,
            'judul' => 'Materi Audit '.str()->upper(str()->random(5)),
            'tipe' => 'materi',
            'file_path' => $path,
        ]);
    }

    public static function session(Bimtek $bimtek, string $status = 'terbuka', ?string $qr = null): SesiAbsensi
    {
        return SesiAbsensi::create([
            'bimtek_id' => $bimtek->id,
            'nama_sesi' => 'Sesi Audit '.str()->upper(str()->random(5)),
            'status' => $status,
            'user_id' => $bimtek->pic_user_id,
            'qr_code' => $qr,
            'qr_generated_at' => $qr ? now() : null,
        ]);
    }

    public static function attendance(
        Bimtek $bimtek,
        SesiAbsensi $session,
        User $participant,
        ?string $proofPath = null
    ): AbsensiPeserta {
        if ($proofPath) {
            Storage::disk(config('filesystems.upload_disk'))->put($proofPath, 'proof');
        }

        DB::table('absensi_pesertas')->insert([
            'sesi_absensi_id' => $session->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'bukti_hadir_online_path' => $proofPath,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return AbsensiPeserta::where('sesi_absensi_id', $session->id)
            ->where('user_id', $participant->id)
            ->firstOrFail();
    }

    private static function role(string $name): Role
    {
        return Role::firstOrCreate(['nama_peran' => $name]);
    }
}
