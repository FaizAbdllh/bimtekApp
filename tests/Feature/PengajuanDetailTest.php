<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PengajuanDetailTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function detail_displays_kepala_approval_time(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $approvedAt = now()->setDate(2026, 11, 23)->setTime(14, 30);
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $user->id,
            'status' => 'disetujui_kepala',
            'kepala_approved_at' => $approvedAt,
        ]);

        $response = $this->actingAs($user)->get(route('pengajuan.show', $pengajuan));

        $response->assertOk()
            ->assertSee('Persetujuan Kepala')
            ->assertSee('23 Nov 2026, 14:30 WIB');
    }

    #[Test]
    public function detail_displays_ppk_approval_time(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $approvedAt = now()->setDate(2026, 11, 24)->setTime(10, 15);
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $user->id,
            'status' => 'disetujui_final',
            'ppk_approved_at' => $approvedAt,
        ]);

        $response = $this->actingAs($user)->get(route('pengajuan.show', $pengajuan));

        $response->assertOk()
            ->assertSee('Persetujuan PPK')
            ->assertSee('24 Nov 2026, 10:15 WIB');
    }
}
