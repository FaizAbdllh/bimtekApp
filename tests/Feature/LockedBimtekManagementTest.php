<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LockedBimtekManagementTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function completed_bimtek_rejects_management_actions(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $participant = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'selesai',
            'has_materi' => true,
            'jenis_kegiatan' => 'internal',
        ]);

        $this->actingAs($pic)
            ->post(route('bimtek.peserta.store', $bimtek), ['user_ids' => [$participant->id]])
            ->assertForbidden();

        $this->post(route('bimtek.materi.store', $bimtek), [
            'judul' => 'Materi baru',
            'tipe' => 'materi',
        ])->assertForbidden();

        $this->get(route('bimtek.show', $bimtek))
            ->assertOk()
            ->assertDontSee('Kelola</a>', false)
            ->assertDontSee('+ Tambah</button>', false);

        $this->get(route('bimtek.materi.index', $bimtek))
            ->assertOk()
            ->assertDontSee('Upload Materi Baru');

        $this->get(route('bimtek.peserta.index', $bimtek))
            ->assertOk()
            ->assertDontSee('Tambah Manual')
            ->assertDontSee('Hapus Terpilih');
    }

    #[Test]
    public function completed_bimtek_blocks_task_and_attendance_management(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'selesai',
            'has_tugas' => true,
        ]);

        $this->actingAs($pic)
            ->get(route('bimtek.tugas.create', $bimtek))
            ->assertForbidden();

        $this->post(route('bimtek.tugas.store', $bimtek), [
            'judul' => 'Tugas baru',
            'deadline' => now()->addDay()->toDateTimeString(),
        ])->assertForbidden();

        $this->get(route('bimtek.absensi.create', $bimtek))
            ->assertForbidden();

        $this->post(route('bimtek.absensi.store', $bimtek), [
            'nama_sesi' => 'Sesi baru',
            'status' => 'ditutup',
        ])->assertForbidden();

        $this->assertDatabaseCount('sesi_absensis', 0);

        $this->get(route('bimtek.tugas.index', $bimtek))
            ->assertOk()
            ->assertDontSee('Buat Tugas Baru');

        $this->get(route('bimtek.absensi.index', $bimtek))
            ->assertOk()
            ->assertSee('Rekapitulasi Kehadiran')
            ->assertDontSee('Buat Sesi Absensi');
    }

    #[Test]
    public function cancelled_external_bimtek_cannot_generate_invitation_link(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'dibatalkan',
            'jenis_kegiatan' => 'eksternal',
            'invite_code' => null,
        ]);

        $response = $this->actingAs($pic)->post(route('bimtek.generate-invite', $bimtek));

        $response->assertRedirect()
            ->assertSessionHas('error', 'Bimtek telah dikunci dan link registrasi tidak dapat dibuat.');
        $this->assertNull($bimtek->fresh()->invite_code);
    }

    #[Test]
    public function cancelled_bimtek_blocks_task_and_attendance_features(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'dibatalkan',
            'has_tugas' => true,
        ]);

        $this->actingAs($pic)
            ->get(route('bimtek.tugas.index', $bimtek))
            ->assertForbidden();

        $this->get(route('bimtek.absensi.index', $bimtek))
            ->assertForbidden();

        $this->get(route('bimtek.show', $bimtek))
            ->assertOk()
            ->assertDontSee('Buka Modul Tugas')
            ->assertDontSee('Kelola Sesi Presensi');
    }
}
