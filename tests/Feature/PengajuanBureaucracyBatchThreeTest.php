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

class PengajuanBureaucracyBatchThreeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[DataProvider('rtIndexStatuses')]
    public function test_aturan_rt_index_menampilkan_atau_menolak_setiap_status(
        string $status,
        bool $shouldDisplay
    ): void {
        // BUG? Status registrasi dan persiapan_selesai tidak masuk whitelist RT index.
        $rt = $this->createUser('Koordinator RT');
        $pengajuan = $this->createPengajuanWithFacilities($status);

        $response = $this->actingAs($rt)->get(route('rt.index'));

        $response->assertOk()
            ->assertViewHas('pengajuans', function ($page) use ($pengajuan, $shouldDisplay) {
                $contains = $page->getCollection()->contains('id', $pengajuan->id);

                return $contains === $shouldDisplay;
            });
    }

    public static function rtIndexStatuses(): array
    {
        return self::statusExpectations([
            'disetujui_final',
            'persiapan',
            'registrasi',
            'persiapan_selesai',
            'berlangsung',
            'selesai',
        ]);
    }

    #[Test]
    #[DataProvider('rtShowStatuses')]
    public function test_aturan_rt_show_mengizinkan_hanya_status_yang_ditetapkan(
        string $status,
        bool $isAllowed
    ): void {
        // BUG? Status disetujui_kepala, disetujui_ppk, dan dibatalkan masih diterima oleh RT show.
        $rt = $this->createUser('Koordinator RT');
        $pengajuan = $this->createPengajuanWithFacilities($status);

        $response = $this->actingAs($rt)->get(route('rt.show', $pengajuan));

        if ($isAllowed) {
            $response->assertOk()
                ->assertViewIs('rt.show')
                ->assertViewHas('pengajuan', fn (Bimtek $viewPengajuan) => $viewPengajuan->is($pengajuan));

            return;
        }

        $this->assertNotSuccessfulResponse($response);
    }

    public static function rtShowStatuses(): array
    {
        return self::statusExpectations([
            'disetujui_final',
            'persiapan',
            'registrasi',
            'persiapan_selesai',
            'berlangsung',
            'selesai',
        ]);
    }

    #[Test]
    #[DataProvider('rtUpdateStatuses')]
    public function test_aturan_rt_update_mengizinkan_hanya_status_yang_ditetapkan(
        string $status,
        bool $isAllowed
    ): void {
        // BUG? Status disetujui_kepala, disetujui_ppk, dibatalkan, dan selesai masih diterima oleh RT update.
        $rt = $this->createUser('Koordinator RT');
        $pengajuan = $this->createPengajuanWithFacilities($status);
        $facility = $pengajuan->fasilitasLogistiks->first();
        $before = $this->rtState($pengajuan);

        $response = $this->actingAs($rt)
            ->patch(route('rt.update', $pengajuan), [
                'fasilitas_dipenuhi' => [$facility->id],
                'catatan_rt' => 'Catatan baru',
            ]);

        if ($isAllowed) {
            $response->assertRedirect(route('rt.show', $pengajuan));
            $this->assertSame('sebagian_dipenuhi', $pengajuan->fresh()->status_rt);

            return;
        }

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertSame($before, $this->rtState($pengajuan->fresh()));
    }

    public static function rtUpdateStatuses(): array
    {
        return self::statusExpectations([
            'disetujui_final',
            'persiapan',
            'registrasi',
            'persiapan_selesai',
            'berlangsung',
        ]);
    }

    #[Test]
    #[DataProvider('rtFulfillmentResults')]
    public function test_aturan_rt_update_menghasilkan_status_pemenuhan_dan_menyimpan_catatan(
        array $selectedIndexes,
        string $expectedRtStatus
    ): void {
        $rt = $this->createUser('Koordinator RT');
        $pengajuan = $this->createPengajuanWithFacilities('persiapan', 2);
        $facilities = $pengajuan->fasilitasLogistiks->values();
        $selectedIds = collect($selectedIndexes)
            ->map(fn (int $index) => $facilities[$index]->id)
            ->all();

        $this->actingAs($rt)
            ->patch(route('rt.update', $pengajuan), [
                'fasilitas_dipenuhi' => $selectedIds,
                'catatan_rt' => 'Fasilitas diperiksa oleh RT.',
            ])
            ->assertRedirect(route('rt.show', $pengajuan));

        $pengajuan->refresh();
        $this->assertSame($expectedRtStatus, $pengajuan->status_rt);
        $this->assertSame('Fasilitas diperiksa oleh RT.', $pengajuan->catatan_rt);

        foreach ($facilities as $index => $facility) {
            $expectedFulfilled = in_array($index, $selectedIndexes, true);
            $facility->refresh();
            $this->assertSame($expectedFulfilled, $facility->is_dipenuhi);
            $this->assertSame($expectedFulfilled ? 'tersedia' : 'diminta', $facility->status);
        }
    }

    public static function rtFulfillmentResults(): array
    {
        return [
            'tanpa-pilihan' => [[], 'belum_dipenuhi'],
            'sebagian' => [[0], 'sebagian_dipenuhi'],
            'semua' => [[0, 1], 'telah_dipenuhi'],
        ];
    }

    #[Test]
    #[DataProvider('invalidRtUpdates')]
    public function test_aturan_rt_update_menolak_input_tidak_valid_dan_tidak_mengubah_db(
        array $payload,
        string $errorField
    ): void {
        $rt = $this->createUser('Koordinator RT');
        $pengajuan = $this->createPengajuanWithFacilities('persiapan', 2, [
            'status_rt' => 'sebagian_dipenuhi',
            'catatan_rt' => 'Catatan awal',
        ]);
        $before = $this->rtState($pengajuan);

        $this->actingAs($rt)
            ->patch(route('rt.update', $pengajuan), $payload)
            ->assertSessionHasErrors($errorField);

        $this->assertSame($before, $this->rtState($pengajuan->fresh()));
    }

    public static function invalidRtUpdates(): array
    {
        return [
            'id-fasilitas-tidak-ada' => [[
                'fasilitas_dipenuhi' => [(string) \Illuminate\Support\Str::uuid()],
                'catatan_rt' => 'Catatan tidak boleh tersimpan',
            ], 'fasilitas_dipenuhi.0'],
            'catatan-lebih-dari-seribu' => [[
                'fasilitas_dipenuhi' => [],
                'catatan_rt' => str_repeat('a', 1001),
            ], 'catatan_rt'],
        ];
    }

    #[Test]
    #[DataProvider('rolesOutsideRtRoutes')]
    public function test_karakterisasi_role_selain_rt_ditolak_pada_route(string $route, string $role): void
    {
        // PERLU KONFIRMASI: middleware rt saat ini hanya menerima Koordinator RT.
        $actor = $this->createUser($role);
        $pengajuan = $this->createPengajuanWithFacilities('persiapan');

        $method = $route === 'rt.update' ? 'patch' : 'get';
        $payload = $route === 'rt.update'
            ? ['fasilitas_dipenuhi' => [], 'catatan_rt' => 'Ditolak']
            : [];

        $this->actingAs($actor)
            ->{$method}(route($route, $pengajuan), $payload)
            ->assertForbidden();
    }

    public static function rolesOutsideRtRoutes(): array
    {
        $cases = [];

        foreach (['rt.index', 'rt.show', 'rt.update'] as $route) {
            foreach (['Kepala', 'PPK', 'Pegawai Internal'] as $role) {
                $cases[$route.'-'.$role] = [$route, $role];
            }
        }

        return $cases;
    }

    #[Test]
    public function test_aturan_alur_penuh_revisi_kepala_sampai_rt_mengubah_fasilitas(): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $kepala = $this->createUser('Kepala');
        $ppk = $this->createUser('PPK');
        $rt = $this->createUser('Koordinator RT');

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $this->validSubmissionPayload())
            ->assertRedirect();

        $pengajuan = Bimtek::query()->sole();
        $this->assertSame($pic->id, $pengajuan->pic_user_id);
        $this->assertSame('diajukan', $pengajuan->status);

        $this->actingAs($kepala)
            ->post(route('approval.kepala.revisi', $pengajuan), [
                'catatan' => 'Perbaiki uraian kegiatan.',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('perlu_revisi', $pengajuan->status);
        $this->assertSame('Perbaiki uraian kegiatan.', $pengajuan->catatan_kepala);

        $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $this->validSubmissionPayload([
                'judul_rencana' => 'Pengajuan Revisi Kepala',
            ]))
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('diajukan', $pengajuan->status);
        $this->assertSame('Pengajuan Revisi Kepala', $pengajuan->judul_rencana);

        $this->actingAs($kepala)
            ->post(route('approval.kepala.approve', $pengajuan), [
                'catatan' => 'Revisi sudah sesuai.',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('disetujui_kepala', $pengajuan->status);
        $this->assertNotNull($pengajuan->kepala_approved_at);
        $this->assertSame('Revisi sudah sesuai.', $pengajuan->catatan_kepala);

        $this->actingAs($ppk)
            ->post(route('approval.ppk.approve', $pengajuan), [
                'catatan' => 'Anggaran final disetujui.',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('disetujui_final', $pengajuan->status);
        $this->assertNotNull($pengajuan->ppk_approved_at);
        $this->assertSame('Anggaran final disetujui.', $pengajuan->catatan_ppk);

        $facility = $pengajuan->fasilitasLogistiks()->firstOrFail();
        $this->actingAs($rt)
            ->patch(route('rt.update', $pengajuan), [
                'fasilitas_dipenuhi' => [$facility->id],
                'catatan_rt' => 'Semua fasilitas siap.',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $facility->refresh();
        $this->assertSame('telah_dipenuhi', $pengajuan->status_rt);
        $this->assertSame('Semua fasilitas siap.', $pengajuan->catatan_rt);
        $this->assertTrue($facility->is_dipenuhi);
        $this->assertSame('tersedia', $facility->status);
    }

    private function createUser(string $role): User
    {
        $roleModel = Role::firstOrCreate(['nama_peran' => $role]);

        return User::factory()->create([
            'role_id' => $roleModel->id,
            'is_active' => true,
        ]);
    }

    private function createPengajuanWithFacilities(
        string $status,
        int $facilityCount = 2,
        array $bimtekOverrides = []
    ): Bimtek {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create(array_merge([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'judul_rencana' => 'Kebutuhan RT '.$status,
            'status_rt' => 'belum_dipenuhi',
            'catatan_rt' => 'Catatan awal',
        ], $bimtekOverrides));

        foreach (range(1, $facilityCount) as $index) {
            $pengajuan->fasilitasLogistiks()->create([
                'nama_fasilitas' => 'Fasilitas '.$index,
                'jumlah' => 1,
                'satuan' => 'Unit',
                'is_dipenuhi' => false,
                'status' => 'diminta',
            ]);
        }

        return $pengajuan->load('fasilitasLogistiks');
    }

    private function validSubmissionPayload(array $overrides = []): array
    {
        return array_merge([
            'judul_rencana' => 'Pengajuan Alur Penuh',
            'jumlah_peserta' => 20,
            'tempat_kegiatan_rencana' => 'Padang',
            'sumber_pembiayaan' => 'DIPA',
            'tanggal_mulai_rencana' => now()->addDays(10)->toDateString(),
            'tanggal_selesai_rencana' => now()->addDays(12)->toDateString(),
            'deskripsi_rencana' => 'Deskripsi alur lengkap',
            'mode_pelaksanaan' => 'offline',
            'jenis_kegiatan' => 'internal',
            'anggaran' => [[
                'nama_item' => 'Konsumsi',
                'kategori' => 'konsumsi',
                'volume_1' => 20,
                'satuan_primary' => 'orang',
                'volume_2' => 1,
                'satuan_secondary' => 'hari',
                'harga_satuan' => 50000,
                'harga_satuan_sbm' => 50000,
                'total_biaya' => 1000000,
            ]],
            'fasilitas' => [[
                'nama' => 'Proyektor',
                'jumlah' => 1,
                'satuan' => 'Unit',
            ]],
        ], $overrides);
    }

    private function rtState(Bimtek $pengajuan): array
    {
        $pengajuan->load('fasilitasLogistiks');

        return [
            'status_rt' => $pengajuan->status_rt,
            'catatan_rt' => $pengajuan->catatan_rt,
            'facilities' => $pengajuan->fasilitasLogistiks
                ->map(fn ($facility) => $facility->only(['id', 'is_dipenuhi', 'status']))
                ->all(),
        ];
    }

    private function assertNotSuccessfulResponse(TestResponse $response): void
    {
        if ($response->getStatusCode() === 403) {
            $response->assertForbidden();

            return;
        }

        $this->assertTrue(
            $response->isRedirection(),
            'Respons penolakan harus berupa 403 atau redirect dengan session error.'
        );
        $response->assertSessionHas('error');
    }

    private function assertDeniedByForbiddenOrSessionError(TestResponse $response): void
    {
        $this->assertNotSuccessfulResponse($response);
    }

    private static function statusExpectations(array $allowedStatuses): array
    {
        $dataset = [];

        foreach (self::allBimtekStatuses() as $status) {
            $dataset[$status] = [$status, in_array($status, $allowedStatuses, true)];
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
