<?php

namespace App\Console\Commands;

use App\Services\SecureImageDeletionService;
use Illuminate\Console\Command;
use FilesystemIterator;
use Throwable;

class AuditOrphanImages extends Command
{
    protected $signature = 'images:audit';

    protected $description = 'Audit uploaded images without deleting any files';

    public function handle(
        SecureImageDeletionService $imageService
    ): int {
        $directories = [
            'img',
            'img/products',
            'img/branding',
            'img/stores',
            'img/sections',
        ];

        $statistics = [
            'scanned' => 0,
            'referenced' => 0,
            'orphan_candidates' => 0,
            'unmanaged' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        $candidates = [];

        $this->info('Winsoft Solutions - Image Audit');
        $this->warn('Read-only mode: No files will be deleted.');
        $this->newLine();

        foreach ($directories as $directory) {

            $absoluteDirectory = public_path($directory);

            if (
                is_link(public_path('img')) ||
                is_link($absoluteDirectory) ||
                !is_dir($absoluteDirectory)
            ) {
                $this->warn(
                    "Skipped directory: {$directory}"
                );

                $statistics['skipped']++;

                continue;
            }

            $this->line("Scanning: {$directory}");

            try {
                $files = new FilesystemIterator(
                    $absoluteDirectory,
                    FilesystemIterator::SKIP_DOTS
                );

                foreach ($files as $file) {

                    if ($file->isLink()) {
                        $statistics['skipped']++;
                        continue;
                    }

                    if (!$file->isFile()) {
                        continue;
                    }

                    $statistics['scanned']++;

                    $path = $directory . '/' . $file->getFilename();

                    if (!$imageService->isManagedPath($path)) {
                        $statistics['unmanaged']++;
                        continue;
                    }

                    try {
                        if (!$imageService->resolveManagedFile($path)) {
                            $statistics['skipped']++;
                            continue;
                        }

                        if ($imageService->isReferenced($path)) {
                            $statistics['referenced']++;
                            continue;
                        }

                        $statistics['orphan_candidates']++;

                        $candidates[] = [
                            $path,
                            number_format(
                                $file->getSize() / 1024,
                                2
                            ) . ' KB',
                        ];

                    } catch (Throwable $e) {

                        $statistics['errors']++;

                        $this->error(
                            "Unable to audit: {$path}"
                        );

                        report($e);
                    }
                }

            } catch (Throwable $e) {

                $statistics['errors']++;

                $this->error(
                    "Unable to scan: {$directory}"
                );

                report($e);
            }
        }

        $this->newLine();

        $this->info('Audit Summary');

        $this->table(
            ['Category', 'Count'],
            [
                ['Total files scanned', $statistics['scanned']],
                ['Referenced managed images', $statistics['referenced']],
                ['Potential orphan images', $statistics['orphan_candidates']],
                ['Legacy / unmanaged files', $statistics['unmanaged']],
                ['Skipped entries', $statistics['skipped']],
                ['Audit errors', $statistics['errors']],
                ['Files deleted', 0],
            ]
        );

        if (!empty($candidates)) {

            $this->warn('Potential Orphan Images');

            $this->table(
                ['Image Path', 'File Size'],
                $candidates
            );

            $this->warn(
                'Manual review is required before any deletion.'
            );

        } else {

            $this->info(
                'No orphan candidates detected in the scanned files.'
            );
        }

        if ($statistics['errors'] > 0) {

            $this->error(
                'Audit completed with errors. Results may be incomplete.'
            );

            return self::FAILURE;
        }

        $this->info(
            'Image audit completed. No files were deleted.'
        );

        return self::SUCCESS;
    }
}