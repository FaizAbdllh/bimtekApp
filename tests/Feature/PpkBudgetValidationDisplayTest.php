<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PpkBudgetValidationDisplayTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function ppk_detail_displays_sbm_validation_for_each_budget_item(): void
    {
        $ppkRole = Role::create(['nama_peran' => 'PPK']);
        $ppk = User::factory()->create(['role_id' => $ppkRole->id]);
        $internalRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $internalRole->id]);
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'disetujui_kepala',
        ]);

        $pengajuan->kebutuhanAnggarans()->create([
            'nama_item' => 'Konsumsi Rapat',
            'volume_1' => 10,
            'satuan_1' => 'orang',
            'volume_2' => 1,
            'satuan_2' => 'hari',
            'harga_satuan' => 45000,
            'harga_satuan_sbm' => 40000,
            'kategori' => 'konsumsi',
        ]);

        $response = $this->actingAs($ppk)->get(route('approval.ppk.show', $pengajuan));

        $response->assertOk()
            ->assertSee('Validasi SBM')
            ->assertSee('Deviasi Major (10-20%)')
            ->assertSee('+12,50%');
    }

    #[Test]
    public function ppk_detail_displays_approval_time(): void
    {
        $ppkRole = Role::create(['nama_peran' => 'PPK']);
        $ppk = User::factory()->create(['role_id' => $ppkRole->id]);
        $approvedAt = now()->setDate(2026, 11, 24)->setTime(10, 15);
        $pengajuan = Bimtek::factory()->create([
            'status' => 'disetujui_final',
            'ppk_approved_at' => $approvedAt,
        ]);

        $response = $this->actingAs($ppk)->get(route('approval.ppk.show', $pengajuan));

        $response->assertOk()
            ->assertSee('Disetujui PPK pada 24 Nov 2026, 10:15 WIB');
    }
}
