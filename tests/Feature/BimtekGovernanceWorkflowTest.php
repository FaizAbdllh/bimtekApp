<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\AbsensiPeserta;
use App\Models\Role;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BimtekGovernanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $pic;
    protected User $panitia;
    protected Bimtek $bimtek;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $this->pic = User::factory()->create(['role_id' => $role->id]);
        $this->panitia = User::factory()->create(['role_id' => $role->id]);
        $this->bimtek = Bimtek::factory()->create([
            'pic_user_id' => $this->pic->id,
            'status' => 'persiapan',
            'judul_rencana' => 'Bimtek Test',
            'tanggal_mulai_rencana' => now()->addDay(),
            'tanggal_selesai_rencana' => now()->addDays(2),
        ]);

        $this->bimtek->panitia()->attach($this->panitia->id, [
            'fungsi_panitia' => 'Koordinator',
        ]);
    }

    #[Test]
    public function panitia_cannot_skip_preparation_stages(): void
    {
        $response = $this->actingAs($this->panitia)->patch(
            route('bimtek.update-status', $this->bimtek),
            ['status' => 'berlangsung']
        );

        $response->assertRedirect()
            ->assertSessionHas('error_validasi');

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'status' => 'persiapan',
        ]);
    }

    #[Test]
    public function panitia_cannot_cancel_bimtek(): void
    {
        $response = $this->actingAs($this->panitia)->patch(
            route('bimtek.update-status', $this->bimtek),
            ['status' => 'dibatalkan']
        );

        $response->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'status' => 'persiapan',
        ]);
    }

    #[Test]
    public function invalid_status_is_rejected(): void
    {
        $response = $this->actingAs($this->panitia)->patch(
            route('bimtek.update-status', $this->bimtek),
            ['status' => 'ditolak']
        );

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'status' => 'persiapan',
        ]);
    }

    #[Test]
    public function panitia_can_see_status_requirements_before_changing_status(): void
    {
        $response = $this->actingAs($this->panitia)
            ->get(route('bimtek.show', $this->bimtek));

        $response->assertOk()
            ->assertSee('Kesiapan menuju tahap berikutnya')
            ->assertSee('PIC kegiatan telah ditetapkan dan masih aktif')
            ->assertSee('Deskripsi kegiatan telah diisi')
            ->assertSee('Surat undangan resmi telah diunggah')
            ->assertSee('Belum siap')
            ->assertSee('disabled', false);
    }

    #[Test]
    public function readiness_requirements_share_backend_validation_errors(): void
    {
        $readiness = $this->bimtek->nextTransitionReadiness();
        $validation = $this->bimtek->canOpenRegistration();
        $incompleteRequirements = collect($readiness['requirements'])
            ->where('fulfilled', false)
            ->pluck('error')
            ->all();

        $this->assertSame($validation['allowed'], $readiness['allowed']);
        $this->assertSame($validation['errors'], $readiness['errors']);
        $this->assertSame($validation['errors'], $incompleteRequirements);
        $this->assertSame(
            count($incompleteRequirements),
            $readiness['total_count'] - $readiness['fulfilled_count']
        );
    }

    #[Test]
    public function pic_can_request_revision_from_final_approval(): void
    {
        $this->bimtek->update(['status' => 'disetujui_final']);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.request-revisi', $this->bimtek));

        $response->assertRedirect(route('pengajuan.edit', $this->bimtek->id));
        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'status' => 'perlu_revisi',
        ]);
    }

    #[Test]
    public function non_pic_cannot_request_revision(): void
    {
        $otherUser = $this->panitia;

        $this->bimtek->update(['status' => 'disetujui_final']);

        $this->actingAs($otherUser)
            ->post(route('bimtek.request-revisi', $this->bimtek))
            ->assertForbidden();

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'status' => 'disetujui_final',
        ]);
    }

    #[Test]
    public function online_bimtek_cannot_open_registration_without_virtual_link(): void
    {
        $this->bimtek->update([
            'status' => 'persiapan',
            'mode_pelaksanaan' => 'online',
            'virtual_meeting_url' => null,
        ]);

        $result = $this->bimtek->canOpenRegistration();

        $this->assertFalse($result['allowed']);
        $this->assertStringContainsString(
            'tautan',
            strtolower(implode(' ', $result['errors']))
        );
    }
    
    #[Test]
    public function hybrid_bimtek_cannot_open_registration_without_virtual_link(): void
    {
        $this->bimtek->update([
            'status' => 'persiapan',
            'mode_pelaksanaan' => 'hybrid',
            'virtual_meeting_url' => null,
        ]);

        $result = $this->bimtek->canOpenRegistration();

        $this->assertFalse($result['allowed']);
    }
    
    #[Test]
    public function offline_bimtek_does_not_require_virtual_link(): void
    {
        $this->bimtek->update([
            'status' => 'persiapan',
            'mode_pelaksanaan' => 'offline',
            'virtual_meeting_url' => null,
        ]);

        $result = $this->bimtek->canOpenRegistration();

        $this->assertNotContains(
            'Pelaksanaan berstatus Online/Hybrid mewajibkan ketersediaan tautan (URL) virtual meeting.',
            $result['errors']
        );
    }
    
    #[Test]
    public function pic_can_update_virtual_meeting_url(): void
    {
        $this->bimtek->update([
            'mode_pelaksanaan' => 'online',
            'status' => 'persiapan',
        ]);

        $response = $this->actingAs($this->pic)
            ->patch(route('bimtek.virtual-meeting.update', $this->bimtek), [
                'virtual_meeting_url' => 'https://zoom.us/j/123456',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'virtual_meeting_url' => 'https://zoom.us/j/123456',
        ]);
    }

    #[Test]
    public function pic_cannot_update_virtual_meeting_url_if_bimtek_is_in_registration(): void
    {
        $this->bimtek->update([
            'mode_pelaksanaan' => 'online',
            'status' => 'registrasi',
            'virtual_meeting_url' => 'https://zoom.us/j/old-link',
        ]);

        $this->actingAs($this->pic)
            ->patch(route('bimtek.virtual-meeting.update', $this->bimtek), [
                'virtual_meeting_url' => 'https://zoom.us/j/new-link',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'virtual_meeting_url' => 'https://zoom.us/j/old-link',
        ]);
    }
   
    #[Test]
    public function pic_can_toggle_certificate_feature(): void
    {
        $response = $this->actingAs($this->pic)
            ->patch(route('bimtek.toggle-sertifikat', $this->bimtek), [
                'has_sertifikat' => '1',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'has_sertifikat' => true,
        ]);
    }
    
    #[Test]
    public function certificate_feature_cannot_be_changed_after_registration(): void
    {
        $this->bimtek->update([
            'status' => 'registrasi',
            'has_sertifikat' => false,
        ]);

        $this->actingAs($this->pic)
            ->patch(route('bimtek.toggle-sertifikat', $this->bimtek), [
                'has_sertifikat' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'has_sertifikat' => false,
        ]);
    }

    #[Test]
    public function pic_can_add_pemateri_during_registration(): void
    {
        $this->bimtek->update(['status' => 'registrasi']);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.add-pemateri', $this->bimtek), [
                'nama_pemateri' => 'Dr. Budi',
                'asal_instansi' => 'BBPMP Sumatera Barat',
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bimtek_pemateris', [
            'bimtek_id' => $this->bimtek->id,
            'nama_pemateri' => 'Dr. Budi',
            'asal_instansi' => 'BBPMP Sumatera Barat',
        ]);
    }

    #[Test]
    public function pemateri_cannot_be_added_after_preparation_is_complete(): void
    {
        $this->bimtek->update(['status' => 'persiapan_selesai']);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.add-pemateri', $this->bimtek), [
                'nama_pemateri' => 'Dr. Budi',
                'asal_instansi' => 'BBPMP Sumatera Barat',
            ]);

        $response->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('bimtek_pemateris', [
            'bimtek_id' => $this->bimtek->id,
            'nama_pemateri' => 'Dr. Budi',
        ]);
    }

    #[Test]
    public function internal_bimtek_cannot_generate_public_registration_link(): void
    {
        $this->bimtek->update([
            'jenis_kegiatan' => 'internal',
            'status' => 'registrasi',
            'invite_code' => null,
        ]);

        $this->actingAs($this->pic)
            ->post(route('bimtek.generate-invite', $this->bimtek))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($this->bimtek->fresh()->invite_code);
    }

    #[Test]
    public function internal_bimtek_rejects_external_participant(): void
    {
        $externalRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $externalParticipant = User::factory()->create(['role_id' => $externalRole->id]);
        $this->bimtek->update(['jenis_kegiatan' => 'internal']);

        $this->actingAs($this->pic)
            ->post(route('bimtek.peserta.store', $this->bimtek), [
                'user_ids' => [$externalParticipant->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('bimtek_pesertas', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $externalParticipant->id,
        ]);
    }

    #[Test]
    public function internal_bimtek_participant_page_hides_document_verification_actions(): void
    {
        $this->bimtek->update([
            'jenis_kegiatan' => 'internal',
            'butuh_verifikasi_dokumen' => false,
        ]);
        $this->bimtek->peserta()->attach($this->panitia->id, [
            'status_verifikasi' => 'verified',
        ]);

        $this->actingAs($this->pic)
            ->get(route('bimtek.peserta.index', $this->bimtek))
            ->assertOk()
            ->assertSee('Status Peserta')
            ->assertSee('Pegawai Internal')
            ->assertDontSee('Periksa Berkas');
    }

    #[Test]
    public function internal_bimtek_blocks_direct_document_verification_access(): void
    {
        $this->bimtek->update([
            'jenis_kegiatan' => 'internal',
            'butuh_verifikasi_dokumen' => false,
        ]);

        $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.index', $this->bimtek))
            ->assertForbidden();
    }

    #[Test]
    public function internal_participant_sees_followed_bimtek_on_dashboard(): void
    {
        $participant = User::factory()->create([
            'role_id' => $this->pic->role_id,
            'is_active' => true,
        ]);
        $this->bimtek->update([
            'jenis_kegiatan' => 'internal',
            'status' => 'registrasi',
        ]);
        $this->bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
        ]);

        $this->actingAs($participant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bimtek Diikuti')
            ->assertSee($this->bimtek->judul_final ?? $this->bimtek->judul_rencana)
            ->assertSee('Peserta');
    }

    #[Test]
    public function participant_view_hides_material_tab_when_disabled(): void
    {
        $participant = User::factory()->create([
            'role_id' => $this->pic->role_id,
            'is_active' => true,
        ]);
        $this->bimtek->update([
            'jenis_kegiatan' => 'internal',
            'status' => 'registrasi',
            'has_materi' => false,
            'has_tugas' => false,
        ]);
        $this->bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
        ]);

        $this->actingAs($participant)
            ->get(route('bimtek.show', $this->bimtek))
            ->assertOk()
            ->assertDontSee('Materi dan Panduan')
            ->assertDontSee('Belum ada dokumen materi pembelajaran')
            ->assertSee('Presensi');
    }

    #[Test]
    public function panitia_can_view_online_attendance_proof(): void
    {
        Storage::fake(config('filesystems.upload_disk'));
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $participant = User::factory()->create(['role_id' => $participantRole->id]);
        $this->bimtek->update([
            'jenis_kegiatan' => 'eksternal',
            'mode_pelaksanaan' => 'online',
            'status' => 'berlangsung',
        ]);
        $this->bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
        ]);
        $sesi = SesiAbsensi::create([
            'bimtek_id' => $this->bimtek->id,
            'nama_sesi' => 'Sesi Daring 1',
            'status' => 'terbuka',
            'user_id' => $this->panitia->id,
        ]);
        $proofPath = 'absensi-bukti-online/bukti-'.$participant->id.'.png';
        Storage::disk(config('filesystems.upload_disk'))->put($proofPath, 'image-data');
        AbsensiPeserta::create([
            'sesi_absensi_id' => $sesi->id,
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $participant->id,
            'bukti_hadir_online_path' => $proofPath,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        $this->actingAs($this->panitia)
            ->get(route('bimtek.absensi.show', [$this->bimtek, $sesi]))
            ->assertOk()
            ->assertSee('Bukti Online')
            ->assertSee('Lihat Bukti');

        $this->actingAs($this->panitia)
            ->get(route('bimtek.absensi.view-proof', [$this->bimtek, $sesi, $participant]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    #[Test]
    public function participant_cannot_open_other_attendance_proofs(): void
    {
        Storage::fake(config('filesystems.upload_disk'));
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $participant = User::factory()->create([
            'role_id' => $participantRole->id,
            'is_active' => true,
        ]);
        $otherParticipant = User::factory()->create([
            'role_id' => $participantRole->id,
            'is_active' => true,
        ]);
        $sesi = SesiAbsensi::create([
            'bimtek_id' => $this->bimtek->id,
            'nama_sesi' => 'Sesi Daring 1',
            'status' => 'terbuka',
            'user_id' => $this->panitia->id,
        ]);
        $this->bimtek->peserta()->attach([
            $participant->id => ['status_verifikasi' => 'verified'],
            $otherParticipant->id => ['status_verifikasi' => 'verified'],
        ]);
        AbsensiPeserta::create([
            'sesi_absensi_id' => $sesi->id,
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $participant->id,
            'bukti_hadir_online_path' => 'absensi-bukti-online/bukti.png',
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        $this->actingAs($participant)
            ->get(route('bimtek.absensi.view-proof', [$this->bimtek, $sesi, $otherParticipant]))
            ->assertForbidden();
    }

    #[Test]
    public function participant_can_view_own_attendance_proof(): void
    {
        Storage::fake(config('filesystems.upload_disk'));
        $participantRole = Role::create(['nama_peran' => 'Peserta Eksternal']);
        $participant = User::factory()->create([
            'role_id' => $participantRole->id,
            'is_active' => true,
        ]);
        $this->bimtek->update([
            'jenis_kegiatan' => 'eksternal',
            'mode_pelaksanaan' => 'online',
            'status' => 'berlangsung',
        ]);
        $sesi = SesiAbsensi::create([
            'bimtek_id' => $this->bimtek->id,
            'nama_sesi' => 'Sesi Daring 1',
            'status' => 'terbuka',
            'user_id' => $this->panitia->id,
        ]);
        $this->bimtek->peserta()->attach($participant->id, [
            'status_verifikasi' => 'verified',
        ]);
        $proofPath = 'absensi-bukti-online/bukti-'.$participant->id.'.png';
        Storage::disk(config('filesystems.upload_disk'))->put($proofPath, 'image-data');
        AbsensiPeserta::create([
            'sesi_absensi_id' => $sesi->id,
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $participant->id,
            'bukti_hadir_online_path' => $proofPath,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        $this->actingAs($participant)
            ->get(route('bimtek.absensi.view-proof', [$this->bimtek, $sesi, $participant]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    #[Test]
    public function pic_can_disable_material_requirement_during_preparation(): void
    {
        $response = $this->actingAs($this->pic)
            ->patch(route('bimtek.toggle-materi', $this->bimtek), []);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'has_materi' => false,
        ]);
    }

    #[Test]
    public function pic_can_disable_material_requirement_during_registration(): void
    {
        $this->bimtek->update(['status' => 'registrasi']);

        $response = $this->actingAs($this->pic)
            ->patch(route('bimtek.toggle-materi', $this->bimtek), []);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'has_materi' => false,
        ]);
    }

    #[Test]
    public function rejected_bimtek_does_not_show_cancellation_action(): void
    {
        $this->bimtek->update(['status' => 'ditolak']);

        $this->actingAs($this->pic)
            ->get(route('bimtek.show', $this->bimtek))
            ->assertOk()
            ->assertDontSee('Batalkan Pelaksanaan');
    }

    #[Test]
    public function pic_can_update_rundown(): void
    {
        $response = $this->actingAs($this->pic)
            ->patch(route('bimtek.rundown.update', $this->bimtek), [
                'deskripsi_jadwal' => '08.00 Registrasi peserta',
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('bimteks', [
            'id' => $this->bimtek->id,
            'deskripsi_jadwal' => '08.00 Registrasi peserta',
        ]);
    }
}
