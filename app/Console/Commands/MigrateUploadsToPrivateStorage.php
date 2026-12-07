<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateUploadsToPrivateStorage extends Command
{
    protected $signature = 'storage:migrate-uploads {--dry-run : Tampilkan rencana tanpa menyalin file}';

    protected $description = 'Salin unggahan dari storage publik ke disk unggahan privat dengan verifikasi checksum';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $source = Storage::disk('public');
        $destinationDisk = config('filesystems.upload_disk');
        $destination = Storage::disk($destinationDisk);
        $legacyDirectories = [
            'dokumen_persyaratan',
            'dokumen_peserta',
            'surat-draft',
            'surat-final',
            'template-sertifikat',
        ];

        $files = $source->allFiles();
        $counts = [];
        $copied = 0;
        $verified = 0;
        $errors = 0;

        $this->info($dryRun ? 'DRY-RUN: tidak ada file yang akan ditulis.' : 'Menyalin file ke '.$destinationDisk.'.');

        foreach ($files as $relativePath) {
            $segments = explode('/', str_replace('\\', '/', $relativePath), 2);
            $topDirectory = count($segments) === 2 ? $segments[0] : '.';
            $counts[$topDirectory] = ($counts[$topDirectory] ?? 0) + 1;

            $destinationPath = in_array($topDirectory, $legacyDirectories, true)
                ? '_legacy/'.$relativePath
                : $relativePath;

            $sourceContent = $source->get($relativePath);
            if ($sourceContent === null) {
                $this->error("Gagal membaca: {$relativePath}");
                $errors++;
                continue;
            }

            $sourceSize = strlen($sourceContent);
            $sourceChecksum = hash('sha256', $sourceContent);

            if ($dryRun) {
                continue;
            }

            if (! $destination->put($destinationPath, $sourceContent)) {
                $this->error("Gagal menyalin: {$relativePath} -> {$destinationPath}");
                $errors++;
                continue;
            }
            $copied++;

            $destinationContent = $destination->get($destinationPath);
            if (
                $destinationContent === $sourceContent
                && $destination->size($destinationPath) === $sourceSize
                && hash('sha256', $destinationContent) === $sourceChecksum
            ) {
                $verified++;
                continue;
            }

            $this->error("Verifikasi gagal: {$relativePath} -> {$destinationPath}");
            $errors++;
        }

        ksort($counts);
        $this->newLine();
        $this->table(
            ['Direktori sumber', 'Jumlah file', 'Tujuan'],
            collect($counts)->map(function (int $count, string $directory) use ($legacyDirectories) {
                $target = in_array($directory, $legacyDirectories, true)
                    ? "_legacy/{$directory}"
                    : $directory;

                return [$directory, $count, $target];
            })->values()->all()
        );
        $this->newLine();
        $this->line('Total file sumber: '.count($files));
        $this->line('Tersalin: '.($dryRun ? '0 (dry-run)' : $copied));
        $this->line('Terverifikasi ukuran dan checksum: '.($dryRun ? '0 (dry-run)' : $verified));
        $this->line('Gagal: '.$errors);

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
