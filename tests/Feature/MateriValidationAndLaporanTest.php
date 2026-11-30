<?php

namespace Tests\Feature;

use App\Models\Bimtek;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MateriValidationAndLaporanTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function oversized_material_reports_size_error_before_format_error(): void
    {
        $role = Role::create(['nama_peran' => 'Pegawai Internal']);
        $pic = User::factory()->create(['role_id' => $role->id]);
        $bimtek = Bimtek::factory()->create([
            'pic_user_id' => $pic->id,
            'status' => 'persiapan',
            'has_materi' => true,
        ]);
        $file = UploadedFile::fake()->create('materi.unknown', 20481);

        $response = $this->actingAs($pic)->post(route('bimtek.materi.store', $bimtek), [
            'judul' => 'Materi Besar',
            'tipe' => 'materi',
            'file' => $file,
        ]);

        $response->assertSessionHasErrors([
            'file' => 'Ukuran file maksimal 20MB.',
        ]);
    }

    #[Test]
    public function activity_report_statistics_include_issued_certificate_count(): void
    {
        $view = $this->view('laporan.pdf.laporan-kegiatan', [
            'bimtek' => Bimtek::factory()->make(),
            'peserta' => collect(),
            'panitia' => collect(),
            'pic' => null,
            'totalPeserta' => 12,
            'totalMateri' => 4,
            'totalTugas' => 2,
            'totalSesi' => 3,
            'totalSertifikat' => 10,
            'avgKehadiran' => 92.5,
            'tanggal_cetak' => '23 November 2026',
        ]);

        $view->assertSee('10')
            ->assertSee('Sertifikat Terbit');
    }
}
