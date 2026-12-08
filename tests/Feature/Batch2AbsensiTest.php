<?php

namespace Tests\Feature;

use App\Models\AbsensiPeserta;
use App\Models\Bimtek;
use App\Models\SesiAbsensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Batch2TestFactory;
use Tests\TestCase;

class Batch2AbsensiTest extends TestCase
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

    // TERBUKA: GET scan saat sesi tertutup; baca aktor berwenang pada tujuh status awal; qr_expires_at.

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
    public function test_aturan_akses_baca_absensi_per_aktor_dan_varian_verifikasi(
        string $actorKey,
        string $operation,
        bool $requiresVerification
    ): void {
        // BUG? Peserta lintas Bimtek, PIC/Panitia lintas, dan peserta non-verified ditolak.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $response = $actor
            ? $this->actingAs($actor)->get($this->readUrl($operation, $scenario['bimtek'], $session, $scenario['participant']))
            : $this->get($this->readUrl($operation, $scenario['bimtek'], $session, $scenario['participant']));

        if ($actor === null) {
            $response->assertRedirect(route('login'));

            return;
        }

        $allowed = $operation === 'scan-interface'
            ? $actorKey === 'peserta_verified'
            : in_array($actorKey, ['pic', 'panitia', 'peserta_verified'], true);

        if ($allowed) {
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
            foreach (['index', 'show', 'rekap', 'scan-interface'] as $operation) {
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
    public function test_karakterisasi_peserta_non_verified_boleh_baca_absensi_tanpa_syarat_verifikasi(
        string $actorKey,
        string $operation
    ): void {
        // PERLU KONFIRMASI: middleware bypass saat butuh_verifikasi_dokumen=false.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $response = $this->actingAs($actor)
            ->get($this->readUrl($operation, $scenario['bimtek'], $session, $scenario['participant']));

        $response->assertOk();
    }

    public static function nonVerifiedReadCharacterizationProvider(): array
    {
        $datasets = [];
        foreach (['peserta_invited', 'peserta_pending', 'peserta_rejected'] as $actor) {
            foreach (['index', 'show', 'rekap', 'scan-interface'] as $operation) {
                $datasets["{$actor}-{$operation}"] = [$actor, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('globalReadCharacterizationProvider')]
    public function test_karakterisasi_baca_absensi_aktor_global_dan_non_panitia(
        string $actorKey,
        string $operation
    ): void {
        // PERLU KONFIRMASI: perilaku saat ini untuk Admin IT, Kepala, PPK, dan pegawai tidak terkait.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $response = $this->actingAs($actor)
            ->get($this->readUrl($operation, $scenario['bimtek'], $session, $scenario['participant']));

        $response->assertForbidden();
    }

    public static function globalReadCharacterizationProvider(): array
    {
        $datasets = [];
        foreach (['pegawai_non_panitia', 'kepala', 'ppk', 'admin_it'] as $actor) {
            foreach (['index', 'show', 'rekap'] as $operation) {
                $datasets["{$actor}-{$operation}"] = [$actor, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('readStatusProvider')]
    public function test_aturan_matriks_status_baca_absensi(string $status, string $operation): void
    {
        // BUG? persiapan/registrasi/persiapan_selesai/berlangsung/selesai boleh; dibatalkan ditolak.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $session = Batch2TestFactory::session($scenario['bimtek']);

        $response = $this->actingAs($scenario['pic'])
            ->get($this->readUrl($operation, $scenario['bimtek'], $session, $scenario['participant']));

        if ($status === 'dibatalkan') {
            $this->assertFalse($response->isSuccessful());
        } else {
            $response->assertOk();
        }
    }

    public static function readStatusProvider(): array
    {
        $datasets = [];
        foreach (['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung', 'selesai', 'dibatalkan'] as $status) {
            foreach (['index', 'show', 'rekap'] as $operation) {
                $datasets["{$status}-{$operation}"] = [$status, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('manageActorProvider')]
    public function test_aturan_aktor_kelola_absensi(
        string $actorKey,
        string $operation,
        bool $requiresVerification
    ): void {
        // BUG? Hanya PIC/Panitia Bimtek terkait boleh kelola, tambah, dan hapus kehadiran.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup');
        Batch2TestFactory::attendance(
            $scenario['bimtek'],
            $session,
            $scenario['participant'],
            'absensi-bukti-online/proof.png'
        );
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform($operation, $scenario['bimtek'], $session, $actor, $scenario['otherParticipant']);

        if (in_array($actorKey, ['pic', 'panitia'], true)) {
            $this->assertLessThan(500, $response->getStatusCode());

            return;
        }

        if ($actor === null) {
            $response->assertRedirect(route('login'));
        } else {
            $this->assertRejected($response, "{$actorKey} tidak boleh {$operation}");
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
        $operations = ['create', 'store', 'edit', 'update', 'destroy', 'toggle-status', 'qr', 'tambah-kehadiran', 'hapus-kehadiran'];
        $datasets = [];
        foreach ([true, false] as $requiresVerification) {
            foreach ($operations as $operation) {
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
    public function test_aturan_matriks_status_mutasi_absensi(string $status, string $operation): void
    {
        // BUG? Tujuh status awal, selesai, dan dibatalkan menolak mutasi.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup');
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform(
            $operation,
            $scenario['bimtek'],
            $session,
            $scenario['pic'],
            $scenario['participant']
        );

        $allowedManage = in_array($status, ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung'], true);
        $allowedMutation = $operation === 'tambah-kehadiran' ? $status === 'berlangsung' : $allowedManage;

        if ($allowedMutation) {
            $this->assertLessThan(500, $response->getStatusCode());
        } else {
            $this->assertRejected($response, "{$operation} harus ditolak pada {$status}");
            $this->assertSame($before, Batch2TestFactory::snapshot());
        }
    }

    public static function manageStatusProvider(): array
    {
        $operations = ['create', 'store', 'edit', 'update', 'destroy', 'toggle-status', 'qr', 'tambah-kehadiran', 'hapus-kehadiran'];
        $datasets = [];
        foreach (self::STATUSES as $status) {
            foreach ($operations as $operation) {
                $datasets["{$status}-{$operation}"] = [$status, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('scanActorProvider')]
    public function test_aturan_aktor_post_scan_qr(
        string $actorKey,
        bool $requiresVerification
    ): void {
        // BUG? POST scan hanya peserta Bimtek terkait pada mode non-online.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka', 'QR-BENAR');
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform('scan-qr', $scenario['bimtek'], $session, $actor, $scenario['participant'], 'QR-BENAR');

        if ($actorKey === 'peserta_verified') {
            $response->assertRedirect();
            $this->assertDatabaseHas('absensi_pesertas', [
                'sesi_absensi_id' => $session->id,
                'user_id' => $actor->id,
            ]);

            return;
        }

        if ($actor === null) {
            $response->assertRedirect(route('login'));
        } else {
            $this->assertRejected($response, "{$actorKey} tidak boleh scan QR");
        }
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function scanActorProvider(): array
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
            foreach ($actors as $actor) {
                if (! $requiresVerification && in_array(
                    $actor,
                    ['peserta_invited', 'peserta_pending', 'peserta_rejected'],
                    true
                )) {
                    continue;
                }
                $datasets[($requiresVerification ? 'with-' : 'without-').'verification-'.$actor]
                    = [$actor, $requiresVerification];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('nonVerifiedScanCharacterizationProvider')]
    public function test_karakterisasi_peserta_non_verified_boleh_scan_tanpa_syarat_verifikasi(string $actorKey): void
    {
        // PERLU KONFIRMASI: status verifikasi tidak relevan saat butuh_verifikasi_dokumen=false.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka', 'QR-BENAR');
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $this->actingAs($actor)
            ->post(route('bimtek.absensi.scan-qr', [$scenario['bimtek'], $session]), ['qr_code' => 'QR-BENAR'])
            ->assertRedirect();

        $this->assertDatabaseHas('absensi_pesertas', [
            'sesi_absensi_id' => $session->id,
            'user_id' => $actor->id,
        ]);
    }

    public static function nonVerifiedScanCharacterizationProvider(): array
    {
        return [
            'invited' => ['peserta_invited'],
            'pending' => ['peserta_pending'],
            'rejected' => ['peserta_rejected'],
        ];
    }

    #[Test]
    #[DataProvider('scanFailureProvider')]
    public function test_aturan_post_scan_qr_menolak_kondisi_invalid(string $case): void
    {
        // BUG? QR salah, sesi tutup, Bimtek tidak berjalan, duplikat, atau nonpeserta tidak membuat kehadiran.
        $status = $case === 'bimtek-tidak-berlangsung' ? 'persiapan' : 'berlangsung';
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $sessionStatus = $case === 'sesi-tertutup' ? 'ditutup' : 'terbuka';
        $session = Batch2TestFactory::session($scenario['bimtek'], $sessionStatus, 'QR-BENAR');

        if ($case === 'duplikat') {
            Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant']);
        }
        $actor = $case === 'non-peserta' ? $scenario['employee'] : $scenario['participant'];
        $qr = $case === 'qr-salah' ? 'QR-SALAH' : 'QR-BENAR';
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform('scan-qr', $scenario['bimtek'], $session, $actor, $scenario['participant'], $qr);

        $this->assertRejected($response, "scan harus ditolak untuk {$case}");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function scanFailureProvider(): array
    {
        return [
            'QR salah' => ['qr-salah'],
            'sesi tertutup' => ['sesi-tertutup'],
            'Bimtek tidak berlangsung' => ['bimtek-tidak-berlangsung'],
            'duplikat' => ['duplikat'],
            'non-peserta' => ['non-peserta'],
        ];
    }

    #[Test]
    #[DataProvider('scanStatusProvider')]
    public function test_aturan_matriks_status_post_scan_qr(string $status): void
    {
        // BUG? POST scan hanya boleh saat Bimtek berlangsung.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka', 'QR-BENAR');
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.absensi.scan-qr', [$scenario['bimtek'], $session]),
            ['qr_code' => 'QR-BENAR']
        );

        if ($status === 'berlangsung') {
            $response->assertRedirect();
            $this->assertDatabaseHas('absensi_pesertas', [
                'sesi_absensi_id' => $session->id,
                'user_id' => $scenario['participant']->id,
            ]);

            return;
        }

        $this->assertRejected($response, "scan harus ditolak pada {$status}");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function scanStatusProvider(): array
    {
        return collect(self::STATUSES)
            ->mapWithKeys(fn (string $status) => [$status => [$status]])
            ->all();
    }

    #[Test]
    #[DataProvider('qrRotationProvider')]
    public function test_aturan_d8_rotasi_qr_saat_buka_ulang(string $operation): void
    {
        // BUG? toggle dan PUT membuka sesi harus membuat QR baru; qr lama tidak lagi valid.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup', 'QR-LAMA');
        $before = $session->qr_code;

        $response = $operation === 'toggle-status'
            ? $this->actingAs($scenario['pic'])->patch(
                route('bimtek.absensi.toggle-status', [$scenario['bimtek'], $session])
            )
            : $this->actingAs($scenario['pic'])->put(
                route('bimtek.absensi.update', [$scenario['bimtek'], $session]),
                ['nama_sesi' => $session->nama_sesi, 'status' => 'terbuka']
            );

        $response->assertRedirect();
        $session->refresh();
        $this->assertSame('terbuka', $session->status);
        $this->assertNotSame($before, $session->qr_code);

        $oldQr = $this->actingAs($scenario['participant'])->post(
            route('bimtek.absensi.scan-qr', [$scenario['bimtek'], $session]),
            ['qr_code' => $before]
        );
        $this->assertRejected($oldQr, 'QR lama harus ditolak setelah rotasi');
        $this->assertDatabaseMissing('absensi_pesertas', [
            'sesi_absensi_id' => $session->id,
            'user_id' => $scenario['participant']->id,
        ]);
        // TERBUKA: qr_expires_at tidak dipakai untuk masa berlaku QR.
    }

    public static function qrRotationProvider(): array
    {
        return ['toggle-status' => ['toggle-status'], 'update membuka sesi' => ['update']];
    }

    #[Test]
    public function test_karakterisasi_qr_dan_scan_qr_ditolak_pada_mode_online(): void
    {
        // PERLU KONFIRMASI: mode online saat ini menolak qr dan scan-qr.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $scenario['bimtek']->update(['mode_pelaksanaan' => 'online']);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka', 'QR-BENAR');

        $this->actingAs($scenario['pic'])
            ->get(route('bimtek.absensi.qr', [$scenario['bimtek'], $session]))
            ->assertNotFound();

        $before = Batch2TestFactory::snapshot();
        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.absensi.scan-qr', [$scenario['bimtek'], $session]),
            ['qr_code' => 'QR-BENAR']
        );
        $this->assertRejected($response, 'scan QR mode online harus ditolak');
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    #[Test]
    #[DataProvider('onlineProofValidationProvider')]
    public function test_aturan_hadir_online_validasi_file_dan_duplikat(string $case): void
    {
        // BUG? JPG/JPEG/PNG <=4MB valid; file invalid/lebih besar/duplikat ditolak.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $scenario['bimtek']->update(['mode_pelaksanaan' => 'online']);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka');
        if ($case === 'duplikat') {
            Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant']);
        }
        $file = match ($case) {
            'mime-salah' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            'lebih-4mb' => UploadedFile::fake()->image('bukti.png', 10, 10)->size(4097),
            default => UploadedFile::fake()->image('bukti.png'),
        };
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.absensi.hadir-online', [$scenario['bimtek'], $session]),
            ['bukti_hadir_online' => $file]
        );

        if ($case === 'valid') {
            $response->assertRedirect();
            $attendance = AbsensiPeserta::where('sesi_absensi_id', $session->id)
                ->where('user_id', $scenario['participant']->id)
                ->firstOrFail();
            Storage::disk(config('filesystems.upload_disk'))->assertExists($attendance->bukti_hadir_online_path);
        } elseif (in_array($case, ['mime-salah', 'lebih-4mb'], true)) {
            $response->assertSessionHasErrors('bukti_hadir_online');
            $this->assertSame($before, Batch2TestFactory::snapshot());
        } else {
            $this->assertRejected($response, "hadir-online harus ditolak pada {$case}");
            $this->assertSame($before, Batch2TestFactory::snapshot());
        }
    }

    public static function onlineProofValidationProvider(): array
    {
        return [
            'PNG valid' => ['valid'],
            'MIME salah' => ['mime-salah'],
            'lebih 4 MB' => ['lebih-4mb'],
            'duplikat' => ['duplikat'],
        ];
    }

    #[Test]
    #[DataProvider('onlineProofStatusProvider')]
    public function test_aturan_hadir_online_hanya_saat_berlangsung_dan_mode_sesuai(string $status, string $mode): void
    {
        // BUG? hadir-online hanya berlangsung, sesi terbuka, dan mode online/hybrid.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $scenario['bimtek']->update(['mode_pelaksanaan' => $mode]);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka');
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.absensi.hadir-online', [$scenario['bimtek'], $session]),
            ['bukti_hadir_online' => UploadedFile::fake()->image('bukti.png')]
        );

        if ($status === 'berlangsung' && in_array($mode, ['online', 'hybrid'], true)) {
            $response->assertRedirect();

            return;
        }

        $this->assertRejected($response, "hadir-online harus ditolak pada {$status}/{$mode}");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function onlineProofStatusProvider(): array
    {
        $datasets = [];
        foreach (self::STATUSES as $status) {
            $datasets["{$status}-online"] = [$status, 'online'];
        }
        $datasets['berlangsung-offline'] = ['berlangsung', 'offline'];
        $datasets['berlangsung-hybrid'] = ['berlangsung', 'hybrid'];

        return $datasets;
    }

    #[Test]
    #[DataProvider('onlineActorProvider')]
    public function test_aturan_aktor_hadir_online(
        string $actorKey,
        bool $requiresVerification
    ): void {
        // BUG? hadir-online hanya untuk peserta Bimtek terkait.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $scenario['bimtek']->update(['mode_pelaksanaan' => 'online']);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka');
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform(
            'hadir-online',
            $scenario['bimtek'],
            $session,
            $actor,
            $scenario['participant']
        );

        if ($actorKey === 'peserta_verified') {
            $response->assertRedirect();

            return;
        }

        if ($actor === null) {
            $response->assertRedirect(route('login'));
        } else {
            $this->assertRejected($response, "{$actorKey} tidak boleh hadir-online");
        }
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function onlineActorProvider(): array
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
            foreach ($actors as $actor) {
                if (! $requiresVerification && in_array(
                    $actor,
                    ['peserta_invited', 'peserta_pending', 'peserta_rejected'],
                    true
                )) {
                    continue;
                }
                $datasets[($requiresVerification ? 'with-' : 'without-').'verification-'.$actor]
                    = [$actor, $requiresVerification];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('nonVerifiedOnlineCharacterizationProvider')]
    public function test_karakterisasi_peserta_non_verified_boleh_hadir_online_tanpa_syarat_verifikasi(
        string $actorKey
    ): void {
        // PERLU KONFIRMASI: status verifikasi tidak relevan saat fitur verifikasi dimatikan.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $scenario['bimtek']->update(['mode_pelaksanaan' => 'online']);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'terbuka');
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $this->actingAs($actor)->post(
            route('bimtek.absensi.hadir-online', [$scenario['bimtek'], $session]),
            ['bukti_hadir_online' => UploadedFile::fake()->image('bukti.png')]
        )->assertRedirect();
    }

    public static function nonVerifiedOnlineCharacterizationProvider(): array
    {
        return [
            'invited' => ['peserta_invited'],
            'pending' => ['peserta_pending'],
            'rejected' => ['peserta_rejected'],
        ];
    }

    #[Test]
    public function test_aturan_d10_manual_hadir_boleh_saat_sesi_tertutup_dan_hanya_berlangsung(): void
    {
        // BUG? Manual attendance boleh saat sesi tertutup, hanya Bimtek berlangsung.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup');

        $this->actingAs($scenario['panitia'])->post(
            route('bimtek.absensi.tambah-kehadiran', [$scenario['bimtek'], $session]),
            ['user_id' => $scenario['participant']->id]
        )->assertRedirect();

        $this->assertDatabaseHas('absensi_pesertas', [
            'sesi_absensi_id' => $session->id,
            'user_id' => $scenario['participant']->id,
        ]);
    }

    #[Test]
    #[DataProvider('manualAttendanceFailureProvider')]
    public function test_aturan_manual_hadir_menolak_duplikat_nonpeserta_dan_nonberlangsung(string $case): void
    {
        // BUG? Manual attendance tidak boleh duplikat, lintas keanggotaan, atau nonberlangsung.
        $scenario = Batch2TestFactory::tugasScenario(
            $case === 'non-berlangsung' ? 'persiapan' : 'berlangsung',
            true
        );
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup');
        $target = $case === 'non-peserta' ? $scenario['employee'] : $scenario['participant'];
        if ($case === 'duplikat') {
            Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant']);
        }
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['pic'])->post(
            route('bimtek.absensi.tambah-kehadiran', [$scenario['bimtek'], $session]),
            ['user_id' => $target->id]
        );

        $this->assertRejected($response, "manual attendance harus ditolak untuk {$case}");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function manualAttendanceFailureProvider(): array
    {
        return [
            'duplikat' => ['duplikat'],
            'non-peserta' => ['non-peserta'],
            'non-berlangsung' => ['non-berlangsung'],
        ];
    }

    #[Test]
    public function test_aturan_d11_destroy_sesi_dengan_kehadiran_ditolak_tetapi_edit_boleh(): void
    {
        // BUG? Sesi dengan kehadiran tidak boleh dihapus, tetapi edit tetap boleh.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant']);
        $before = Batch2TestFactory::snapshot();

        $destroy = $this->actingAs($scenario['pic'])
            ->delete(route('bimtek.absensi.destroy', [$scenario['bimtek'], $session]));
        $this->assertRejected($destroy, 'destroy sesi dengan attendance harus ditolak');
        $this->assertSame($before, Batch2TestFactory::snapshot());

        $this->actingAs($scenario['pic'])
            ->put(route('bimtek.absensi.update', [$scenario['bimtek'], $session]), [
                'nama_sesi' => 'Sesi Direvisi',
                'status' => 'terbuka',
            ])
            ->assertRedirect();
        $this->assertSame('Sesi Direvisi', $session->fresh()->nama_sesi);
    }

    #[Test]
    public function test_aturan_d12_hapus_kehadiran_menghapus_file_bukti(): void
    {
        // BUG? Menghapus kehadiran harus menghapus record dan file bukti.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        $path = 'absensi-bukti-online/bukti-hapus.png';
        Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant'], $path);

        $this->actingAs($scenario['panitia'])->delete(
            route('bimtek.absensi.delete-record', [$scenario['bimtek'], $session, $scenario['participant']])
        )->assertRedirect();

        $this->assertDatabaseMissing('absensi_pesertas', [
            'sesi_absensi_id' => $session->id,
            'user_id' => $scenario['participant']->id,
        ]);
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($path);
    }

    #[Test]
    #[DataProvider('deleteMissingAttendanceProvider')]
    public function test_karakterisasi_hapus_kehadiran_tanpa_record_atau_bukan_peserta_tidak_500(
        string $case
    ): void {
        // PERLU KONFIRMASI: user tanpa record/bukan peserta tidak boleh menyebabkan 500 atau perubahan.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        $target = $case === 'bukan-peserta' ? $scenario['employee'] : $scenario['participant'];
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['pic'])->delete(
            route('bimtek.absensi.delete-record', [$scenario['bimtek'], $session, $target])
        );

        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function deleteMissingAttendanceProvider(): array
    {
        return ['tanpa record' => ['tanpa-record'], 'bukan peserta' => ['bukan-peserta']];
    }

    #[Test]
    #[DataProvider('proofAccessProvider')]
    public function test_aturan_d13_file_bukti_hanya_pemilik_pic_panitia(
        string $actorKey,
        bool $requiresVerification
    ): void
    {
        // BUG? File bukti harus tepat 403 untuk peserta lain, Kepala, PPK, dan Admin IT.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        Batch2TestFactory::attendance(
            $scenario['bimtek'],
            $session,
            $scenario['participant'],
            'absensi-bukti-online/proof-access.png'
        );
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $url = route('bimtek.absensi.view-proof', [$scenario['bimtek'], $session, $scenario['participant']]);
        if ($actor === null) {
            $this->get($url)->assertRedirect(route('login'));

            return;
        }

        $response = $this->actingAs($actor)->get($url);

        if (in_array($actorKey, ['pic', 'panitia', 'peserta_verified'], true)) {
            $response->assertOk();
        } elseif (in_array($actorKey, ['participant_other', 'kepala', 'ppk', 'admin_it'], true)) {
            $response->assertForbidden();
        } else {
            $this->assertRejected($response, "{$actorKey} tidak boleh membaca bukti");
        }
    }

    public static function proofAccessProvider(): array
    {
        $actors = [
            'peserta_verified',
            'pic',
            'panitia',
            'participant_other',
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
            foreach ($actors as $actor) {
                $datasets[($requiresVerification ? 'with-' : 'without-').'verification-'.$actor]
                    = [$actor, $requiresVerification];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('crossBimtekProvider')]
    public function test_aturan_route_absensi_lintas_bimtek_ditolak_tanpa_perubahan(string $operation): void
    {
        // BUG? URL Bimtek A dengan sesi/user B harus ditolak tanpa mutasi.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['otherBimtek']);
        Batch2TestFactory::attendance(
            $scenario['otherBimtek'],
            $session,
            $scenario['otherBimtekParticipant']
        );
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform(
            $operation,
            $scenario['bimtek'],
            $session,
            $operation === 'scan-qr' || $operation === 'hadir-online'
                ? $scenario['participant']
                : $scenario['pic'],
            $scenario['otherBimtekParticipant'],
            'QR-BENAR'
        );

        $this->assertRejected($response, "{$operation} lintas Bimtek harus ditolak");
        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function crossBimtekProvider(): array
    {
        return [
            'show' => ['show'],
            'edit' => ['edit'],
            'update' => ['update'],
            'destroy' => ['destroy'],
            'toggle' => ['toggle-status'],
            'qr' => ['qr'],
            'scan interface' => ['scan-interface'],
            'scan qr' => ['scan-qr'],
            'hadir online' => ['hadir-online'],
            'tambah' => ['tambah-kehadiran'],
            'hapus' => ['hapus-kehadiran'],
            'bukti' => ['lihat-bukti'],
        ];
    }

    #[Test]
    public function test_aturan_constraint_unik_absensi_di_database(): void
    {
        // BUG? Duplikat sesi_id + user_id harus gagal lewat constraint database.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek']);
        Batch2TestFactory::attendance($scenario['bimtek'], $session, $scenario['participant']);

        $this->expectException(QueryException::class);
        DB::table('absensi_pesertas')->insert([
            'sesi_absensi_id' => $session->id,
            'bimtek_id' => $scenario['bimtek']->id,
            'user_id' => $scenario['participant']->id,
            'status_kehadiran' => 'hadir',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    #[Test]
    public function test_aturan_rekap_lima_sesi_tiga_peserta_60_80_100(): void
    {
        // BUG? Rekap harus menghasilkan persentase 60, 80, dan 100 untuk lima sesi.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $participants = [
            $scenario['participant'],
            $scenario['otherParticipant'],
            $scenario['nonVerified']['pending'],
        ];
        $scenario['bimtek']->peserta()->updateExistingPivot(
            $participants[2]->id,
            ['status_verifikasi' => 'verified']
        );
        $sessions = collect(range(1, 5))->map(
            fn () => Batch2TestFactory::session($scenario['bimtek'], 'ditutup')
        );
        $attendanceCounts = [3, 4, 5];

        foreach ($participants as $index => $participant) {
            foreach ($sessions->take($attendanceCounts[$index]) as $session) {
                Batch2TestFactory::attendance($scenario['bimtek'], $session, $participant);
            }
        }

        $this->actingAs($scenario['pic'])
            ->get(route('bimtek.absensi.rekap', $scenario['bimtek']))
            ->assertOk()
            ->assertSee('60%')
            ->assertSee('80%')
            ->assertSee('100%');
    }

    #[Test]
    #[DataProvider('guestMutationProvider')]
    public function test_aturan_tamu_mutasi_absensi_redirect_login_tanpa_perubahan(string $operation): void
    {
        // BUG? Tamu mutasi absensi harus redirect login dan tidak mengubah data/storage.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $session = Batch2TestFactory::session($scenario['bimtek'], 'ditutup');
        $before = Batch2TestFactory::snapshot();

        $response = $this->perform($operation, $scenario['bimtek'], $session, null, $scenario['participant']);

        $response->assertRedirect(route('login'));
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function guestMutationProvider(): array
    {
        return collect([
            'store',
            'update',
            'destroy',
            'toggle-status',
            'scan-qr',
            'hadir-online',
            'tambah-kehadiran',
            'hapus-kehadiran',
        ])->mapWithKeys(fn (string $operation) => [$operation => [$operation]])->all();
    }

    private function readUrl(
        string $operation,
        Bimtek $bimtek,
        SesiAbsensi $session,
        User $participant
    ): string {
        return match ($operation) {
            'index' => route('bimtek.absensi.index', $bimtek),
            'show' => route('bimtek.absensi.show', [$bimtek, $session]),
            'rekap' => route('bimtek.absensi.rekap', $bimtek),
            'scan-interface' => route('bimtek.absensi.scan-interface', [$bimtek, $session]),
        };
    }

    private function perform(
        string $operation,
        Bimtek $bimtek,
        SesiAbsensi $session,
        ?User $actor,
        User $participant,
        string $qr = 'QR-BENAR'
    ) {
        $client = $actor ? $this->actingAs($actor) : $this;

        return match ($operation) {
            'index' => $client->get(route('bimtek.absensi.index', $bimtek)),
            'show' => $client->get(route('bimtek.absensi.show', [$bimtek, $session])),
            'rekap' => $client->get(route('bimtek.absensi.rekap', $bimtek)),
            'create' => $client->get(route('bimtek.absensi.create', $bimtek)),
            'store' => $client->post(route('bimtek.absensi.store', $bimtek), [
                'nama_sesi' => 'Sesi Baru',
                'status' => 'ditutup',
            ]),
            'edit' => $client->get(route('bimtek.absensi.edit', [$bimtek, $session])),
            'update' => $client->put(route('bimtek.absensi.update', [$bimtek, $session]), [
                'nama_sesi' => $session->nama_sesi.' Revisi',
                'status' => 'terbuka',
            ]),
            'destroy' => $client->delete(route('bimtek.absensi.destroy', [$bimtek, $session])),
            'toggle-status' => $client->patch(route('bimtek.absensi.toggle-status', [$bimtek, $session])),
            'qr' => $client->get(route('bimtek.absensi.qr', [$bimtek, $session])),
            'scan-interface' => $client->get(route('bimtek.absensi.scan-interface', [$bimtek, $session])),
            'scan-qr' => $client->post(route('bimtek.absensi.scan-qr', [$bimtek, $session]), [
                'qr_code' => $qr,
            ]),
            'hadir-online' => $client->post(route('bimtek.absensi.hadir-online', [$bimtek, $session]), [
                'bukti_hadir_online' => UploadedFile::fake()->image('bukti.png'),
            ]),
            'tambah-kehadiran' => $client->post(
                route('bimtek.absensi.tambah-kehadiran', [$bimtek, $session]),
                ['user_id' => $participant->id]
            ),
            'hapus-kehadiran' => $client->delete(
                route('bimtek.absensi.delete-record', [$bimtek, $session, $participant])
            ),
            'lihat-bukti' => $client->get(
                route('bimtek.absensi.view-proof', [$bimtek, $session, $participant])
            ),
        };
    }

    private function assertRejected(TestResponse $response, string $message): void
    {
        $this->assertLessThan(500, $response->getStatusCode(), $message);
        if ($response->getStatusCode() >= 400) {
            return;
        }

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
