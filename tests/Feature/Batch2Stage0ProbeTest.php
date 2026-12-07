<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        // BUG? File private tidak boleh tersedia tanpa melewati route berotorisasi.
        Storage::fake('public');

        $files = [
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
}
