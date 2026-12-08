<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Materi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Batch2TestFactory;
use Tests\TestCase;

class Batch2MateriTest extends TestCase
{
    use RefreshDatabase;

    private const STATUSES = [
        'draft_pic',
        'diajukan',
        'perlu_revisi',
        'disetujui_kepala',
        'disetujui_ppk',
        'disetujui_final',
        'ditolak',
        'persiapan',
        'registrasi',
        'persiapan_selesai',
        'berlangsung',
        'selesai',
        'dibatalkan',
    ];

    // TERBUKA: baca aktor berwenang pada draft_pic, diajukan, perlu_revisi,
    // disetujui_kepala, disetujui_ppk, disetujui_final, dan ditolak.
    // Dampak hapus materi setelah persiapan_selesai terhadap prasyarat juga tidak di-assert.

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('filesystems.upload_disk'));
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 9, 0, 0, config('app.timezone')));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    #[DataProvider('readActorProvider')]
    public function test_aturan_akses_baca_materi_per_aktor_dan_varian_verifikasi(
        string $actorKey,
        string $operation,
        bool $requiresVerification
    ): void {
        // BUG? Peserta lintas Bimtek, peserta non-verified, dan PIC/Panitia Bimtek lain ditolak.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $response = $actor
            ? $this->actingAs($actor)->get($this->routeUrl($operation, $scenario['bimtek'], $material))
            : $this->get($this->routeUrl($operation, $scenario['bimtek'], $material));

        if ($actor === null) {
            $response->assertRedirect(route('login'));

            return;
        }

        if (in_array($actorKey, ['pic', 'panitia', 'peserta_verified'], true)) {
            $response->assertOk();

            return;
        }

        $this->assertFalse($response->isSuccessful(), "BUG? {$actorKey} tidak boleh membaca {$operation}.");
    }

    public static function readActorProvider(): array
    {
        $actors = [
            'pic',
            'panitia',
            'peserta_verified',
            'peserta_bimtek_lain',
            'peserta_invited',
            'peserta_pending',
            'peserta_rejected',
            'pic_bimtek_lain',
            'panitia_bimtek_lain',
            'tamu',
        ];
        $datasets = [];

        foreach ([true, false] as $requiresVerification) {
            foreach (['index', 'preview', 'download'] as $operation) {
                foreach ($actors as $actor) {
                    if (! $requiresVerification && in_array(
                        $actor,
                        ['peserta_invited', 'peserta_pending', 'peserta_rejected'],
                        true
                    )) {
                        continue;
                    }
                    $datasets[implode('-', [
                        $requiresVerification ? 'with-verification' : 'without-verification',
                        $operation,
                        $actor,
                    ])] = [$actor, $operation, $requiresVerification];
                }
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('nonVerifiedReadCharacterizationProvider')]
    public function test_karakterisasi_peserta_non_verified_boleh_baca_materi_tanpa_syarat_verifikasi(
        string $actorKey,
        string $operation
    ): void {
        // PERLU KONFIRMASI: middleware bypass ketika butuh_verifikasi_dokumen=false.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $this->actingAs($actor)
            ->get($this->routeUrl($operation, $scenario['bimtek'], $material))
            ->assertOk();
    }

    public static function nonVerifiedReadCharacterizationProvider(): array
    {
        $datasets = [];
        foreach (['peserta_invited', 'peserta_pending', 'peserta_rejected'] as $actor) {
            foreach (['index', 'preview', 'download'] as $operation) {
                $datasets["{$actor}-{$operation}"] = [$actor, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('characterizationReadActorProvider')]
    public function test_karakterisasi_akses_baca_materi_aktor_tidak_terkait(
        string $actorKey,
        string $operation
    ): void {
        // PERLU KONFIRMASI: perilaku saat ini menolak Admin IT, Kepala, PPK, dan pegawai tidak terkait.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $this->actingAs($actor)
            ->get($this->routeUrl($operation, $scenario['bimtek'], $material))
            ->assertForbidden();
    }

    public static function characterizationReadActorProvider(): array
    {
        $datasets = [];
        foreach (['pegawai_non_panitia', 'kepala', 'ppk', 'admin_it'] as $actor) {
            foreach (['index', 'preview', 'download'] as $operation) {
                $datasets["{$actor}-{$operation}"] = [$actor, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('readStatusProvider')]
    public function test_aturan_matriks_status_baca_materi(string $status, string $operation): void
    {
        // BUG? persiapan/registrasi/persiapan_selesai/berlangsung/selesai boleh; dibatalkan ditolak.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $material = Batch2TestFactory::material($scenario['bimtek']);

        $response = $this->actingAs($scenario['pic'])
            ->get($this->routeUrl($operation, $scenario['bimtek'], $material));

        if ($status === 'dibatalkan') {
            $this->assertFalse($response->isSuccessful());

            return;
        }

        $response->assertOk();
    }

    public static function readStatusProvider(): array
    {
        $datasets = [];
        foreach (['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung', 'selesai', 'dibatalkan'] as $status) {
            foreach (['index', 'preview', 'download'] as $operation) {
                $datasets["{$status}-{$operation}"] = [$status, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('manageActorProvider')]
    public function test_aturan_akses_kelola_materi_per_aktor(
        string $actorKey,
        string $operation,
        bool $requiresVerification
    ): void {
        // BUG? Hanya PIC/Panitia Bimtek terkait boleh create/store/edit/update/destroy.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation($operation, $scenario['bimtek'], $material, $actor);

        if (in_array($actorKey, ['pic', 'panitia'], true)) {
            $this->assertLessThan(400, $response->getStatusCode());

            return;
        }

        if ($actor === null) {
            $response->assertRedirect(route('login'));
        } else {
            $this->assertFalse($response->isSuccessful(), "BUG? {$actorKey} tidak boleh {$operation}.");
        }
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function manageActorProvider(): array
    {
        $actors = [
            'pic',
            'panitia',
            'pegawai_non_panitia',
            'peserta_verified',
            'peserta_bimtek_lain',
            'peserta_invited',
            'peserta_pending',
            'peserta_rejected',
            'pic_bimtek_lain',
            'panitia_bimtek_lain',
            'kepala',
            'ppk',
            'admin_it',
            'tamu',
        ];
        $datasets = [];
        foreach ([true, false] as $requiresVerification) {
            foreach (['create', 'store', 'edit', 'update', 'destroy'] as $operation) {
                foreach ($actors as $actor) {
                    $datasets[implode('-', [
                        $requiresVerification ? 'with-verification' : 'without-verification',
                        $operation,
                        $actor,
                    ])] = [$actor, $operation, $requiresVerification];
                }
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('manageStatusProvider')]
    public function test_aturan_matriks_status_kelola_materi(string $status, string $operation): void
    {
        // BUG? Tujuh status awal, selesai, dan dibatalkan menolak seluruh kelola.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation($operation, $scenario['bimtek'], $material, $scenario['pic']);

        if (in_array($status, ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung'], true)) {
            $this->assertLessThan(400, $response->getStatusCode());

            return;
        }

        $this->assertFalse($response->isSuccessful(), "BUG? {$operation} harus ditolak pada {$status}.");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function manageStatusProvider(): array
    {
        $datasets = [];
        foreach (self::STATUSES as $status) {
            foreach (['create', 'store', 'edit', 'update', 'destroy'] as $operation) {
                $datasets["{$status}-{$operation}"] = [$status, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('invalidStoreProvider')]
    public function test_aturan_validasi_store_materi(string $case): void
    {
        // BUG? judul, tipe, MIME, dan ukuran maksimum 20 MB wajib divalidasi.
        $scenario = Batch2TestFactory::tugasScenario('persiapan');
        $payload = [
            'judul' => 'Materi Valid',
            'tipe' => 'materi',
            'file' => UploadedFile::fake()->createWithContent('materi.pdf', "%PDF-1.4\nx"),
        ];

        match ($case) {
            'judul-kosong' => $payload['judul'] = '',
            'judul-256' => $payload['judul'] = str_repeat('A', 256),
            'tipe-kosong' => $payload['tipe'] = '',
            'tipe-salah' => $payload['tipe'] = 'video',
            'mime-salah' => $payload['file'] = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            'lebih-20mb' => $payload['file'] = UploadedFile::fake()->create('besar.pdf', 20481, 'application/pdf'),
        };
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['pic'])
            ->post(route('bimtek.materi.store', $scenario['bimtek']), $payload);

        $response->assertSessionHasErrors();
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function invalidStoreProvider(): array
    {
        return [
            'judul kosong' => ['judul-kosong'],
            'judul lebih 255' => ['judul-256'],
            'tipe kosong' => ['tipe-kosong'],
            'tipe salah' => ['tipe-salah'],
            'MIME salah' => ['mime-salah'],
            'lebih 20 MB' => ['lebih-20mb'],
        ];
    }

    #[Test]
    public function test_aturan_update_materi_menghapus_file_lama_dan_menyimpan_file_baru(): void
    {
        // BUG? Update file harus menghapus path lama dan mempertahankan file baru.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $material = Batch2TestFactory::material($scenario['bimtek'], "materi/bimtek-{$scenario['bimtek']->id}/lama.pdf");
        $oldPath = $material->file_path;

        $response = $this->actingAs($scenario['pic'])->put(
            route('bimtek.materi.update', [$scenario['bimtek'], $material]),
            [
                'judul' => 'Materi Revisi',
                'tipe' => 'panduan',
                'file' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nbaru"),
            ]
        );

        $response->assertRedirect();
        $material->refresh();
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($oldPath);
        Storage::disk(config('filesystems.upload_disk'))->assertExists($material->file_path);
        $this->assertSame('Materi Revisi', $material->judul);
        $this->assertSame('panduan', $material->tipe);
    }

    #[Test]
    public function test_aturan_destroy_materi_menghapus_record_dan_file(): void
    {
        // BUG? Destroy yang diizinkan harus menghapus record dan file.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $material = Batch2TestFactory::material($scenario['bimtek']);

        $this->actingAs($scenario['pic'])
            ->delete(route('bimtek.materi.destroy', [$scenario['bimtek'], $material]))
            ->assertRedirect();

        $this->assertDatabaseMissing('materis', ['id' => $material->id]);
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($material->file_path);
    }

    #[Test]
    #[DataProvider('disabledAllRouteProvider')]
    public function test_aturan_d6_semua_route_materi_ditolak_tanpa_mengubah_data(string $operation): void
    {
        // BUG? has_materi=false menolak seluruh route 403/404 dan mempertahankan record/file.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $scenario['bimtek']->update(['has_materi' => false]);
        $material = Batch2TestFactory::material($scenario['bimtek']);
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation($operation, $scenario['bimtek'], $material, $scenario['pic']);

        $this->assertContains($response->getStatusCode(), [403, 404]);
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function disabledAllRouteProvider(): array
    {
        return collect([
            'index',
            'create',
            'store',
            'edit',
            'update',
            'destroy',
            'preview',
            'download',
        ])->mapWithKeys(fn (string $operation) => [$operation => [$operation]])->all();
    }

    #[Test]
    #[DataProvider('crossBimtekProvider')]
    public function test_aturan_route_materi_menolak_record_lintas_bimtek(string $operation): void
    {
        // BUG? URL Bimtek A + Materi B harus ditolak tanpa perubahan DB/storage.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $material = Batch2TestFactory::material($scenario['otherBimtek']);
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation($operation, $scenario['bimtek'], $material, $scenario['pic']);

        $this->assertFalse($response->isSuccessful());
        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function crossBimtekProvider(): array
    {
        return [
            'edit' => ['edit'],
            'update' => ['update'],
            'destroy' => ['destroy'],
            'preview' => ['preview'],
            'download' => ['download'],
        ];
    }

    #[Test]
    #[DataProvider('guestGetProvider')]
    public function test_aturan_tamu_di_semua_route_get_materi_diarahkan_ke_login(string $operation): void
    {
        // BUG? Tamu pada seluruh route GET materi harus redirect login.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $material = Batch2TestFactory::material($scenario['bimtek']);

        $this->get($this->routeUrl($operation, $scenario['bimtek'], $material))
            ->assertRedirect(route('login'));
    }

    public static function guestGetProvider(): array
    {
        return collect(['index', 'create', 'edit', 'preview', 'download'])
            ->mapWithKeys(fn (string $operation) => [$operation => [$operation]])
            ->all();
    }

    private function routeUrl(string $operation, Bimtek $bimtek, Materi $material): string
    {
        return match ($operation) {
            'index' => route('bimtek.materi.index', $bimtek),
            'create' => route('bimtek.materi.create', $bimtek),
            'edit' => route('bimtek.materi.edit', [$bimtek, $material]),
            'preview' => route('bimtek.materi.preview', [$bimtek, $material]),
            'download' => route('bimtek.materi.download', [$bimtek, $material]),
        };
    }

    private function performOperation(
        string $operation,
        Bimtek $bimtek,
        Materi $material,
        ?User $actor
    ) {
        $client = $actor ? $this->actingAs($actor) : $this;

        return match ($operation) {
            'index', 'create', 'edit', 'preview', 'download' => $client->get(
                $this->routeUrl($operation, $bimtek, $material)
            ),
            'store' => $client->post(route('bimtek.materi.store', $bimtek), [
                'judul' => 'Materi Baru',
                'tipe' => 'materi',
                'file' => UploadedFile::fake()->createWithContent('materi.pdf', "%PDF-1.4\nx"),
            ]),
            'update' => $client->put(route('bimtek.materi.update', [$bimtek, $material]), [
                'judul' => $material->judul.' Revisi',
                'tipe' => $material->tipe,
                'file' => UploadedFile::fake()->createWithContent('materi-revisi.pdf', "%PDF-1.4\nrevisi"),
            ]),
            'destroy' => $client->delete(route('bimtek.materi.destroy', [$bimtek, $material])),
        };
    }
}
