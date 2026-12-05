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

class PengajuanBureaucracyBatchOneTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function test_karakterisasi_pengajuan_index_pic_hanya_melihat_pengajuan_miliknya(): void
    {
        // PERLU KONFIRMASI
        $pic = $this->createUser('Pegawai Internal');
        $otherPic = $this->createUser('Pegawai Internal');
        $owned = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'judul_rencana' => 'Pengajuan Milik PIC',
        ]);
        Bimtek::factory()->create([
            'pic_user_id' => $otherPic->id,
            'judul_rencana' => 'Pengajuan Milik PIC Lain',
        ]);

        $response = $this->actingAs($pic)->get(route('pengajuan.index'));

        $response->assertOk()
            ->assertSee('Pengajuan Milik PIC')
            ->assertDontSee('Pengajuan Milik PIC Lain')
            ->assertViewHas('pengajuans', function ($pengajuans) use ($owned) {
                return $pengajuans->getCollection()->pluck('id')->all() === [$owned->id];
            });
    }

    #[Test]
    public function test_karakterisasi_pengajuan_index_admin_it_melihat_semua_pengajuan(): void
    {
        // PERLU KONFIRMASI
        $admin = $this->createUser('Admin IT');
        $firstPic = $this->createUser('Pegawai Internal');
        $secondPic = $this->createUser('Pegawai Internal');
        $first = Bimtek::factory()->create(['pic_user_id' => $firstPic->id]);
        $second = Bimtek::factory()->create(['pic_user_id' => $secondPic->id]);

        $response = $this->actingAs($admin)->get(route('pengajuan.index'));

        $response->assertOk()
            ->assertViewHas('pengajuans', function ($pengajuans) use ($first, $second) {
                $ids = $pengajuans->getCollection()->pluck('id');

                return $ids->contains($first->id) && $ids->contains($second->id);
            });
    }

    #[Test]
    #[DataProvider('pengajuanIndexGlobalRoles')]
    public function test_karakterisasi_pengajuan_index_global_role_melihat_pengajuan_lintas_pic(string $role): void
    {
        // PERLU KONFIRMASI
        $actor = $this->createUser($role);
        $firstPic = $this->createUser('Pegawai Internal');
        $secondPic = $this->createUser('Pegawai Internal');
        $first = Bimtek::factory()->create(['pic_user_id' => $firstPic->id]);
        $second = Bimtek::factory()->create(['pic_user_id' => $secondPic->id]);

        $response = $this->actingAs($actor)->get(route('pengajuan.index'));

        $response->assertOk()
            ->assertViewHas('pengajuans', function ($pengajuans) use ($first, $second) {
                $ids = $pengajuans->getCollection()->pluck('id');

                return $ids->contains($first->id) && $ids->contains($second->id);
            });
    }

    public static function pengajuanIndexGlobalRoles(): array
    {
        return [
            'kepala' => ['Kepala'],
            'ppk' => ['PPK'],
        ];
    }

    #[Test]
    #[DataProvider('rolesOutsidePengajuanRoute')]
    public function test_karakterisasi_pengajuan_index_menolak_role_di_luar_middleware(string $role): void
    {
        // PERLU KONFIRMASI: route diizinkan untuk Admin IT, Kepala, PPK, dan Pegawai Internal.
        $actor = $this->createUser($role);

        $this->actingAs($actor)
            ->get(route('pengajuan.index'))
            ->assertForbidden();
    }

    public static function rolesOutsidePengajuanRoute(): array
    {
        return [
            'koordinator-rt' => ['Koordinator RT'],
            'peserta' => ['Peserta Eksternal'],
        ];
    }

    #[Test]
    public function test_aturan_pengajuan_store_dapat_menyimpan_draft_dengan_field_minimal(): void
    {
        $pic = $this->createUser('Pegawai Internal');

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), [
                'save_draft' => '1',
                'judul_rencana' => 'Draft Minimal',
                'jumlah_peserta' => 25,
            ])
            ->assertRedirect();

        $pengajuan = Bimtek::query()->sole();

        $this->assertSame('draft_pic', $pengajuan->status);
        $this->assertSame($pic->id, $pengajuan->pic_user_id);
        $this->assertSame('Draft Minimal', $pengajuan->judul_rencana);
        $this->assertSame(25, $pengajuan->jumlah_peserta);
    }

    #[Test]
    public function test_aturan_pengajuan_store_submit_lengkap_membuat_diajukan_dengan_pic_login(): void
    {
        $pic = $this->createUser('Pegawai Internal');

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $this->validPengajuanPayload())
            ->assertRedirect();

        $pengajuan = Bimtek::query()->sole();

        $this->assertSame('diajukan', $pengajuan->status);
        $this->assertSame($pic->id, $pengajuan->pic_user_id);
        $this->assertSame('Bimtek Pelatihan', $pengajuan->judul_rencana);
    }

    #[Test]
    #[DataProvider('invalidStoreScalarInputs')]
    public function test_aturan_pengajuan_store_menolak_input_invalid_di_server(
        string $field,
        mixed $value
    ): void {
        $pic = $this->createUser('Pegawai Internal');
        $payload = $this->validPengajuanPayload();
        $payload[$field] = $value;

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $payload)
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('bimteks', 0);
    }

    public static function invalidStoreScalarInputs(): array
    {
        return [
            'judul-kosong' => ['judul_rencana', ''],
            'jumlah-nol' => ['jumlah_peserta', 0],
            'jumlah-bukan-angka' => ['jumlah_peserta', 'dua puluh'],
        ];
    }

    #[Test]
    #[DataProvider('invalidStoreDateInputs')]
    public function test_aturan_pengajuan_store_menolak_urutan_tanggal_invalid(
        array $dateOverrides,
        string $errorField
    ): void {
        $pic = $this->createUser('Pegawai Internal');
        $payload = array_merge($this->validPengajuanPayload(), $dateOverrides);

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $payload)
            ->assertSessionHasErrors($errorField);

        $this->assertDatabaseCount('bimteks', 0);
    }

    public static function invalidStoreDateInputs(): array
    {
        $start = now()->addDays(5)->toDateString();

        return [
            'mulai-masa-lalu' => [[
                'tanggal_mulai_rencana' => now()->subDay()->toDateString(),
                'tanggal_selesai_rencana' => $start,
            ], 'tanggal_mulai_rencana'],
            'selesai-sebelum-mulai' => [[
                'tanggal_mulai_rencana' => $start,
                'tanggal_selesai_rencana' => now()->addDays(4)->toDateString(),
            ], 'tanggal_selesai_rencana'],
        ];
    }

    #[Test]
    public function test_aturan_pengajuan_store_menyimpan_data_anak_anggaran_dan_fasilitas(): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $payload = $this->validPengajuanPayload();
        $payload['anggaran'] = [[
            'nama_item' => 'Konsumsi Pelatihan',
            'kategori' => 'konsumsi',
            'volume_1' => 20,
            'satuan_primary' => 'orang',
            'volume_2' => 2,
            'satuan_secondary' => 'hari',
            'harga_satuan' => 50000,
            'harga_satuan_sbm' => 45000,
            'total_biaya' => 2000000,
        ]];
        $payload['fasilitas'] = [[
            'nama' => 'Proyektor',
            'jumlah' => 1,
            'satuan' => 'Unit',
        ]];

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $payload)
            ->assertRedirect();

        $pengajuan = Bimtek::query()->sole();

        $this->assertDatabaseHas('kebutuhan_anggarans', [
            'bimtek_id' => $pengajuan->id,
            'nama_item' => 'Konsumsi Pelatihan',
            'total_biaya' => 2000000,
        ]);
        $this->assertDatabaseHas('fasilitas_logistiks', [
            'bimtek_id' => $pengajuan->id,
            'nama_fasilitas' => 'Proyektor',
            'jumlah' => 1,
            'status' => 'diminta',
        ]);
    }

    #[Test]
    public function test_aturan_pengajuan_store_mengabaikan_pic_user_id_dari_payload(): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $otherPic = $this->createUser('Pegawai Internal');
        $payload = $this->validPengajuanPayload();
        $payload['pic_user_id'] = $otherPic->id;

        $this->actingAs($pic)
            ->post(route('pengajuan.store'), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('bimteks', [
            'judul_rencana' => 'Bimtek Pelatihan',
            'pic_user_id' => $pic->id,
        ]);
        $this->assertDatabaseMissing('bimteks', [
            'judul_rencana' => 'Bimtek Pelatihan',
            'pic_user_id' => $otherPic->id,
        ]);
    }

    #[Test]
    #[DataProvider('rolesForbiddenToStoreOrUpdatePengajuan')]
    public function test_aturan_pengajuan_store_menolak_aktor_tidak_berwenang(string $role): void
    {
        $actor = $this->createUser($role);

        $this->actingAs($actor)
            ->post(route('pengajuan.store'), $this->validPengajuanPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('bimteks', 0);
    }

    public static function rolesForbiddenToStoreOrUpdatePengajuan(): array
    {
        return [
            'kepala' => ['Kepala'],
            'ppk' => ['PPK'],
            'koordinator-rt' => ['Koordinator RT'],
            'peserta' => ['Peserta Eksternal'],
        ];
    }

    #[Test]
    public function test_aturan_pengajuan_update_submit_draft_mengajukan_dan_menyimpan_perubahan(): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'draft_pic',
            'judul_rencana' => 'Judul Lama',
        ]);
        $payload = $this->validPengajuanPayload([
            'judul_rencana' => 'Judul Setelah Update',
            'jumlah_peserta' => 30,
        ]);

        $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $payload)
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('diajukan', $pengajuan->status);
        $this->assertSame('Judul Setelah Update', $pengajuan->judul_rencana);
        $this->assertSame(30, $pengajuan->jumlah_peserta);
    }

    #[Test]
    #[DataProvider('revisionOrigins')]
    public function test_aturan_pengajuan_update_submit_ulang_dari_perlu_revisi_menjadi_diajukan(
        string $revisionOrigin,
        ?string $kepalaApprovedAt
    ): void {
        // BUG? Pasca-revisi PPK, penanda kepala_approved_at saat ini mengarahkan status ke disetujui_kepala.
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'perlu_revisi',
            'kepala_approved_at' => $kepalaApprovedAt,
            'catatan_kepala' => $revisionOrigin === 'Kepala' ? 'Revisi dari Kepala' : 'Disetujui Kepala',
            'catatan_ppk' => $revisionOrigin === 'PPK' ? 'Revisi dari PPK' : null,
        ]);

        $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $this->validPengajuanPayload([
                'judul_rencana' => 'Hasil Revisi PPK',
            ]))
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('diajukan', $pengajuan->status);
        $this->assertSame('Hasil Revisi PPK', $pengajuan->judul_rencana);
    }

    public static function revisionOrigins(): array
    {
        return [
            'revisi-kepala' => ['Kepala', null],
            'revisi-ppk' => ['PPK', now()->subDay()->toDateTimeString()],
        ];
    }

    #[Test]
    public function test_aturan_pengajuan_update_save_draft_tetap_draft_dan_tidak_menduplikasi_data_anak(): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'draft_pic',
        ]);
        $pengajuan->kebutuhanAnggarans()->create([
            'nama_item' => 'Item Lama',
            'kategori' => 'lainnya',
            'volume_1' => 1,
            'satuan_1' => 'Unit',
            'volume_2' => 1,
            'satuan_2' => 'Paket',
            'harga_satuan' => 100000,
            'harga_satuan_sbm' => 100000,
        ]);
        $pengajuan->fasilitasLogistiks()->create([
            'nama_fasilitas' => 'Fasilitas Lama',
            'jumlah' => 1,
            'satuan' => 'Unit',
        ]);
        $payload = [
            'save_draft' => '1',
            'judul_rencana' => 'Draft Diperbarui',
            'jumlah_peserta' => 12,
            'anggaran' => [[
                'nama_item' => 'Item Baru',
                'kategori' => 'lainnya',
                'volume_1' => 2,
                'satuan_primary' => 'Unit',
                'volume_2' => 1,
                'satuan_secondary' => 'Paket',
                'harga_satuan' => 150000,
                'harga_satuan_sbm' => 150000,
                'total_biaya' => 300000,
            ]],
            'fasilitas' => [[
                'nama' => 'Fasilitas Baru',
                'jumlah' => 2,
                'satuan' => 'Unit',
            ]],
        ];

        $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $payload)
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('draft_pic', $pengajuan->status);
        $this->assertSame('Draft Diperbarui', $pengajuan->judul_rencana);
        $this->assertDatabaseCount('kebutuhan_anggarans', 1);
        $this->assertDatabaseCount('fasilitas_logistiks', 1);
        $this->assertDatabaseHas('kebutuhan_anggarans', [
            'bimtek_id' => $pengajuan->id,
            'nama_item' => 'Item Baru',
        ]);
        $this->assertDatabaseHas('fasilitas_logistiks', [
            'bimtek_id' => $pengajuan->id,
            'nama_fasilitas' => 'Fasilitas Baru',
            'jumlah' => 2,
        ]);
    }

    #[Test]
    #[DataProvider('invalidUpdateScalarInputs')]
    public function test_aturan_pengajuan_update_menolak_input_invalid_di_server(
        string $field,
        mixed $value
    ): void {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'draft_pic',
            'judul_rencana' => 'Judul Asli',
        ]);
        $payload = $this->validPengajuanPayload();
        $payload[$field] = $value;

        $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $payload)
            ->assertSessionHasErrors($field);

        $pengajuan->refresh();
        $this->assertSame('draft_pic', $pengajuan->status);
        $this->assertSame('Judul Asli', $pengajuan->judul_rencana);
    }

    public static function invalidUpdateScalarInputs(): array
    {
        return [
            'judul-kosong' => ['judul_rencana', ''],
            'jumlah-nol' => ['jumlah_peserta', 0],
            'jumlah-bukan-angka' => ['jumlah_peserta', 'dua puluh'],
            'selesai-sebelum-mulai' => ['tanggal_selesai_rencana', now()->addDays(4)->toDateString()],
        ];
    }

    #[Test]
    #[DataProvider('invalidPengajuanUpdateStatuses')]
    public function test_aturan_pengajuan_update_menolak_semua_status_non_editable(string $status): void
    {
        // BUG? Dataset "diajukan" saat ini masih diterima dan diubah oleh update.
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
            'judul_rencana' => 'Judul Status Tidak Valid',
        ]);

        $response = $this->actingAs($pic)
            ->put(route('pengajuan.update', $pengajuan), $this->validPengajuanPayload([
                'judul_rencana' => 'Perubahan yang Harus Ditolak',
            ]));

        $this->assertDeniedByForbiddenOrSessionError($response);
        $pengajuan->refresh();
        $this->assertSame($status, $pengajuan->status);
        $this->assertSame('Judul Status Tidak Valid', $pengajuan->judul_rencana);
    }

    public static function invalidPengajuanUpdateStatuses(): array
    {
        return self::statusDatasetExcept(['draft_pic', 'perlu_revisi']);
    }

    #[Test]
    #[DataProvider('actorsForbiddenToUpdatePengajuan')]
    public function test_aturan_pengajuan_update_menolak_aktor_tidak_berwenang(string $actorType): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'draft_pic',
        ]);
        $actor = $actorType === 'PIC lain'
            ? $this->createUser('Pegawai Internal')
            : $this->createUser($actorType);

        $this->actingAs($actor)
            ->put(route('pengajuan.update', $pengajuan), $this->validPengajuanPayload())
            ->assertForbidden();

        $this->assertSame('draft_pic', $pengajuan->fresh()->status);
    }

    public static function actorsForbiddenToUpdatePengajuan(): array
    {
        return [
            'pic-lain' => ['PIC lain'],
            'kepala' => ['Kepala'],
            'ppk' => ['PPK'],
            'koordinator-rt' => ['Koordinator RT'],
        ];
    }

    #[Test]
    #[DataProvider('deletableStatusesAndActors')]
    public function test_aturan_pengajuan_destroy_mengizinkan_status_dan_aktor_yang_ditetapkan(
        string $status,
        string $actorType
    ): void {
        $pic = $this->createUser('Pegawai Internal');
        $actor = $actorType === 'Admin IT'
            ? $this->createUser('Admin IT')
            : $pic;
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
        ]);

        $this->actingAs($actor)
            ->delete(route('pengajuan.destroy', $pengajuan))
            ->assertRedirect();

        $this->assertDatabaseMissing('bimteks', ['id' => $pengajuan->id]);
    }

    public static function deletableStatusesAndActors(): array
    {
        $cases = [];

        foreach (['draft_pic', 'diajukan', 'perlu_revisi'] as $status) {
            foreach (['PIC pengaju', 'Admin IT'] as $actor) {
                $cases["{$status}-".str_replace(' ', '-', strtolower($actor))] = [$status, $actor];
            }
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('actorsForbiddenToDestroyPengajuan')]
    public function test_aturan_pengajuan_destroy_menolak_aktor_tidak_berwenang(string $actorType): void
    {
        $pic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'draft_pic',
        ]);
        $actor = $actorType === 'PIC lain'
            ? $this->createUser('Pegawai Internal')
            : $this->createUser($actorType);

        $this->actingAs($actor)
            ->delete(route('pengajuan.destroy', $pengajuan))
            ->assertForbidden();

        $this->assertDatabaseHas('bimteks', ['id' => $pengajuan->id]);
    }

    public static function actorsForbiddenToDestroyPengajuan(): array
    {
        return [
            'pic-lain' => ['PIC lain'],
            'kepala' => ['Kepala'],
            'ppk' => ['PPK'],
            'koordinator-rt' => ['Koordinator RT'],
            'peserta' => ['Peserta Eksternal'],
        ];
    }

    #[Test]
    #[DataProvider('nonDeletableStatusesAndActors')]
    public function test_aturan_pengajuan_destroy_menolak_semua_status_non_deletable(
        string $status,
        string $actorType
    ): void {
        // BUG? PIC dan Admin IT saat ini masih dapat menghapus disetujui_kepala, disetujui_ppk,
        // ditolak, dibatalkan, registrasi, dan persiapan_selesai.
        $pic = $this->createUser('Pegawai Internal');
        $actor = $actorType === 'Admin IT'
            ? $this->createUser('Admin IT')
            : $pic;
        $pengajuan = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => $status,
        ]);

        $response = $this->actingAs($actor)
            ->delete(route('pengajuan.destroy', $pengajuan));

        $this->assertDeniedByForbiddenOrSessionError($response);
        $this->assertDatabaseHas('bimteks', [
            'id' => $pengajuan->id,
            'status' => $status,
        ]);
    }

    public static function nonDeletableStatusesAndActors(): array
    {
        $cases = [];

        foreach (self::statusesExcept(['draft_pic', 'diajukan', 'perlu_revisi']) as $status) {
            foreach (['PIC pengaju', 'Admin IT'] as $actor) {
                $cases["{$status}-".str_replace(' ', '-', strtolower($actor))] = [$status, $actor];
            }
        }

        return $cases;
    }

    #[Test]
    public function test_karakterisasi_pengajuan_show_menolak_pic_lain(): void
    {
        // PERLU KONFIRMASI
        $owner = $this->createUser('Pegawai Internal');
        $otherPic = $this->createUser('Pegawai Internal');
        $pengajuan = Bimtek::factory()->create(['pic_user_id' => $owner->id]);

        $this->actingAs($otherPic)
            ->get(route('pengajuan.show', $pengajuan))
            ->assertForbidden();
    }

    private function createUser(string $role): User
    {
        $roleModel = Role::firstOrCreate(['nama_peran' => $role]);

        return User::factory()->create([
            'role_id' => $roleModel->id,
            'is_active' => true,
        ]);
    }

    private function validPengajuanPayload(array $overrides = []): array
    {
        return array_merge([
            'judul_rencana' => 'Bimtek Pelatihan',
            'jumlah_peserta' => 20,
            'tempat_kegiatan_rencana' => 'Padang',
            'sumber_pembiayaan' => 'DIPA',
            'tanggal_mulai_rencana' => now()->addDays(5)->toDateString(),
            'tanggal_selesai_rencana' => now()->addDays(7)->toDateString(),
            'deskripsi_rencana' => 'Deskripsi pengajuan',
            'mode_pelaksanaan' => 'offline',
            'jenis_kegiatan' => 'internal',
        ], $overrides);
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

        foreach (self::statusesExcept($excludedStatuses) as $status) {
            $dataset[$status] = [$status];
        }

        return $dataset;
    }

    private static function statusesExcept(array $excludedStatuses): array
    {
        return array_values(array_filter(
            self::allBimtekStatuses(),
            fn (string $status) => ! in_array($status, $excludedStatuses, true)
        ));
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
