<?php

namespace Tests\Feature;

use App\Models\AbsensiPeserta;
use App\Models\Bimtek;
use App\Models\DokumenPersyaratanPeserta;
use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Role;
use App\Models\Sertifikat;
use App\Models\SesiAbsensi;
use App\Models\SyaratDokumen;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Batch2Stage0ProbeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function test_aturan_peserta_eksternal_terverifikasi_dapat_membuka_index_materi(): void
    {
        // BUG? Peserta terverifikasi harus mendapat 200.
        $employeeRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $pic = User::factory()->create(['role_id' => $employeeRole->id]);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
            'status' => 'persiapan',
            'has_materi' => true,
            'butuh_verifikasi_dokumen' => true,
        ]);

        $bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
        ]);

        $this->actingAs($participant)
            ->get(route('bimtek.materi.index', $bimtek))
            ->assertOk();
    }

    #[Test]
    public function test_aturan_file_tugas_materi_dan_bukti_tidak_dapat_diakses_langsung_lewat_storage_url(): void
    {
        // BUG? File lama yang sudah ada di public tidak boleh tersedia lewat URL /storage tanpa login.
        Storage::fake('public');

        $files = [
            'dokumen verifikasi' => 'dokumen-persyaratan/bimtek-1/ktp.pdf',
            'instruksi tugas' => 'tugas/bimtek-1/instruksi.pdf',
            'jawaban tugas' => 'pengumpulan/bimtek-1/tugas-1/jawaban.pdf',
            'materi' => 'materi/bimtek-1/materi.pdf',
            'bukti presensi' => 'absensi-bukti-online/bukti.png',
        ];

        foreach ($files as $kind => $path) {
            Storage::disk('public')->putFileAs(
                dirname($path),
                UploadedFile::fake()->create(basename($path), 1),
                basename($path)
            );
            Storage::disk('public')->assertExists($path);
        }

        $publicStorageLinkIsConfigured = collect(config('filesystems.links'))
            ->contains(fn (string $target, string $link) => $link === public_path('storage'));

        $publicStorageLinkExists = is_dir(public_path('storage'));
        $directUrlsUseStoragePrefix = collect($files)->every(
            fn (string $path) => str_contains(Storage::disk('public')->url($path), '/storage/')
        );

        $this->assertFalse(
            $publicStorageLinkIsConfigured && $publicStorageLinkExists && $directUrlsUseStoragePrefix,
            'File pada disk public dapat diakses langsung melalui /storage tanpa route berotorisasi.'
        );
    }

    #[Test]
    #[DataProvider('uploadFlowProvider')]
    public function test_aturan_semua_unggahan_disimpan_di_private_uploads_bukan_public(string $flow): void
    {
        // BUG? Semua unggahan pengguna wajib berada di private_uploads dan public harus tetap kosong.
        Storage::fake('public');
        Storage::fake('private_uploads');

        [$storedPath, $authorizedUser, $readUrl] = match ($flow) {
            'registration-document' => $this->uploadDocumentDuringRegistration(),
            'verification-upload-reupload' => $this->uploadAndReuploadVerificationDocument(),
            'task-submission' => $this->uploadTaskSubmission(),
            'task-instruction' => $this->uploadTaskInstruction(),
            'material' => $this->uploadMaterial(),
            'online-attendance-proof' => $this->uploadOnlineAttendanceProof(),
            'invitation-letter' => $this->uploadInvitationLetter(),
            'certificate' => $this->generateCertificate(),
        };

        $readResponse = $this->actingAs($authorizedUser)->get($readUrl);
        $readResponse->assertOk();

        $this->assertEmpty(
            Storage::disk('public')->allFiles(),
            "BUG? Alur {$flow} masih menyimpan unggahan pada disk public."
        );
        Storage::disk('private_uploads')->assertExists($storedPath);
    }

    public static function uploadFlowProvider(): array
    {
        return [
            'dokumen registrasi atau aktivasi' => ['registration-document'],
            'dokumen verifikasi upload dan re-upload' => ['verification-upload-reupload'],
            'jawaban tugas' => ['task-submission'],
            'instruksi tugas' => ['task-instruction'],
            'materi' => ['material'],
            'bukti presensi online' => ['online-attendance-proof'],
            'surat undangan' => ['invitation-letter'],
            'sertifikat' => ['certificate'],
        ];
    }

    private function uploadDocumentDuringRegistration(): array
    {
        $this->createRole('Peserta Eksternal');
        $pic = User::factory()->create(['role_id' => $this->createRole('Pegawai Internal')->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
            'status' => 'registrasi',
            'invite_code' => 'STORAGE-AUDIT',
            'butuh_verifikasi_dokumen' => true,
        ]);
        $requirement = SyaratDokumen::create([
            'bimtek_id' => $bimtek->id,
            'nama_dokumen' => 'KTP',
            'is_wajib' => true,
        ]);

        $this->post(route('register.submit'), [
            'invite_code' => $bimtek->invite_code,
            'name' => 'Peserta Upload Privat',
            'email' => 'peserta-upload-privat@example.test',
            'nip' => '-',
            'asal_instansi' => 'Instansi Pengujian',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'dokumen' => [
                $requirement->id => UploadedFile::fake()->createWithContent('ktp.pdf', "%PDF-1.4\nKTP"),
            ],
        ])->assertRedirect(route('dashboard'));

        $participant = User::where('email', 'peserta-upload-privat@example.test')->firstOrFail();
        $document = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $participant->id)
            ->where('syarat_dokumen_id', $requirement->id)
            ->firstOrFail();

        return [
            $document->file_path,
            $participant,
            route('bimtek.verifikasi-dokumen.download', [$bimtek, $participant, $requirement]),
        ];
    }

    private function uploadAndReuploadVerificationDocument(): array
    {
        $picRole = $this->createRole('Pegawai Internal');
        $participantRole = $this->createRole('Peserta Eksternal');
        $pic = User::factory()->create(['role_id' => $picRole->id]);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'butuh_verifikasi_dokumen' => true,
        ]);
        $requirement = SyaratDokumen::create([
            'bimtek_id' => $bimtek->id,
            'nama_dokumen' => 'Surat Tugas',
            'is_wajib' => true,
        ]);
        $bimtek->peserta()->attach($participant->id, ['status_verifikasi' => 'invited']);

        $this->actingAs($participant)->post(
            route('bimtek.verifikasi-dokumen.upload', $bimtek),
            [
                'syarat_dokumen_id' => $requirement->id,
                'file' => UploadedFile::fake()->createWithContent('surat-tugas-awal.pdf', "%PDF-1.4\nawal"),
            ]
        )->assertSessionHasNoErrors();

        $this->post(
            route('bimtek.verifikasi-dokumen.upload', $bimtek),
            [
                'syarat_dokumen_id' => $requirement->id,
                'file' => UploadedFile::fake()->createWithContent('surat-tugas-revisi.pdf', "%PDF-1.4\nrevisi"),
            ]
        )->assertSessionHasNoErrors();

        $document = DokumenPersyaratanPeserta::where('bimtek_id', $bimtek->id)
            ->where('user_id', $participant->id)
            ->where('syarat_dokumen_id', $requirement->id)
            ->firstOrFail();

        return [
            $document->file_path,
            $participant,
            route('bimtek.verifikasi-dokumen.preview', [$bimtek, $participant, $requirement]),
        ];
    }

    private function uploadTaskSubmission(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('berlangsung', [
            'has_tugas' => true,
        ]);
        $task = Tugas::create([
            'bimtek_id' => $bimtek->id,
            'judul' => 'Tugas Penyimpanan Privat',
            'deadline' => now()->addDay(),
        ]);

        $this->actingAs($participant)->post(
            route('bimtek.tugas.submit', [$bimtek, $task]),
            ['file_jawaban' => UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\njawaban")]
        )->assertSessionHasNoErrors();

        $submission = PengumpulanTugas::where('tugas_id', $task->id)
            ->where('user_id', $participant->id)
            ->firstOrFail();

        return [
            $submission->file_jawaban_path,
            $participant,
            route('bimtek.tugas.download-jawaban', [$bimtek, $task, $participant]),
        ];
    }

    private function uploadTaskInstruction(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('persiapan', [
            'has_tugas' => true,
        ]);

        $this->actingAs($pic)->post(
            route('bimtek.tugas.store', $bimtek),
            [
                'judul' => 'Instruksi Privat',
                'deskripsi' => 'Instruksi tugas',
                'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
                'file_instruksi' => UploadedFile::fake()->createWithContent('instruksi.pdf', "%PDF-1.4\ninstruksi"),
            ]
        )->assertSessionHasNoErrors();

        $task = Tugas::where('bimtek_id', $bimtek->id)->firstOrFail();

        return [
            $task->file_instruksi_path,
            $pic,
            route('bimtek.tugas.preview-instruksi', [$bimtek, $task]),
        ];
    }

    private function uploadMaterial(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('persiapan', [
            'has_materi' => true,
        ]);

        $this->actingAs($pic)->post(
            route('bimtek.materi.store', $bimtek),
            [
                'judul' => 'Materi Privat',
                'tipe' => 'materi',
                'file' => UploadedFile::fake()->createWithContent('materi.pdf', "%PDF-1.4\nmateri"),
            ]
        )->assertSessionHasNoErrors();

        $material = Materi::where('bimtek_id', $bimtek->id)->firstOrFail();

        return [
            $material->file_path,
            $participant,
            route('bimtek.materi.preview', [$bimtek, $material]),
        ];
    }

    private function uploadOnlineAttendanceProof(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('berlangsung', [
            'mode_pelaksanaan' => 'online',
        ]);
        $session = SesiAbsensi::create([
            'bimtek_id' => $bimtek->id,
            'nama_sesi' => 'Sesi Privat',
            'status' => 'terbuka',
            'user_id' => $pic->id,
        ]);

        $this->actingAs($participant)->post(
            route('bimtek.absensi.hadir-online', [$bimtek, $session]),
            ['bukti_hadir_online' => UploadedFile::fake()->image('bukti.png', 100, 100)]
        )->assertSessionHasNoErrors();

        $attendance = AbsensiPeserta::where('sesi_absensi_id', $session->id)
            ->where('user_id', $participant->id)
            ->firstOrFail();

        return [
            $attendance->bukti_hadir_online_path,
            $participant,
            route('bimtek.absensi.view-proof', [$bimtek, $session, $participant]),
        ];
    }

    private function uploadInvitationLetter(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('persiapan');

        $this->actingAs($pic)->post(
            route('bimtek.upload-draft', $bimtek),
            ['surat_draft' => UploadedFile::fake()->createWithContent('undangan.pdf', "%PDF-1.4\nundangan")]
        )->assertSessionHasNoErrors();

        $bimtek->refresh();

        return [
            $bimtek->file_surat_undangan_path,
            $participant,
            route('bimtek.preview-draft', $bimtek),
        ];
    }

    private function generateCertificate(): array
    {
        [$pic, $participant, $bimtek] = $this->createManagedBimtek('berlangsung', [
            'has_sertifikat' => true,
            'syarat_kehadiran_persen' => 100,
            'syarat_tugas_wajib' => false,
        ]);
        $session = SesiAbsensi::create([
            'bimtek_id' => $bimtek->id,
            'nama_sesi' => 'Sesi Sertifikat',
            'status' => 'ditutup',
            'user_id' => $pic->id,
        ]);
        AbsensiPeserta::create([
            'sesi_absensi_id' => $session->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        $this->actingAs($pic)->post(
            route('bimtek.sertifikat.generate', $bimtek),
            [
                'peserta_ids' => [$participant->id],
                'tanggal_terbit' => '2026-12-07',
            ]
        )->assertSessionHas('success', 'Berhasil generate 1 sertifikat.');

        $certificate = Sertifikat::where('bimtek_id', $bimtek->id)
            ->where('user_id', $participant->id)
            ->firstOrFail();

        return [
            $certificate->file_path,
            $participant,
            route('bimtek.sertifikat.preview', [$bimtek, $participant]),
        ];
    }

    private function createManagedBimtek(string $status, array $attributes = []): array
    {
        $picRole = $this->createRole('Pegawai Internal');
        $participantRole = $this->createRole('Peserta Eksternal');
        $pic = User::factory()->create(['role_id' => $picRole->id]);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $bimtek = Bimtek::factory()->create(array_merge([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'jenis_kegiatan' => 'eksternal',
            'butuh_verifikasi_dokumen' => false,
        ], $attributes));
        $bimtek->peserta()->attach($participant->id, ['status_verifikasi' => 'verified']);

        return [$pic, $participant, $bimtek];
    }

    private function createRole(string $name): Role
    {
        return Role::firstOrCreate(['nama_peran' => $name]);
    }
}
