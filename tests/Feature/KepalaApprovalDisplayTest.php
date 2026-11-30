<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KepalaApprovalDisplayTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function kepala_detail_displays_approval_time(): void
    {
        $kepalaRole = Role::create(['nama_peran' => 'Kepala']);
        $kepala = User::factory()->create(['role_id' => $kepalaRole->id]);
        $approvedAt = now()->setDate(2026, 11, 23)->setTime(14, 30);
        $pengajuan = Bimtek::factory()->create([
            'status' => 'disetujui_kepala',
            'kepala_approved_at' => $approvedAt,
        ]);

        $response = $this->actingAs($kepala)->get(route('approval.kepala.show', $pengajuan));

        $response->assertOk()
            ->assertSee('Disetujui Kepala pada 23 Nov 2026, 14:30 WIB');
    }
}
