<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Batch2TestFactory;
use Tests\TestCase;

class Batch2TugasTest extends TestCase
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
    // Hasilnya tidak di-assert agar keputusan bisnis tidak ditebak.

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
    public function test_aturan_akses_baca_tugas_per_aktor_dan_varian_verifikasi(
        string $actorKey,
        string $route,
        bool $requiresVerification
    ): void {
        // BUG? Actor tidak terkait dan peserta belum verified harus ditolak pada seluruh status.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $actors = Batch2TestFactory::actors($scenario);
        $instructionPath = in_array($route, ['preview-instruction', 'download-instruction'], true)
            ? "tugas/bimtek-{$scenario['bimtek']->id}/instruksi.pdf"
            : null;
        $task = $this->makeTask($scenario['bimtek'], $instructionPath);
        $actor = $actors[$actorKey];
        $url = $this->routeUrl($route, $scenario['bimtek'], $task, $scenario['participant']);

        $response = $actor ? $this->actingAs($actor)->get($url) : $this->get($url);

        if ($actor === null) {
            $response->assertRedirect(route('login'));

            return;
        }

        $allowed = in_array($actorKey, ['pic', 'panitia', 'peserta_verified'], true);

        if ($allowed && ! in_array(
            $actorKey,
            ['peserta_invited', 'peserta_pending', 'peserta_rejected'],
            true
        )) {
            $response->assertOk();

            return;
        }

        $this->assertFalse($response->isSuccessful(), "BUG? {$actorKey} tidak boleh membaca {$route}.");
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
        $routes = ['index', 'show', 'preview-instruction', 'download-instruction'];
        $datasets = [];

        foreach ([true, false] as $requiresVerification) {
            foreach ($routes as $route) {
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
                        $route,
                        $actor,
                    ])] = [$actor, $route, $requiresVerification];
                }
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('nonVerifiedReadCharacterizationProvider')]
    public function test_karakterisasi_peserta_non_verified_boleh_baca_tanpa_syarat_verifikasi(
        string $actorKey,
        string $route
    ): void {
        // PERLU KONFIRMASI: middleware bypass ketika butuh_verifikasi_dokumen=false.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $instructionPath = in_array($route, ['preview-instruction', 'download-instruction'], true)
            ? "tugas/bimtek-{$scenario['bimtek']->id}/instruksi.pdf"
            : null;
        $task = $this->makeTask($scenario['bimtek'], $instructionPath);

        $this->actingAs($actor)
            ->get($this->routeUrl($route, $scenario['bimtek'], $task, $scenario['participant']))
            ->assertOk();
    }

    public static function nonVerifiedReadCharacterizationProvider(): array
    {
        $datasets = [];
        foreach (['peserta_invited', 'peserta_pending', 'peserta_rejected'] as $actor) {
            foreach (['index', 'show', 'preview-instruction', 'download-instruction'] as $route) {
                $datasets["{$actor}-{$route}"] = [$actor, $route];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('characterizationReadActorProvider')]
    public function test_karakterisasi_akses_baca_tugas_aktor_tidak_terkait(
        string $actorKey,
        string $route,
        bool $requiresVerification
    ): void {
        // PERLU KONFIRMASI: perilaku saat ini menolak global role dan Pegawai Internal tidak terkait.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $instructionPath = in_array($route, ['preview-instruction', 'download-instruction'], true)
            ? "tugas/bimtek-{$scenario['bimtek']->id}/instruksi.pdf"
            : null;
        $task = $this->makeTask($scenario['bimtek'], $instructionPath);

        $this->actingAs($actor)
            ->get($this->routeUrl($route, $scenario['bimtek'], $task, $scenario['participant']))
            ->assertForbidden();
    }

    public static function characterizationReadActorProvider(): array
    {
        $datasets = [];
        foreach ([true, false] as $requiresVerification) {
            foreach (['pegawai_non_panitia', 'kepala', 'ppk', 'admin_it'] as $actor) {
                foreach (['index', 'show', 'preview-instruction', 'download-instruction'] as $route) {
                    $datasets[implode('-', [
                        $requiresVerification ? 'with-verification' : 'without-verification',
                        $route,
                        $actor,
                    ])] = [$actor, $route, $requiresVerification];
                }
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('actionableReadStatusProvider')]
    public function test_aturan_matriks_status_baca_tugas(string $status, string $route): void
    {
        // BUG? persiapan/registrasi/persiapan_selesai/berlangsung/selesai boleh dibaca; dibatalkan ditolak.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $instructionPath = in_array($route, ['preview-instruction', 'download-instruction'], true)
            ? "tugas/bimtek-{$scenario['bimtek']->id}/instruksi.pdf"
            : null;
        $task = $this->makeTask($scenario['bimtek'], $instructionPath);
        $response = $this->actingAs($scenario['pic'])
            ->get($this->routeUrl($route, $scenario['bimtek'], $task, $scenario['participant']));

        if ($status === 'dibatalkan') {
            $response->assertForbidden();

            return;
        }

        $response->assertOk();
    }

    public static function actionableReadStatusProvider(): array
    {
        $statuses = ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung', 'selesai', 'dibatalkan'];
        $routes = ['index', 'show', 'preview-instruction', 'download-instruction'];
        $datasets = [];

        foreach ($statuses as $status) {
            foreach ($routes as $route) {
                $datasets["{$status}-{$route}"] = [$status, $route];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('manageActorProvider')]
    public function test_aturan_akses_kelola_dan_grade_tugas_per_aktor(
        string $actorKey,
        string $operation,
        bool $requiresVerification
    ): void {
        // BUG? Hanya PIC atau Panitia Bimtek terkait yang boleh mengelola/menilai.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $instructionPath = in_array($operation, ['preview-instruction', 'download-instruction'], true)
            ? "tugas/bimtek-{$scenario['bimtek']->id}/instruksi.pdf"
            : null;
        $task = $this->makeTask($scenario['bimtek'], $instructionPath);
        if ($operation === 'grade' || $operation === 'preview-answer' || $operation === 'download-answer') {
            Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        }
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation($operation, $scenario['bimtek'], $task, $actor, $scenario['participant']);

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
        $operations = ['create', 'store', 'edit', 'update', 'destroy', 'grade'];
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
    public function test_aturan_matriks_status_kelola_dan_grade_tugas(string $status, string $operation): void
    {
        // BUG? Tujuh status awal, selesai, dan dibatalkan menolak seluruh kelola/grade.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $task = $this->makeTask($scenario['bimtek']);
        if ($operation === 'grade') {
            Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        }
        $before = Batch2TestFactory::snapshot();
        $response = $this->performOperation(
            $operation,
            $scenario['bimtek'],
            $task,
            $scenario['pic'],
            $scenario['participant']
        );

        $allowed = in_array($status, ['persiapan', 'registrasi', 'persiapan_selesai', 'berlangsung'], true);
        if ($allowed) {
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
            foreach (['create', 'store', 'edit', 'update', 'destroy', 'grade'] as $operation) {
                $datasets["{$status}-{$operation}"] = [$status, $operation];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('submitActorProvider')]
    public function test_aturan_submit_tugas_per_aktor_dan_varian_verifikasi(
        string $actorKey,
        bool $requiresVerification
    ): void {
        // BUG? Submit hanya peserta Bimtek ini dan hanya saat berlangsung.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', $requiresVerification);
        $task = $this->makeTask($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $before = Batch2TestFactory::snapshot();
        $response = $this->performOperation(
            'submit',
            $scenario['bimtek'],
            $task,
            $actor,
            $scenario['participant']
        );

        $allowed = $actorKey === 'peserta_verified';

        if ($allowed) {
            $response->assertRedirect();
            $this->assertDatabaseHas('pengumpulan_tugas', [
                'tugas_id' => $task->id,
                'user_id' => $actor->id,
            ]);

            return;
        }

        if ($actor === null) {
            $response->assertRedirect(route('login'));
        } else {
            $this->assertFalse($response->isSuccessful(), "BUG? {$actorKey} tidak boleh submit tugas.");
        }
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function submitActorProvider(): array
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
    #[DataProvider('nonVerifiedSubmitCharacterizationProvider')]
    public function test_karakterisasi_peserta_non_verified_boleh_submit_tanpa_syarat_verifikasi(
        string $actorKey
    ): void {
        // PERLU KONFIRMASI: status invited/pending/rejected tidak relevan saat verifikasi dinonaktifkan.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', false);
        $task = $this->makeTask($scenario['bimtek']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];

        $this->actingAs($actor)->post(
            route('bimtek.tugas.submit', [$scenario['bimtek'], $task]),
            ['file_jawaban' => UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\nx")]
        )->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $task->id,
            'user_id' => $actor->id,
        ]);
    }

    public static function nonVerifiedSubmitCharacterizationProvider(): array
    {
        return [
            'invited' => ['peserta_invited'],
            'pending' => ['peserta_pending'],
            'rejected' => ['peserta_rejected'],
        ];
    }

    #[Test]
    #[DataProvider('statusProvider')]
    public function test_aturan_submit_tugas_hanya_saat_berlangsung(string $status): void
    {
        // BUG? Submit ditolak pada seluruh status selain berlangsung.
        $scenario = Batch2TestFactory::tugasScenario($status, true);
        $task = $this->makeTask($scenario['bimtek']);
        $before = Batch2TestFactory::snapshot();
        $response = $this->performOperation(
            'submit',
            $scenario['bimtek'],
            $task,
            $scenario['participant'],
            $scenario['participant']
        );

        if ($status === 'berlangsung') {
            $response->assertRedirect();
            $this->assertDatabaseHas('pengumpulan_tugas', [
                'tugas_id' => $task->id,
                'user_id' => $scenario['participant']->id,
            ]);

            return;
        }

        $this->assertFalse($response->isSuccessful(), "BUG? Submit harus ditolak pada {$status}.");
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function statusProvider(): array
    {
        return collect(self::STATUSES)->mapWithKeys(fn (string $status) => [$status => [$status]])->all();
    }

    #[Test]
    #[DataProvider('mutationValidationProvider')]
    public function test_aturan_validasi_store_tugas(string $case): void
    {
        // BUG? Judul, deadline, MIME, dan ukuran maksimum 20 MB harus divalidasi.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $payload = [
            'judul' => 'Tugas Valid',
            'deskripsi' => 'Deskripsi',
            'deadline' => now()->addHour()->format('Y-m-d\TH:i'),
            'file_instruksi' => UploadedFile::fake()->createWithContent('instruksi.pdf', "%PDF-1.4\nx"),
        ];

        match ($case) {
            'judul-kosong' => $payload['judul'] = '',
            'judul-256' => $payload['judul'] = str_repeat('A', 256),
            'deadline-kosong' => $payload['deadline'] = '',
            'deadline-lampau' => $payload['deadline'] = now()->subMinute()->format('Y-m-d\TH:i'),
            'mime-salah' => $payload['file_instruksi'] = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            'lebih-20mb' => $payload['file_instruksi'] = UploadedFile::fake()->create('besar.pdf', 20481, 'application/pdf'),
        };

        $before = Batch2TestFactory::snapshot();
        $response = $this->actingAs($scenario['pic'])
            ->post(route('bimtek.tugas.store', $scenario['bimtek']), $payload);

        $response->assertSessionHasErrors();
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function mutationValidationProvider(): array
    {
        return [
            'judul kosong' => ['judul-kosong'],
            'judul lebih 255' => ['judul-256'],
            'deadline kosong' => ['deadline-kosong'],
            'deadline lampau' => ['deadline-lampau'],
            'MIME salah' => ['mime-salah'],
            'lebih 20 MB' => ['lebih-20mb'],
        ];
    }

    #[Test]
    public function test_karakterisasi_batas_tepat_deadline_saat_store_tugas(): void
    {
        // PERLU KONFIRMASI: implementasi saat ini memakai after:now sehingga deadline sama dengan sekarang ditolak.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $before = Batch2TestFactory::snapshot();
        $response = $this->actingAs($scenario['pic'])->post(
            route('bimtek.tugas.store', $scenario['bimtek']),
            [
                'judul' => 'Tepat Sekarang',
                'deadline' => now()->format('Y-m-d\TH:i'),
            ]
        );

        $response->assertSessionHasErrors('deadline');
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    #[Test]
    public function test_karakterisasi_batas_tepat_deadline_saat_submit_tugas(): void
    {
        // PERLU KONFIRMASI: deadline tepat sekarang saat ini belum dianggap lewat oleh Carbon::isPast().
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek'], deadline: now());
        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.tugas.submit', [$scenario['bimtek'], $task]),
            ['file_jawaban' => UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\nx")]
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $task->id,
            'user_id' => $scenario['participant']->id,
        ]);
    }

    #[Test]
    public function test_aturan_submit_tugas_menolak_duplikat_dan_tidak_mengganti_file(): void
    {
        // BUG? Jawaban tidak boleh dikirim ulang dan file lama harus tetap ada.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek']);
        $submission = Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        $beforeContent = Storage::disk(config('filesystems.upload_disk'))->get($submission->file_jawaban_path);
        $filesBefore = Storage::disk(config('filesystems.upload_disk'))->allFiles();

        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.tugas.submit', [$scenario['bimtek'], $task]),
            ['file_jawaban' => UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nbaru")]
        );

        $this->assertFalse($response->isSuccessful());
        $this->assertDatabaseCount('pengumpulan_tugas', 1);
        $this->assertSame($beforeContent, Storage::disk(config('filesystems.upload_disk'))->get($submission->file_jawaban_path));
        $this->assertSame($filesBefore, Storage::disk(config('filesystems.upload_disk'))->allFiles());
    }

    #[Test]
    #[DataProvider('invalidSubmissionProvider')]
    public function test_aturan_submit_tugas_menolak_deadline_dan_file_invalid(string $case): void
    {
        // BUG? Deadline lewat dan file invalid tidak boleh membuat submission/file.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask(
            $scenario['bimtek'],
            deadline: $case === 'deadline-lewat' ? now()->subSecond() : now()->addHour()
        );
        $file = match ($case) {
            'mime-salah' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            'lebih-20mb' => UploadedFile::fake()->create('besar.pdf', 20481, 'application/pdf'),
            default => UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\nx"),
        };
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['participant'])->post(
            route('bimtek.tugas.submit', [$scenario['bimtek'], $task]),
            ['file_jawaban' => $file]
        );

        $this->assertFalse($response->isSuccessful());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function invalidSubmissionProvider(): array
    {
        return [
            'deadline lewat' => ['deadline-lewat'],
            'MIME salah' => ['mime-salah'],
            'lebih 20 MB' => ['lebih-20mb'],
        ];
    }

    #[Test]
    public function test_aturan_d5_update_deadline_lampau_yang_tidak_berubah_dan_judul_boleh(): void
    {
        // BUG? Jika deadline form sama (tanpa detik), update judul harus diterima walau deadline sudah lewat.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $oldDeadline = now()->subDay()->startOfMinute();
        $task = $this->makeTask($scenario['bimtek'], deadline: $oldDeadline);

        $response = $this->actingAs($scenario['pic'])->put(
            route('bimtek.tugas.update', [$scenario['bimtek'], $task]),
            [
                'judul' => 'Judul Diperbarui',
                'deskripsi' => 'Tetap',
                'deadline' => $oldDeadline->format('Y-m-d\TH:i'),
            ]
        );

        $response->assertRedirect();
        $task->refresh();
        $this->assertSame('Judul Diperbarui', $task->judul);
        $this->assertTrue($task->deadline->equalTo($oldDeadline));
    }

    #[Test]
    public function test_aturan_d5_update_deadline_ke_masa_lalu_ditolak(): void
    {
        // BUG? Deadline yang benar-benar diubah ke masa lalu harus ditolak.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek'], deadline: now()->addDay());
        $before = $task->getAttributes();

        $response = $this->actingAs($scenario['pic'])->put(
            route('bimtek.tugas.update', [$scenario['bimtek'], $task]),
            [
                'judul' => $task->judul,
                'deadline' => now()->subMinute()->format('Y-m-d\TH:i'),
            ]
        );

        $response->assertSessionHasErrors('deadline');
        $fresh = $task->fresh();
        $this->assertSame($before['judul'], $fresh->judul);
        $this->assertSame($before['deadline'], $fresh->deadline->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function test_aturan_d5_update_deadline_ke_masa_depan_diterima(): void
    {
        // BUG? Deadline yang diubah ke masa depan harus diterima.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek'], deadline: now()->addDay());
        $newDeadline = now()->addDays(2)->startOfMinute();

        $response = $this->actingAs($scenario['pic'])->put(
            route('bimtek.tugas.update', [$scenario['bimtek'], $task]),
            [
                'judul' => $task->judul,
                'deadline' => $newDeadline->format('Y-m-d\TH:i'),
            ]
        );

        $response->assertRedirect();
        $this->assertTrue($task->fresh()->deadline->equalTo($newDeadline));
    }

    #[Test]
    public function test_aturan_update_instruksi_menghapus_file_lama(): void
    {
        // BUG? File instruksi lama harus hilang setelah diganti.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $oldPath = 'tugas/bimtek/old.pdf';
        Storage::disk(config('filesystems.upload_disk'))->put($oldPath, 'old');
        $task = $this->makeTask($scenario['bimtek'], $oldPath);

        $response = $this->actingAs($scenario['pic'])->put(
            route('bimtek.tugas.update', [$scenario['bimtek'], $task]),
            [
                'judul' => $task->judul,
                'deadline' => now()->addDay(),
                'file_instruksi' => UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\nnew"),
            ]
        );

        $response->assertRedirect();
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($oldPath);
        Storage::disk(config('filesystems.upload_disk'))->assertExists($task->fresh()->file_instruksi_path);
    }

    #[Test]
    public function test_aturan_d4_destroy_tugas_ditolak_bila_ada_pengumpulan(): void
    {
        // BUG? Tugas dengan jawaban tidak boleh dihapus.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek'], 'tugas/bimtek/instruksi.pdf');
        Storage::disk(config('filesystems.upload_disk'))->put($task->file_instruksi_path, 'instruction');
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        $before = Batch2TestFactory::snapshot();

        $response = $this->actingAs($scenario['pic'])
            ->delete(route('bimtek.tugas.destroy', [$scenario['bimtek'], $task]));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    #[Test]
    public function test_aturan_destroy_tanpa_pengumpulan_menghapus_semua_file_terkait(): void
    {
        // BUG? Tugas tanpa jawaban boleh dihapus dan file instruksi ikut hilang.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek'], 'tugas/bimtek/instruksi.pdf');
        Storage::disk(config('filesystems.upload_disk'))->put($task->file_instruksi_path, 'instruction');

        $response = $this->actingAs($scenario['pic'])
            ->delete(route('bimtek.tugas.destroy', [$scenario['bimtek'], $task]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('tugas', ['id' => $task->id]);
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($task->file_instruksi_path);
    }

    #[Test]
    public function test_aturan_peserta_tidak_melihat_nama_atau_nilai_peserta_lain(): void
    {
        // BUG? Respons peserta tidak boleh membocorkan nama atau nilai peserta lain.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $task = $this->makeTask($scenario['bimtek']);
        $submission = Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['otherParticipant']);
        DB::table('pengumpulan_tugas')
            ->where('tugas_id', $task->id)
            ->where('user_id', $scenario['otherParticipant']->id)
            ->update(['nilai' => 97, 'feedback' => 'Feedback sangat rahasia 97']);

        $this->actingAs($scenario['participant'])
            ->get(route('bimtek.tugas.index', $scenario['bimtek']))
            ->assertOk()
            ->assertDontSee($scenario['otherParticipant']->name)
            ->assertDontSee('97 / 100');

        $this->actingAs($scenario['participant'])
            ->get(route('bimtek.tugas.show', [$scenario['bimtek'], $task]))
            ->assertOk()
            ->assertDontSee($scenario['otherParticipant']->name)
            ->assertDontSee('Feedback sangat rahasia 97')
            ->assertDontSee('97 / 100');
    }

    #[Test]
    #[DataProvider('answerFileActorProvider')]
    public function test_aturan_akses_file_jawaban_tepat_403_untuk_aktor_terlarang(
        string $actorKey,
        string $route
    ): void {
        // BUG? Selain pemilik, PIC, dan Panitia, file jawaban harus tepat 403.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung', true);
        $task = $this->makeTask($scenario['bimtek']);
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        $actor = Batch2TestFactory::actors($scenario)[$actorKey];
        $url = $this->routeUrl($route, $scenario['bimtek'], $task, $scenario['participant']);
        $response = $this->actingAs($actor)->get($url);

        if (in_array($actorKey, ['pic', 'panitia', 'peserta_verified'], true)) {
            $response->assertOk();

            return;
        }

        $response->assertForbidden();
    }

    public static function answerFileActorProvider(): array
    {
        $actors = ['pic', 'panitia', 'peserta_verified', 'participant_other', 'kepala', 'ppk', 'admin_it'];
        $datasets = [];
        foreach ($actors as $actor) {
            foreach (['preview-answer', 'download-answer'] as $route) {
                $datasets["{$actor}-{$route}"] = [$actor, $route];
            }
        }

        return $datasets;
    }

    #[Test]
    #[DataProvider('crossBimtekRouteProvider')]
    public function test_aturan_route_tugas_menolak_record_lintas_bimtek(string $operation): void
    {
        // BUG? URL Bimtek A + record Bimtek B harus ditolak dan tidak mengubah DB/storage.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['otherBimtek']);
        Batch2TestFactory::putSubmission($scenario['otherBimtek'], $task, $scenario['otherBimtekParticipant']);
        $before = Batch2TestFactory::snapshot();

        $response = $this->performOperation(
            $operation,
            $scenario['bimtek'],
            $task,
            $operation === 'submit' ? $scenario['participant'] : $scenario['pic'],
            $scenario['otherBimtekParticipant']
        );

        $this->assertFalse($response->isSuccessful());
        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function crossBimtekRouteProvider(): array
    {
        return [
            'show' => ['show'],
            'edit' => ['edit'],
            'update' => ['update'],
            'destroy' => ['destroy'],
            'preview instruksi' => ['preview-instruction'],
            'download instruksi' => ['download-instruction'],
            'submit' => ['submit'],
            'preview jawaban' => ['preview-answer'],
            'download jawaban' => ['download-answer'],
            'grade' => ['grade'],
        ];
    }

    #[Test]
    #[DataProvider('allRouteProvider')]
    public function test_karakterisasi_toggle_tugas_false_menolak_semua_route_dan_tidak_berubah(
        string $operation
    ): void {
        // PERLU KONFIRMASI: seluruh route tugas saat has_tugas=false saat ini ditolak oleh gate.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $scenario['bimtek']->update(['has_tugas' => false]);
        $task = $this->makeTask($scenario['bimtek']);
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);
        $before = Batch2TestFactory::snapshot();
        $actor = $operation === 'submit' ? $scenario['participant'] : $scenario['pic'];

        $response = $this->performOperation(
            $operation,
            $scenario['bimtek'],
            $task,
            $actor,
            $scenario['participant']
        );

        $this->assertFalse($response->isSuccessful());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    public static function allRouteProvider(): array
    {
        return collect([
            'index',
            'show',
            'create',
            'store',
            'edit',
            'update',
            'destroy',
            'preview-instruction',
            'download-instruction',
            'submit',
            'preview-answer',
            'download-answer',
            'grade',
        ])->mapWithKeys(fn (string $operation) => [$operation => [$operation]])->all();
    }

    #[Test]
    #[DataProvider('allGetRouteProvider')]
    public function test_aturan_tamu_di_semua_route_get_tugas_diarahkan_ke_login(string $operation): void
    {
        // BUG? Semua route GET tugas tanpa login harus redirect ke login.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek']);
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);

        $response = $this->get($this->routeUrl($operation, $scenario['bimtek'], $task, $scenario['participant']));

        $response->assertRedirect(route('login'));
    }

    public static function allGetRouteProvider(): array
    {
        return collect([
            'index',
            'show',
            'create',
            'edit',
            'preview-instruction',
            'download-instruction',
            'preview-answer',
            'download-answer',
        ])->mapWithKeys(fn (string $operation) => [$operation => [$operation]])->all();
    }

    #[Test]
    public function test_aturan_grade_validasi_penilai_dan_submission_tidak_ada(): void
    {
        // BUG? Nilai 0-100, feedback <=1000, penilai tersimpan; submission absent tidak boleh membuat baris.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek']);
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);

        $this->actingAs($scenario['panitia'])->post(
            route('bimtek.tugas.grade', [$scenario['bimtek'], $task, $scenario['participant']]),
            ['nilai' => 0, 'feedback' => str_repeat('F', 1000)]
        )->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $task->id,
            'user_id' => $scenario['participant']->id,
            'nilai' => 0,
            'user_id_penilai' => $scenario['panitia']->id,
        ]);

        $before = Batch2TestFactory::snapshot();
        $response = $this->actingAs($scenario['pic'])->post(
            route('bimtek.tugas.grade', [$scenario['bimtek'], $task, $scenario['participant']]),
            ['nilai' => 101, 'feedback' => str_repeat('X', 1001)]
        );
        $response->assertSessionHasErrors(['nilai', 'feedback']);
        $this->assertSame($before, Batch2TestFactory::snapshot());

        $missing = User::factory()->create(['role_id' => $scenario['participant']->role_id]);
        $response = $this->actingAs($scenario['pic'])->post(
            route('bimtek.tugas.grade', [$scenario['bimtek'], $task, $missing]),
            ['nilai' => 80, 'feedback' => 'Tidak boleh dibuat']
        );
        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertFalse($response->isSuccessful());
        $this->assertSame($before, Batch2TestFactory::snapshot());
    }

    #[Test]
    public function test_aturan_constraint_unik_pengumpulan_tugas_di_database(): void
    {
        // BUG? Jika insert duplikat gagal bukan karena constraint, migration/index unique perlu diperbaiki.
        $scenario = Batch2TestFactory::tugasScenario('berlangsung');
        $task = $this->makeTask($scenario['bimtek']);
        Batch2TestFactory::putSubmission($scenario['bimtek'], $task, $scenario['participant']);

        $this->expectException(QueryException::class);
        DB::table('pengumpulan_tugas')->insert([
            'tugas_id' => $task->id,
            'bimtek_id' => $scenario['bimtek']->id,
            'user_id' => $scenario['participant']->id,
            'file_jawaban_path' => 'duplicate.pdf',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeTask(Bimtek $bimtek, ?string $instructionPath = null, ?Carbon $deadline = null): Tugas
    {
        if ($instructionPath) {
            Storage::disk(config('filesystems.upload_disk'))->put($instructionPath, "%PDF-1.4\ninstruksi");
        }

        return Batch2TestFactory::task($bimtek, $instructionPath, $deadline);
    }

    private function routeUrl(string $operation, Bimtek $bimtek, Tugas $task, User $participant): string
    {
        return match ($operation) {
            'index' => route('bimtek.tugas.index', $bimtek),
            'show' => route('bimtek.tugas.show', [$bimtek, $task]),
            'create' => route('bimtek.tugas.create', $bimtek),
            'edit' => route('bimtek.tugas.edit', [$bimtek, $task]),
            'preview-instruction' => route('bimtek.tugas.preview-instruksi', [$bimtek, $task]),
            'download-instruction' => route('bimtek.tugas.download-instruksi', [$bimtek, $task]),
            'preview-answer' => route('bimtek.tugas.preview-jawaban', [$bimtek, $task, $participant]),
            'download-answer' => route('bimtek.tugas.download-jawaban', [$bimtek, $task, $participant]),
        };
    }

    private function performOperation(
        string $operation,
        Bimtek $bimtek,
        Tugas $task,
        ?User $actor,
        User $participant
    ) {
        $client = $actor ? $this->actingAs($actor) : $this;
        $futureDeadline = now()->addHour()->format('Y-m-d\TH:i');

        return match ($operation) {
            'index', 'show', 'create', 'edit', 'preview-instruction', 'download-instruction',
            'preview-answer', 'download-answer' => $client->get(
                $this->routeUrl($operation, $bimtek, $task, $participant)
            ),
            'store' => $client->post(route('bimtek.tugas.store', $bimtek), [
                'judul' => 'Tugas Baru',
                'deskripsi' => 'Deskripsi tugas',
                'deadline' => $futureDeadline,
                'file_instruksi' => UploadedFile::fake()->createWithContent('instruksi.pdf', "%PDF-1.4\nx"),
            ]),
            'update' => $client->put(route('bimtek.tugas.update', [$bimtek, $task]), [
                'judul' => $task->judul.' Diubah',
                'deskripsi' => $task->deskripsi,
                'deadline' => $futureDeadline,
                'file_instruksi' => UploadedFile::fake()->createWithContent('instruksi-baru.pdf', "%PDF-1.4\nbaru"),
            ]),
            'destroy' => $client->delete(route('bimtek.tugas.destroy', [$bimtek, $task])),
            'submit' => $client->post(route('bimtek.tugas.submit', [$bimtek, $task]), [
                'file_jawaban' => UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\nx"),
            ]),
            'grade' => $client->post(route('bimtek.tugas.grade', [$bimtek, $task, $participant]), [
                'nilai' => 88,
                'feedback' => 'Baik',
            ]),
        };
    }
}
