<?php

namespace Tests\Feature;

use App\Models\AbsensiPeserta;
use App\Models\Bimtek;
use App\Models\Role;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\SertifikatTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SertifikatGenerationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function certificate_html_uses_and_escapes_participant_institution(): void
    {
        $participant = User::factory()->make([
            'asal_instansi' => 'Dinas <b>Pendidikan</b> Kota Padang',
        ]);
        $bimtek = Bimtek::factory()->make();

        $html = SertifikatTemplateService::renderAsHtml($participant, $bimtek, '001/SERT-BIMTEK/X/11/2026', '2026-11-20');

        $this->assertStringContainsString('Dinas &lt;b&gt;Pendidikan&lt;/b&gt; Kota Padang', $html);
        $this->assertStringNotContainsString('<b>Pendidikan</b>', $html);
    }

    #[Test]
    public function certificate_html_falls_back_to_dash_without_institution(): void
    {
        $participant = User::factory()->make(['asal_instansi' => null]);
        $bimtek = Bimtek::factory()->make();

        $html = SertifikatTemplateService::renderAsHtml($participant, $bimtek, '001/SERT-BIMTEK/X/11/2026', '2026-11-20');

        $this->assertStringContainsString('Instansi:</span> <span class="detail-value">-</span>', $html);
    }

    #[Test]
    public function pic_can_generate_certificate_while_bimtek_is_running(): void
    {
        Storage::fake(config('filesystems.upload_disk'));
        [$pic, $bimtek, $participant] = $this->createBimtekWithEligibleParticipant('berlangsung');

        $this->actingAs($pic)
            ->post(route('bimtek.sertifikat.generate', $bimtek), [
                'peserta_ids' => [$participant->id],
                'tanggal_terbit' => '2026-11-20',
            ])
            ->assertSessionHas('success', 'Berhasil generate 1 sertifikat.');

        $this->assertDatabaseHas('sertifikats', [
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
        ]);
    }

    #[Test]
    public function delete_certificate_form_is_not_nested_inside_the_generate_form(): void
    {
        [$pic, $bimtek, $participant] = $this->createBimtekWithEligibleParticipant('berlangsung');

        DB::table('sertifikats')->insert([
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'nomor_sertifikat' => '001/SERT-BIMTEK/X/11/2026',
            'tanggal_terbit' => '2026-11-20',
            'file_path' => 'sertifikat/dummy.pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $html = $this->actingAs($pic)
            ->get(route('bimtek.sertifikat.index', $bimtek))
            ->assertOk()
            ->getContent();

        $deleteUrl = route('bimtek.sertifikat.destroy', [$bimtek, $participant]);
        $generateForm = substr($html, strpos($html, 'id="generate-form"'));
        $generateForm = substr($generateForm, 0, strpos($generateForm, '</form>'));

        $this->assertStringNotContainsString('action="'.$deleteUrl.'"', $generateForm);
        $this->assertStringContainsString('<form id="hapus-sertifikat-'.$participant->id.'" action="'.$deleteUrl.'"', $html);
        $this->assertStringContainsString('form="hapus-sertifikat-'.$participant->id.'"', $html);

        $this->delete($deleteUrl)->assertRedirect();
        $this->assertDatabaseCount('sertifikats', 0);
    }

    #[Test]
    public function completed_bimtek_rejects_certificate_generation_and_deletion(): void
    {
        [$pic, $bimtek, $participant] = $this->createBimtekWithEligibleParticipant('selesai');

        $this->actingAs($pic)
            ->post(route('bimtek.sertifikat.generate', $bimtek), [
                'peserta_ids' => [$participant->id],
                'tanggal_terbit' => '2026-11-20',
            ])
            ->assertForbidden();

        $this->delete(route('bimtek.sertifikat.destroy', [$bimtek, $participant]))
            ->assertForbidden();

        $this->assertDatabaseCount('sertifikats', 0);

        $this->get(route('bimtek.sertifikat.index', $bimtek))
            ->assertOk()
            ->assertSee('Penerbitan dan penghapusan sertifikat dikunci')
            ->assertDontSee('Terbitkan Sertifikat Seleksi');
    }

    private function createBimtekWithEligibleParticipant(string $status): array
    {
        $staffRole = Role::create(['nama_peran' => 'Pegawai Internal']);
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $pic = User::factory()->create(['role_id' => $staffRole->id]);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'has_sertifikat' => true,
        ]);
        $bimtek->peserta()->attach($participant->id, ['status_verifikasi' => 'verified']);

        $session = SesiAbsensi::factory()->create(['bimtek_id' => $bimtek->id, 'status' => 'ditutup']);
        AbsensiPeserta::create([
            'sesi_absensi_id' => $session->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        return [$pic, $bimtek, $participant];
    }
}
