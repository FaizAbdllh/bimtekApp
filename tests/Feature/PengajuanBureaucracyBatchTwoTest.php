<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PengajuanBureaucracyBatchTwoTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function test_karakterisasi_kepala_index_menampilkan_hanya_antrean_kepala_dari_semua_pic(): void
    {
        // PERLU KONFIRMASI: role Kepala diizinkan melihat antrean lintas PIC.
        $kepala = $this->createUser('Kepala');
        $allowedStatuses = ['diajukan', 'disetujui_kepala', 'ditolak', 'perlu_revisi'];
        $pengajuans = $this->createPengajuanForEveryStatus();

        $response = $this->actingAs($kepala)->get(route('approval.kepala.index'));

        $response->assertOk()
            ->assertViewHas('pengajuans', function ($page) use ($pengajuans, $allowedStatuses) {
                $actual = $page->getCollection()->pluck('status')->sort()->values()->all();
                $expected = collect($allowedStatuses)
                    ->filter(fn (string $status) => isset($pengajuans[$status]))
                    ->sort()
                    ->values()
                    ->all();

                return $actual === $expected;
            });
    }

    #[Test]
    #[DataProvider('rolesOutsideKepalaApproval')]
    public function test_karakterisasi_kepala_index_menolak_role_selain_kepala(string $role): void
    {
        // PERLU KONFIRMASI: approval.kepala.index saat ini hanya menerima role Kepala.
        $this->actingAs($this->createUser($role))
            ->get(route('approval.kepala.index'))
            ->assertForbidden();
    }

    public static function rolesOutsideKepalaApproval(): array
    {
        return [
            'ppk' => ['PPK'],
            'rt' => ['Koordinator RT'],
            'pegawai-internal' => ['Pegawai Internal'],
            'peserta' => ['Peserta Eksternal'],
        ];
    }

    #[Test]
    public function test_karakterisasi_ppk_index_menampilkan_hanya_antrean_ppk_dari_semua_pic(): void
    {
        // PERLU KONFIRMASI: role PPK diizinkan melihat antrean lintas PIC.
        $ppk = $this->createUser('PPK');
        $allowedStatuses = ['disetujui_kepala', 'disetujui_ppk', 'disetujui_final'];
        $pengajuans = $this->createPengajuanForEveryStatus();

        $response = $this->actingAs($ppk)->get(route('approval.ppk.index'));

        $response->assertOk()
            ->assertViewHas('pengajuans', function ($page) use ($pengajuans, $allowedStatuses) {
                $actual = $page->getCollection()->pluck('status')->sort()->values()->all();
                $expected = collect($allowedStatuses)
                    ->filter(fn (string $status) => isset($pengajuans[$status]))
                    ->sort()
                    ->values()
                    ->all();

                return $actual === $expected;
            });
    }

    #[Test]
    #[DataProvider('rolesOutsidePpkApproval')]
    public function test_karakterisasi_ppk_index_menolak_role_selain_ppk(string $role): void
    {
        // PERLU KONFIRMASI: approval.ppk.index saat ini hanya menerima role PPK.
        $this->actingAs($this->createUser($role))
            ->get(route('approval.ppk.index'))
            ->assertForbidden();
    }

    public static function rolesOutsidePpkApproval(): array
    {
        return [
            'kepala' => ['Kepala'],
            'rt' => ['Koordinator RT'],
            'pegawai-internal' => ['Pegawai Internal'],
            'peserta' => ['Peserta Eksternal'],
        ];
    }

    #[Test]
    public function test_aturan_kepala_approve_menyimpan_status_catatan_dan_waktu(): void
    {
        // PERLU KONFIRMASI: Kepala memutuskan pengajuan milik PIC lain.
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');

        $this->actingAs($kepala)
            ->post(route('approval.kepala.approve', $pengajuan), [
                'catatan' => 'Disetujui untuk lanjut ke PPK.',
            ])
            ->assertRedirect(route('approval.kepala.index'));

        $pengajuan->refresh();
        $this->assertSame('disetujui_kepala', $pengajuan->status);
        $this->assertSame('Disetujui untuk lanjut ke PPK.', $pengajuan->catatan_kepala);
        $this->assertNotNull($pengajuan->kepala_approved_at);
    }

    #[Test]
    public function test_aturan_kepala_approve_menolak_catatan_di_atas_seribu_karakter(): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($kepala)
            ->post(route('approval.kepala.approve', $pengajuan), [
                'catatan' => str_repeat('a', 1001),
            ])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDiajukan')]
    public function test_aturan_kepala_approve_menolak_status_selain_diajukan(string $status): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($kepala)
            ->post(route('approval.kepala.approve', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsKepala')]
    public function test_aturan_kepala_approve_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'diajukan']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.kepala.approve', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    public static function actorsForbiddenToApproveAsKepala(): array
    {
        return [
            'ppk' => ['PPK'],
            'rt' => ['Koordinator RT'],
            'pegawai-internal' => ['Pegawai Internal'],
            'peserta' => ['Peserta Eksternal'],
            'admin-it' => ['Admin IT'],
        ];
    }

    #[Test]
    public function test_aturan_kepala_reject_menyimpan_ditolak_dan_catatan(): void
    {
        // PERLU KONFIRMASI: Kepala menolak pengajuan milik PIC lain.
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');

        $this->actingAs($kepala)
            ->post(route('approval.kepala.reject', $pengajuan), [
                'catatan' => 'Ditolak karena usulan belum layak.',
            ])
            ->assertRedirect(route('approval.kepala.index'));

        $pengajuan->refresh();
        $this->assertSame('ditolak', $pengajuan->status);
        $this->assertSame('Ditolak karena usulan belum layak.', $pengajuan->catatan_kepala);
    }

    #[Test]
    #[DataProvider('invalidRequiredNotes')]
    public function test_aturan_kepala_reject_menolak_catatan_tidak_valid(string $catatan): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($kepala)
            ->post(route('approval.kepala.reject', $pengajuan), ['catatan' => $catatan])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDiajukan')]
    public function test_aturan_kepala_reject_menolak_status_selain_diajukan(string $status): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($kepala)
            ->post(route('approval.kepala.reject', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsKepala')]
    public function test_aturan_kepala_reject_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'diajukan']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.kepala.reject', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    public function test_aturan_kepala_revisi_menyimpan_perlu_revisi_dan_catatan(): void
    {
        // PERLU KONFIRMASI: Kepala meminta revisi pengajuan milik PIC lain.
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');

        $this->actingAs($kepala)
            ->post(route('approval.kepala.revisi', $pengajuan), [
                'catatan' => 'Perbaiki deskripsi dan jadwal.',
            ])
            ->assertRedirect(route('approval.kepala.index'));

        $pengajuan->refresh();
        $this->assertSame('perlu_revisi', $pengajuan->status);
        $this->assertSame('Perbaiki deskripsi dan jadwal.', $pengajuan->catatan_kepala);
    }

    #[Test]
    #[DataProvider('invalidRequiredNotes')]
    public function test_aturan_kepala_revisi_menolak_catatan_tidak_valid(string $catatan): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', 'diajukan');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($kepala)
            ->post(route('approval.kepala.revisi', $pengajuan), ['catatan' => $catatan])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDiajukan')]
    public function test_aturan_kepala_revisi_menolak_status_selain_diajukan(string $status): void
    {
        [$kepala, $pengajuan] = $this->createActorAndPengajuan('Kepala', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($kepala)
            ->post(route('approval.kepala.revisi', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsKepala')]
    public function test_aturan_kepala_revisi_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'diajukan']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.kepala.revisi', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    public function test_aturan_ppk_approve_menyimpan_final_catatan_dan_waktu(): void
    {
        // PERLU KONFIRMASI: PPK menyetujui pengajuan milik PIC lain.
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');

        $this->actingAs($ppk)
            ->post(route('approval.ppk.approve', $pengajuan), [
                'catatan' => 'Anggaran disahkan.',
            ])
            ->assertRedirect(route('approval.ppk.index'));

        $pengajuan->refresh();
        $this->assertSame('disetujui_final', $pengajuan->status);
        $this->assertSame('Anggaran disahkan.', $pengajuan->catatan_ppk);
        $this->assertNotNull($pengajuan->ppk_approved_at);
    }

    #[Test]
    public function test_aturan_ppk_approve_menolak_catatan_di_atas_seribu_karakter(): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($ppk)
            ->post(route('approval.ppk.approve', $pengajuan), [
                'catatan' => str_repeat('a', 1001),
            ])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDisetujuiKepala')]
    public function test_aturan_ppk_approve_menolak_status_selain_disetujui_kepala(string $status): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($ppk)
            ->post(route('approval.ppk.approve', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsPpk')]
    public function test_aturan_ppk_approve_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'disetujui_kepala']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.ppk.approve', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    public static function actorsForbiddenToApproveAsPpk(): array
    {
        return [
            'kepala' => ['Kepala'],
            'rt' => ['Koordinator RT'],
            'pegawai-internal' => ['Pegawai Internal'],
            'peserta' => ['Peserta Eksternal'],
            'admin-it' => ['Admin IT'],
        ];
    }

    #[Test]
    public function test_karakterisasi_debt_pic_membuka_bimtek_show_mengubah_disetujui_final_menjadi_persiapan(): void
    {
        // DEBT: perubahan status lewat GET
        // PERLU KONFIRMASI
        $pic = $this->createUser('Pegawai Internal');
        $ppk = $this->createUser('PPK');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'disetujui_kepala',
        ]);

        $this->actingAs($ppk)
            ->post(route('approval.ppk.approve', $pengajuan), ['catatan' => 'Disahkan'])
            ->assertRedirect();
        $this->assertSame('disetujui_final', $pengajuan->fresh()->status);

        $this->actingAs($pic)
            ->get(route('bimtek.show', $pengajuan))
            ->assertOk();

        $this->assertSame('persiapan', $pengajuan->fresh()->status);
    }

    #[Test]
    public function test_aturan_ppk_reject_menyimpan_ditolak_dan_catatan(): void
    {
        // PERLU KONFIRMASI: PPK menolak pengajuan milik PIC lain.
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');

        $this->actingAs($ppk)
            ->post(route('approval.ppk.reject', $pengajuan), [
                'catatan' => 'Anggaran ditolak.',
            ])
            ->assertRedirect(route('approval.ppk.index'));

        $pengajuan->refresh();
        $this->assertSame('ditolak', $pengajuan->status);
        $this->assertSame('Anggaran ditolak.', $pengajuan->catatan_ppk);
    }

    #[Test]
    #[DataProvider('invalidRequiredNotes')]
    public function test_aturan_ppk_reject_menolak_catatan_tidak_valid(string $catatan): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($ppk)
            ->post(route('approval.ppk.reject', $pengajuan), ['catatan' => $catatan])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDisetujuiKepala')]
    public function test_aturan_ppk_reject_menolak_status_selain_disetujui_kepala(string $status): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($ppk)
            ->post(route('approval.ppk.reject', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsPpk')]
    public function test_aturan_ppk_reject_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'disetujui_kepala']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.ppk.reject', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    public function test_aturan_ppk_revisi_menyimpan_perlu_revisi_dan_catatan(): void
    {
        // PERLU KONFIRMASI: PPK meminta revisi pengajuan milik PIC lain.
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');

        $this->actingAs($ppk)
            ->post(route('approval.ppk.revisi', $pengajuan), [
                'catatan' => 'Sesuaikan nilai SBM.',
            ])
            ->assertRedirect(route('approval.ppk.index'));

        $pengajuan->refresh();
        $this->assertSame('perlu_revisi', $pengajuan->status);
        $this->assertSame('Sesuaikan nilai SBM.', $pengajuan->catatan_ppk);
    }

    #[Test]
    #[DataProvider('invalidRequiredNotes')]
    public function test_aturan_ppk_revisi_menolak_catatan_tidak_valid(string $catatan): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', 'disetujui_kepala');
        $before = $this->approvalState($pengajuan);

        $this->actingAs($ppk)
            ->post(route('approval.ppk.revisi', $pengajuan), ['catatan' => $catatan])
            ->assertSessionHasErrors('catatan');

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('allStatusesExceptDisetujuiKepala')]
    public function test_aturan_ppk_revisi_menolak_status_selain_disetujui_kepala(string $status): void
    {
        [$ppk, $pengajuan] = $this->createActorAndPengajuan('PPK', $status);
        $before = $this->approvalState($pengajuan);

        $response = $this->actingAs($ppk)
            ->post(route('approval.ppk.revisi', $pengajuan), [
                'catatan' => 'Harus ditolak',
            ]);

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    #[Test]
    #[DataProvider('actorsForbiddenToApproveAsPpk')]
    public function test_aturan_ppk_revisi_menolak_aktor_dan_admin_it(string $role): void
    {
        $actor = $this->createUser($role);
        $pengajuan = Bimtek::factory()->create(['status' => 'disetujui_kepala']);
        $before = $this->approvalState($pengajuan);

        $this->actingAs($actor)
            ->post(route('approval.ppk.revisi', $pengajuan), [
                'catatan' => 'Tidak berwenang',
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->approvalState($pengajuan->fresh()));
    }

    public static function allStatusesExceptDiajukan(): array
    {
        return self::statusDatasetExcept(['diajukan']);
    }

    public static function allStatusesExceptDisetujuiKepala(): array
    {
        return self::statusDatasetExcept(['disetujui_kepala']);
    }

    public static function invalidRequiredNotes(): array
    {
        return [
            'kosong' => [''],
            'lebih-dari-seribu' => [str_repeat('a', 1001)],
        ];
    }

    private function createUser(string $role): User
    {
        $roleModel = Role::firstOrCreate(['nama_peran' => $role]);

        return User::factory()->create([
            'role_id' => $roleModel->id,
            'is_active' => true,
        ]);
    }

    private function createActorAndPengajuan(string $role, string $status): array
    {
        $actor = $this->createUser($role);
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'catatan_kepala' => 'Catatan Kepala Lama',
            'catatan_ppk' => 'Catatan PPK Lama',
        ]);

        return [$actor, $pengajuan];
    }

    private function createPengajuanForEveryStatus(): array
    {
        $pengajuans = [];

        foreach (self::allBimtekStatuses() as $index => $status) {
            $pic = $this->createUser('Pegawai Internal');
            $pengajuans[$status] = Bimtek::factory()->create([
                'pic_user_id' => $pic->id,
                'status' => $status,
                'judul_rencana' => "Antrean {$index} {$status}",
            ]);
        }

        return $pengajuans;
    }

    private function approvalState(Bimtek $pengajuan): array
    {
        $attributes = $pengajuan->getRawOriginal();
        $fields = [
            'status',
            'catatan_kepala',
            'kepala_approved_at',
            'catatan_ppk',
            'ppk_approved_at',
        ];
        $state = [];

        foreach ($fields as $field) {
            $state[$field] = $attributes[$field] ?? null;
        }

        return $state;
    }

    private function assertDeniedByForbiddenOrSessionError(TestResponse $response): void
    {
        if ($response->getStatusCode() === 403) {
            return;
        }

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    private static function statusDatasetExcept(array $excludedStatuses): array
    {
        $dataset = [];

        foreach (self::allBimtekStatuses() as $status) {
            if (! in_array($status, $excludedStatuses, true)) {
                $dataset[$status] = [$status];
            }
        }

        return $dataset;
    }

    private static function allBimtekStatuses(): array
    {
        $migration = file_get_contents(
            dirname(__DIR__, 2).'/database/migrations/2024_01_01_000004_create_bimteks_table.php'
        );

        if (
            $migration === false
            || ! preg_match('/\$table->enum\(\\s*[\'"]status[\'"]\\s*,\\s*\[(.*?)\]\s*\)/s', $migration, $enum)
            || ! preg_match_all('/[\'"]([^\'"]+)[\'"]/', $enum[1], $statuses)
        ) {
            throw new \RuntimeException('Daftar enum status Bimtek tidak ditemukan pada migration.');
        }

        return $statuses[1];
    }
}
