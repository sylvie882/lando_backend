<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class BackgroundRemovalService
{
    public function remove(string $imageContents, string $filename = 'product-image'): string
    {
        if ($imageContents === '') {
            throw new RuntimeException('The uploaded image is empty.');
        }

        $inputPath = tempnam(sys_get_temp_dir(), 'lando-bg-in-');
        if ($inputPath === false) {
            throw new RuntimeException('Could not create a temporary input file.');
        }
        $outputPath = sys_get_temp_dir() . '/lando-bg-out-' . bin2hex(random_bytes(16)) . '.png';

        try {
            if (file_put_contents($inputPath, $imageContents) === false) {
                throw new RuntimeException('Could not prepare the image for background removal.');
            }

            $process = new Process([
                (string) config('services.background_removal.python', 'python3'),
                base_path('scripts/remove_background.py'),
                $inputPath,
                $outputPath,
                (string) config('services.background_removal.model', 'u2net'),
            ]);
            $process->setTimeout((int) config('services.background_removal.timeout', 300));
            $process->run();

            if (!$process->isSuccessful()) {
                $detail = trim($process->getErrorOutput() ?: $process->getOutput());
                throw new RuntimeException(
                    'Local background removal failed: ' . ($detail !== '' ? $detail : 'Python worker returned an error.')
                );
            }

            $png = is_file($outputPath) ? file_get_contents($outputPath) : false;
            if (!is_string($png) || substr($png, 0, 8) !== pack('C*', 137, 80, 78, 71, 13, 10, 26, 10)) {
                throw new RuntimeException('Local background removal returned an invalid PNG image.');
            }

            return $png;
        } finally {
            if (is_file($inputPath)) {
                @unlink($inputPath);
            }
            if (is_file($outputPath)) {
                @unlink($outputPath);
            }
        }
    }
}
