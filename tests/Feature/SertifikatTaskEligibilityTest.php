<?php

namespace Tests\Feature;

use App\Models\AbsensiPeserta;
use App\Models\Bimtek;
use App\Models\PengumpulanTugas;
use App\Models\Role;
use App\Models\SesiAbsensi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SertifikatTaskEligibilityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function task_scores_do_not_affect_eligibility_when_task_criteria_are_disabled(): void
    {
        [$bimtek, $participant] = $this->createBimtekWithAttendingParticipant();
        $task = Tugas::factory()->for($bimtek)->create();

        PengumpulanTugas::create([
            'tugas_id' => $task->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'nilai' => 40,
        ]);

        $eligibility = $bimtek->fresh()->getSertifikatEligibilityData()[$participant->id];

        $this->assertTrue($eligibility['eligible']);
        $this->assertSame(40.0, $eligibility['rata_rata_nilai_tugas']);
        $this->assertSame([], $eligibility['alasan_tidak_layak']);
    }

    #[Test]
    public function active_task_criteria_fail_safely_when_no_tasks_exist(): void
    {
        [$bimtek, $participant] = $this->createBimtekWithAttendingParticipant([
            'syarat_tugas_wajib' => true,
        ]);

        $eligibility = $bimtek->fresh()->getSertifikatEligibilityData()[$participant->id];

        $this->assertFalse($eligibility['eligible']);
        $this->assertFalse($eligibility['lulus_tugas']);
        $this->assertContains(
            'Kriteria tugas aktif, tetapi belum ada tugas pada kelas ini.',
            $eligibility['alasan_tidak_layak']
        );
    }

    #[Test]
    public function participant_is_ineligible_until_every_submission_is_graded(): void
    {
        [$bimtek, $participant] = $this->createBimtekWithAttendingParticipant([
            'syarat_tugas_wajib' => true,
            'syarat_tugas_persen' => 70,
        ]);
        $gradedTask = Tugas::factory()->for($bimtek)->create();
        $ungradedTask = Tugas::factory()->for($bimtek)->create();

        PengumpulanTugas::create([
            'tugas_id' => $gradedTask->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'nilai' => 90,
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $ungradedTask->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'nilai' => null,
        ]);

        $eligibility = $bimtek->fresh()->getSertifikatEligibilityData()[$participant->id];

        $this->assertFalse($eligibility['eligible']);
        $this->assertTrue($eligibility['lulus_kelengkapan_tugas']);
        $this->assertFalse($eligibility['lulus_penilaian_tugas']);
        $this->assertContains(
            'Tugas dinilai 1/2, belum seluruhnya dinilai.',
            $eligibility['alasan_tidak_layak']
        );
    }

    #[Test]
    public function participant_is_eligible_when_all_tasks_are_submitted_graded_and_above_minimum(): void
    {
        [$bimtek, $participant] = $this->createBimtekWithAttendingParticipant([
            'syarat_tugas_wajib' => true,
            'syarat_tugas_persen' => 75,
        ]);

        foreach ([80, 90] as $score) {
            $task = Tugas::factory()->for($bimtek)->create();
            PengumpulanTugas::create([
                'tugas_id' => $task->id,
                'bimtek_id' => $bimtek->id,
                'user_id' => $participant->id,
                'nilai' => $score,
            ]);
        }

        $eligibility = $bimtek->fresh()->getSertifikatEligibilityData()[$participant->id];

        $this->assertTrue($eligibility['eligible']);
        $this->assertTrue($eligibility['lulus_tugas']);
        $this->assertSame(85.0, $eligibility['rata_rata_nilai_tugas']);
    }

    #[Test]
    public function pic_can_configure_task_certificate_criteria_during_preparation(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'persiapan',
            'has_tugas' => true,
            'has_sertifikat' => true,
            'syarat_tugas_wajib' => false,
            'syarat_tugas_persen' => 70,
        ]);

        $this->actingAs($pic)
            ->patch(route('bimtek.kriteria-tugas', $bimtek), [
                'syarat_tugas_wajib' => '1',
                'syarat_tugas_persen' => 80,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bimteks', [
            'id' => $bimtek->id,
            'syarat_tugas_wajib' => true,
            'syarat_tugas_persen' => 80,
        ]);
    }

    #[Test]
    public function regular_bimtek_update_preserves_existing_task_criteria(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'persiapan',
            'has_tugas' => true,
            'syarat_tugas_wajib' => true,
            'syarat_tugas_persen' => 85,
        ]);

        $this->actingAs($pic)
            ->put(route('bimtek.update', $bimtek), [
                'judul_final' => $bimtek->judul_final,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bimteks', [
            'id' => $bimtek->id,
            'has_tugas' => true,
            'syarat_tugas_wajib' => true,
            'syarat_tugas_persen' => 85,
        ]);
    }

    private function createBimtekWithAttendingParticipant(array $attributes = []): array
    {
        $role = Role::create(['nama_peran' => 'Peserta']);
        $participant = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create(array_merge([
            'has_tugas' => true,
            'has_sertifikat' => true,
            'syarat_kehadiran_persen' => 80,
            'syarat_tugas_wajib' => false,
        ], $attributes));
        $bimtek->peserta()->attach($participant->id, ['status_verifikasi' => 'verified']);

        $session = SesiAbsensi::factory()->create([
            'bimtek_id' => $bimtek->id,
            'status' => 'ditutup',
        ]);
        AbsensiPeserta::create([
            'sesi_absensi_id' => $session->id,
            'bimtek_id' => $bimtek->id,
            'user_id' => $participant->id,
            'status_kehadiran' => 'hadir',
            'waktu_presensi' => now(),
        ]);

        return [$bimtek, $participant];
    }
}
