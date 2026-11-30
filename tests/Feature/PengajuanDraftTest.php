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
}
