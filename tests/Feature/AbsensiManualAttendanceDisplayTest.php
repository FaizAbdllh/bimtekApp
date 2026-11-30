<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AbsensiManualAttendanceDisplayTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function attendance_session_shows_form_for_unattended_participants(): void
    {
        $internalRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $pic = User::factory()->create(['role_id' => $internalRole->id]);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'jenis_kegiatan' => 'eksternal',
        ]);
        $bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
            'notified_at' => now(),
        ]);
        $session = SesiAbsensi::create([
            'bimtek_id' => $bimtek->id,
            'nama_sesi' => 'Sesi 1',
            'status' => 'terbuka',
            'user_id' => $pic->id,
        ]);

        $response = $this->actingAs($pic)->get(route('bimtek.absensi.show', [$bimtek, $session]));

        $response->assertOk()
            ->assertSee('Tambah Kehadiran Manual')
            ->assertSee(route('bimtek.absensi.tambah-kehadiran', [$bimtek, $session]), false)
            ->assertSee($participant->name);
    }
}
