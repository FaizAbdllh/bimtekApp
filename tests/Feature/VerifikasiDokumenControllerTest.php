<?php

namespace Tests\Feature;

use App\Mail\DokumenVerifiedRejectedMail;
use App\Models\Bimtek;
use App\Models\DokumenPersyaratanPeserta;
use App\Models\Role;
use App\Models\SyaratDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VerifikasiDokumenControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $pic;

    protected User $panitia;

    protected User $peserta;

    protected Bimtek $bimtek;

    protected SyaratDokumen $suratTugas;

    protected SyaratDokumen $sppd;

    protected Role $roleAdmin;

    protected Role $rolePeserta;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $this->roleAdmin = Role::create(['nama_peran' => 'Admin IT']);
        $this->rolePeserta = Role::create(['nama_peran' => 'Peserta Eksternal']);

        // Create users
        $this->pic = User::factory()->create(['role_id' => $this->roleAdmin->id]);
        $this->panitia = User::factory()->create(['role_id' => $this->roleAdmin->id]);
        $this->peserta = User::factory()->create(['role_id' => $this->rolePeserta->id]);

        // Create bimtek with verification enabled
        $this->bimtek = Bimtek::factory()->create([
            'pic_user_id' => $this->pic->id,
            'butuh_verifikasi_dokumen' => true,
        ]);

        $this->suratTugas = SyaratDokumen::create([
            'bimtek_id' => $this->bimtek->id,
            'nama_dokumen' => 'Surat Tugas',
        ]);
        $this->sppd = SyaratDokumen::create([
            'bimtek_id' => $this->bimtek->id,
            'nama_dokumen' => 'SPPD',
        ]);

        // Assign panitia and peserta
        $this->bimtek->panitia()->attach($this->panitia->id, [
            'fungsi_panitia' => 'Koordinator',
        ]);
        $this->bimtek->peserta()->attach($this->peserta->id, [
            'status_verifikasi' => 'invited',
            'notified_at' => now(),
        ]);

        Storage::fake(config('filesystems.upload_disk'));
    }

    #[Test]
    public function peserta_can_access_upload_form()
    {
        $response = $this->actingAs($this->peserta)
            ->get(route('bimtek.verifikasi-dokumen.upload-form', $this->bimtek));

        $response->assertOk();
        $response->assertViewIs('verifikasi-dokumen.upload');
        $response->assertSee('Upload Dokumen Persyaratan');
    }

    #[Test]
    public function non_peserta_gets_403_on_upload_form()
    {
        /** @var \App\Models\User $otherUser */
        $otherUser = User::factory()->create(['role_id' => $this->rolePeserta->id]);

        $response = $this->actingAs($otherUser)
            ->get(route('bimtek.verifikasi-dokumen.upload-form', $this->bimtek));

        $response->assertForbidden();
    }

    #[Test]
    public function peserta_can_upload_valid_document()
    {
        $file = UploadedFile::fake()->create('surat_tugas.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'syarat_dokumen_id' => $this->suratTugas->id,
                'file' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check database
        $this->assertDatabaseHas('dokumen_persyaratan_peserta', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'status' => 'pending',
        ]);

        // Check file exists
        $dokumen = DokumenPersyaratanPeserta::first();
        Storage::disk(config('filesystems.upload_disk'))->assertExists($dokumen->file_path);

        // Check peserta status updated
        $this->assertDatabaseHas('bimtek_pesertas', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'status_verifikasi' => 'pending',
        ]);
    }

    #[Test]
    public function peserta_can_upload_multiple_documents_together_without_file_collisions()
    {
        $response = $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'dokumen' => [
                    $this->suratTugas->id => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\nsurat"),
                    $this->sppd->id => UploadedFile::fake()->createWithContent('sppd.pdf', "%PDF-1.4\nsppd"),
                ],
            ]);

        $response->assertRedirect(route('bimtek.verifikasi-dokumen.upload-form', $this->bimtek))
            ->assertSessionHasNoErrors();

        $documents = DokumenPersyaratanPeserta::where('bimtek_id', $this->bimtek->id)
            ->where('user_id', $this->peserta->id)
            ->get()->keyBy('syarat_dokumen_id');

        $this->assertCount(2, $documents);
        $this->assertNotSame($documents[$this->suratTugas->id]->file_path, $documents[$this->sppd->id]->file_path);
        $this->assertSame("%PDF-1.4\nsurat", Storage::disk(config('filesystems.upload_disk'))->get($documents[$this->suratTugas->id]->file_path));
        $this->assertSame("%PDF-1.4\nsppd", Storage::disk(config('filesystems.upload_disk'))->get($documents[$this->sppd->id]->file_path));
    }

    #[Test]
    public function upload_form_groups_document_inputs_in_one_form()
    {
        $response = $this->actingAs($this->peserta)
            ->get(route('bimtek.verifikasi-dokumen.upload-form', $this->bimtek));

        $response->assertOk()
            ->assertSee('name="dokumen['.$this->suratTugas->id.']"', false)
            ->assertSee('name="dokumen['.$this->sppd->id.']"', false)
            ->assertSee('Unggah Berkas Terpilih');
        $this->assertSame(1, substr_count($response->getContent(), 'action="'.route('bimtek.verifikasi-dokumen.upload', $this->bimtek).'"'));
    }

    #[Test]
    public function upload_requires_at_least_one_selected_document()
    {
        $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'dokumen' => [
                    $this->suratTugas->id => null,
                    $this->sppd->id => null,
                ],
            ])
            ->assertSessionHasErrors('dokumen');

        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 0);
    }

    #[Test]
    public function peserta_can_upload_one_document_without_selecting_the_other()
    {
        $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'dokumen' => [
                    $this->suratTugas->id => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
                    $this->sppd->id => null,
                ],
            ])
            ->assertRedirect(route('bimtek.verifikasi-dokumen.upload-form', $this->bimtek))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 1);
        $this->assertDatabaseHas('dokumen_persyaratan_peserta', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
        ]);
    }

    #[Test]
    public function multiple_upload_validates_all_files_before_saving()
    {
        $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'dokumen' => [
                    $this->suratTugas->id => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
                    $this->sppd->id => UploadedFile::fake()->create('invalid.exe', 100),
                ],
            ])
            ->assertSessionHasErrors('dokumen.'.$this->sppd->id);

        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 0);
    }

    #[Test]
    public function multiple_upload_rejects_requirements_from_another_bimtek()
    {
        $otherBimtek = Bimtek::factory()->create();
        $otherSyarat = SyaratDokumen::create([
            'bimtek_id' => $otherBimtek->id,
            'nama_dokumen' => 'Dokumen lain',
        ]);

        $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'dokumen' => [
                    $this->suratTugas->id => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
                    $otherSyarat->id => UploadedFile::fake()->create('lain.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertSessionHasErrors('syarat_dokumen_ids.1');

        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 0);
    }

    #[Test]
    public function upload_validates_file_type()
    {
        $file = UploadedFile::fake()->create('malware.exe', 100);

        $response = $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'syarat_dokumen_id' => $this->suratTugas->id,
                'file' => $file,
            ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 0);
    }

    #[Test]
    public function upload_validates_file_size()
    {
        $file = UploadedFile::fake()->create('large.pdf', 6000, 'application/pdf'); // 6MB

        $response = $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'syarat_dokumen_id' => $this->suratTugas->id,
                'file' => $file,
            ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('dokumen_persyaratan_peserta', 0);
    }

    #[Test]
    public function pic_can_access_verification_dashboard()
    {
        $response = $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.index', $this->bimtek));

        $response->assertOk();
        $response->assertViewIs('verifikasi-dokumen.index');
    }

    #[Test]
    public function panitia_can_access_verification_dashboard()
    {
        $response = $this->actingAs($this->panitia)
            ->get(route('bimtek.verifikasi-dokumen.index', $this->bimtek));

        $response->assertOk();
        $response->assertViewIs('verifikasi-dokumen.index');
    }

    #[Test]
    public function verification_dashboard_opens_only_the_requested_participant_modal(): void
    {
        $otherPeserta = User::factory()->create(['role_id' => $this->rolePeserta->id]);
        $this->bimtek->peserta()->attach($otherPeserta->id, [
            'status_verifikasi' => 'pending',
            'notified_at' => now(),
        ]);

        $response = $this->actingAs($this->pic)
            ->withSession(['open_modal' => $this->peserta->id])
            ->get(route('bimtek.verifikasi-dokumen.index', $this->bimtek));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'show: true'));
        $this->assertSame(1, substr_count($response->getContent(), 'show: false'));
    }

    #[Test]
    public function peserta_cannot_access_verification_dashboard()
    {
        $response = $this->actingAs($this->peserta)
            ->get(route('bimtek.verifikasi-dokumen.index', $this->bimtek));

        $response->assertForbidden();
    }

    #[Test]
    public function pic_can_approve_document()
    {
        Mail::fake();

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/surat_tugas.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.verifikasi-dokumen.approve', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]), [
                'catatan_verifikasi' => 'Dokumen sudah sesuai',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $dokumen->refresh();
        $this->assertEquals('approved', $dokumen->status);
        $this->assertEquals($this->pic->id, $dokumen->verified_by);
        $this->assertNotNull($dokumen->verified_at);
        $this->assertEquals('Dokumen sudah sesuai', $dokumen->catatan_verifikasi);
    }

    #[Test]
    public function panitia_can_approve_document()
    {
        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/surat_tugas.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->panitia)
            ->post(route('bimtek.verifikasi-dokumen.approve', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]));

        $response->assertRedirect();
        $dokumen->refresh();
        $this->assertEquals('approved', $dokumen->status);
    }

    #[Test]
    public function approve_all_documents_sets_peserta_verified()
    {
        Mail::fake();

        // Create 2 documents, 1 already approved
        DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/surat_tugas.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'approved',
            'uploaded_at' => now(),
        ]);

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->sppd->id,
            'file_path' => 'test/sppd.pdf',
            'file_name' => 'sppd.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($this->pic)
            ->post(route('bimtek.verifikasi-dokumen.approve', [$this->bimtek, $this->peserta->id, $this->sppd->id]));

        // Check peserta status
        $this->assertDatabaseHas('bimtek_pesertas', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'status_verifikasi' => 'verified',
        ]);

        // Check email sent
        Mail::assertSent(DokumenVerifiedRejectedMail::class, function ($mail) {
            return $mail->status === 'verified';
        });
    }

    #[Test]
    public function pic_can_reject_document_with_catatan()
    {
        Mail::fake();

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/surat_tugas.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.verifikasi-dokumen.reject', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]), [
                'catatan_verifikasi' => 'Format tidak sesuai',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $dokumen->refresh();
        $this->assertEquals('rejected', $dokumen->status);
        $this->assertEquals('Format tidak sesuai', $dokumen->catatan_verifikasi);

        // Check peserta status
        $this->assertDatabaseHas('bimtek_pesertas', [
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'status_verifikasi' => 'rejected',
        ]);

        // Check email sent
        Mail::assertSent(DokumenVerifiedRejectedMail::class, function ($mail) {
            return $mail->status === 'rejected' && $mail->catatan === 'Format tidak sesuai';
        });
    }

    #[Test]
    public function reject_requires_catatan()
    {
        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/surat_tugas.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->pic)
            ->post(route('bimtek.verifikasi-dokumen.reject', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]), [
                'catatan_verifikasi' => '', // Empty catatan
            ]);

        $response->assertSessionHasErrors('catatan_verifikasi');

        $dokumen->refresh();
        $this->assertEquals('pending', $dokumen->status); // Status unchanged
    }

    #[Test]
    public function pic_can_preview_pdf_inline_and_download_it_separately()
    {
        Storage::disk(config('filesystems.upload_disk'))->put('test/doc.pdf', "%PDF-1.4\n%%EOF\n");
        DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/doc.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $params = [$this->bimtek, $this->peserta->id, $this->suratTugas->id];

        $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.preview', $params))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=surat_tugas.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.download', $params))
            ->assertOk()
            ->assertDownload('surat_tugas.pdf');
    }

    #[Test]
    public function uploaded_image_can_be_previewed_inline()
    {
        $image = UploadedFile::fake()->image('surat_tugas.png');
        $path = $image->storeAs('test', 'doc.png', config('filesystems.upload_disk'));
        DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => $path,
            'file_name' => 'surat_tugas.png',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.preview', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename=surat_tugas.png');
    }

    #[Test]
    public function peserta_can_download_own_document()
    {
        Storage::disk(config('filesystems.upload_disk'))->put('test/doc.pdf', 'test content');

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/doc.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->peserta)
            ->get(route('bimtek.verifikasi-dokumen.download', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]));

        $response->assertOk();
        $response->assertDownload('surat_tugas.pdf');
    }

    #[Test]
    public function peserta_cannot_download_others_document()
    {
        $otherPeserta = User::factory()->create(['role_id' => $this->rolePeserta->id]);
        $this->bimtek->peserta()->attach($otherPeserta->id, [
            'status_verifikasi' => 'pending',
        ]);

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $otherPeserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/doc.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->peserta)
            ->get(route('bimtek.verifikasi-dokumen.download', [$this->bimtek, $otherPeserta->id, $this->suratTugas->id]));

        $response->assertForbidden();
    }

    #[Test]
    public function pic_can_download_any_document()
    {
        Storage::disk(config('filesystems.upload_disk'))->put('test/doc.pdf', 'test content');

        $dokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/doc.pdf',
            'file_name' => 'surat_tugas.pdf',
            'status' => 'pending',
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($this->pic)
            ->get(route('bimtek.verifikasi-dokumen.download', [$this->bimtek, $this->peserta->id, $this->suratTugas->id]));

        $response->assertOk();
    }

    #[Test]
    public function peserta_can_reupload_rejected_document()
    {
        // Create rejected document
        $oldDokumen = DokumenPersyaratanPeserta::create([
            'bimtek_id' => $this->bimtek->id,
            'user_id' => $this->peserta->id,
            'syarat_dokumen_id' => $this->suratTugas->id,
            'file_path' => 'test/old.pdf',
            'file_name' => 'old.pdf',
            'status' => 'rejected',
            'uploaded_at' => now(),
        ]);

        Storage::disk(config('filesystems.upload_disk'))->put($oldDokumen->file_path, 'old content');

        // Upload new file
        $newFile = UploadedFile::fake()->create('new_surat_tugas.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->peserta)
            ->post(route('bimtek.verifikasi-dokumen.upload', $this->bimtek), [
                'syarat_dokumen_id' => $this->suratTugas->id,
                'file' => $newFile,
            ]);

        $response->assertRedirect();

        // Old file should be deleted
        Storage::disk(config('filesystems.upload_disk'))->assertMissing($oldDokumen->file_path);

        // New document should exist
        $newDokumen = DokumenPersyaratanPeserta::where('syarat_dokumen_id', $this->suratTugas->id)
            ->where('user_id', $this->peserta->id)
            ->latest()
            ->first();

        $this->assertEquals('pending', $newDokumen->status);
        Storage::disk(config('filesystems.upload_disk'))->assertExists($newDokumen->file_path);
    }
}
