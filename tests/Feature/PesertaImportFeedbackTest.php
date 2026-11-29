<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PesertaImportFeedbackTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function participant_page_shows_template_link_and_import_errors(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
            'status' => 'registrasi',
        ]);

        $response = $this->actingAs($pic)
            ->withSession([
                'import_errors' => [
                    "Baris 2: Format email 'salah' tidak valid.",
                    'Baris 3: Nama dan Email wajib diisi.',
                ],
            ])
            ->get(route('bimtek.peserta.index', $bimtek));

        $response->assertOk()
            ->assertSee(route('bimtek.peserta.download-template'), false)
            ->assertSee('Unduh Template CSV')
            ->assertSee("Baris 2: Format email 'salah' tidak valid.")
            ->assertSee('Baris 3: Nama dan Email wajib diisi.');
    }

    #[Test]
    public function import_reports_actual_csv_line_numbers_for_invalid_rows(): void
    {
        $externalRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $internalRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $internalRole->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
            'status' => 'registrasi',
        ]);
        $csv = implode("\n", [
            'Nama;Email;NIP;Instansi',
            'Peserta Satu;salah;123;Sekolah',
            ';valid@example.com;;Instansi',
        ]);

        $response = $this->actingAs($pic)->post(route('bimtek.peserta.import', $bimtek), [
            'file' => UploadedFile::fake()->createWithContent('peserta.csv', $csv),
        ]);

        $response->assertRedirect(route('bimtek.peserta.index', $bimtek))
            ->assertSessionHas('import_errors', [
                "Baris 2: Format email 'salah' tidak valid.",
                'Baris 3: Nama dan Email wajib diisi.',
            ]);
    }

    #[Test]
    public function import_reports_errors_and_already_registered_participants_without_creating_users(): void
    {
        $externalRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $internalRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $internalRole->id]);
        $registeredUser = User::factory()->create([
            'email' => 'terdaftar@example.com',
            'role_id' => $externalRole->id,
        ]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
            'status' => 'registrasi',
        ]);
        $bimtek->peserta()->attach($registeredUser->id, [
            'status_verifikasi' => 'verified',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'ilmiah@example.com',
        ]);

        $userCount = User::count();
        $csv = implode("\n", [
            'Nama;Email;NIP;Instansi',
            'Email Tidak Valid;salah;123456789012345678;Instansi Satu',
            'NIP Ilmiah;ilmiah@example.com;1,23457E+17;Instansi Dua',
            'Sudah Terdaftar;terdaftar@example.com;123456789012345679;Instansi Tiga',
        ]);

        $response = $this->actingAs($pic)->post(route('bimtek.peserta.import', $bimtek), [
            'file' => UploadedFile::fake()->createWithContent('peserta.csv', $csv),
        ]);

        $response->assertRedirect(route('bimtek.peserta.index', $bimtek))
            ->assertSessionHas(
                'success',
                'Import selesai. 0 peserta ditambahkan ke bimtek. 1 peserta dilewati karena sudah terdaftar.'
            )
            ->assertSessionHas('import_errors', [
                "Baris 2: Format email 'salah' tidak valid.",
                "Baris 3: Format NIP '1,23457E+17' tidak valid. Simpan kolom NIP sebagai teks agar 18 digit tidak berubah.",
            ]);

        $this->assertSame(1, $bimtek->peserta()->count());
        $this->assertSame($userCount, User::count());
        $this->assertFalse(
            User::pluck('nip')->contains(
                fn ($nip) => is_string($nip) && preg_match('/^\d+([.,]\d+)?E\+\d+$/i', $nip)
            )
        );
    }
}
