<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PengajuanDraftTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function draft_buttons_bypass_native_browser_validation(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $createResponse = $this->actingAs($user)->get(route('pengajuan.create'));

        $createResponse->assertOk()
            ->assertSee('name="save_draft" value="1" formnovalidate', false);

        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $user->id,
            'status' => 'draft_pic',
        ]);

        $editResponse = $this->get(route('pengajuan.edit', $pengajuan));

        $editResponse->assertOk()
            ->assertSee('name="save_draft" value="1" formnovalidate', false);
    }

    #[Test]
    public function submitting_an_edited_draft_rejects_a_past_start_date(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $user = User::factory()->create(['role_id' => $role->id, 'is_active' => 1]);
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $user->id,
            'status' => 'draft_pic',
        ]);

        $this->actingAs($user)
            ->put(route('pengajuan.update', $pengajuan), [
                'judul_rencana' => 'Bimtek Uji Coba',
                'jumlah_peserta' => 10,
                'tempat_kegiatan_rencana' => 'Padang',
                'sumber_pembiayaan' => 'DIPA',
                'tanggal_mulai_rencana' => now()->subDay()->toDateString(),
                'tanggal_selesai_rencana' => now()->addDay()->toDateString(),
                'deskripsi_rencana' => 'Deskripsi',
                'mode_pelaksanaan' => 'offline',
                'jenis_kegiatan' => 'internal',
            ])
            ->assertSessionHasErrors(['tanggal_mulai_rencana' => 'Tanggal mulai tidak boleh sebelum hari ini.']);

        $this->assertSame('draft_pic', $pengajuan->fresh()->status);
    }
}
