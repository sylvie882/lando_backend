<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class BackgroundRemovalService
{
    public function remove(string $imageContents, string $filename = 'product-image'): string
    {
        $results = $this->removeBatch([$filename => $imageContents]);
        $result = $results[$filename] ?? null;
        if (!is_array($result) || !isset($result['png'])) {
            throw new RuntimeException($result['error'] ?? 'Background removal failed.');
        }
        return $result['png'];
    }

    /**
     * Process several images in one Python process so the ONNX model is loaded once.
     *
     * @param array<string,string> $images Map of unique keys to image bytes.
     * @return array<string,array{png?:string,error?:string}>
     */
    public function removeBatch(array $images): array
    {
        if ($images === []) {
            return [];
        }

        $workDir = sys_get_temp_dir() . '/lando-bg-batch-' . bin2hex(random_bytes(12));
        if (!mkdir($workDir, 0700) && !is_dir($workDir)) {
            throw new RuntimeException('Could not create a temporary background-removal directory.');
        }

        $manifest = [];
        try {
            $index = 0;
            foreach ($images as $key => $contents) {
                if ($contents === '') {
                    $manifest[] = ['key' => (string) $key, 'input' => '', 'output' => '', 'error' => 'The image is empty.'];
                    continue;
                }

                $input = $workDir . '/' . $index . '.input';
                $output = $workDir . '/' . $index . '.png';
                if (file_put_contents($input, $contents) === false) {
                    $manifest[] = ['key' => (string) $key, 'input' => '', 'output' => '', 'error' => 'Could not write temporary input.'];
                    continue;
                }
                $manifest[] = ['key' => (string) $key, 'input' => $input, 'output' => $output];
                $index++;
            }

            $manifestPath = $workDir . '/manifest.json';
            file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));

            $process = new Process([
                (string) config('services.background_removal.python', 'python3'),
                base_path('scripts/remove_background.py'),
                '--batch',
                $manifestPath,
                (string) config('services.background_removal.model', 'u2net'),
            ]);
            $process->setTimeout((int) config('services.background_removal.timeout', 300) * max(1, count($images)));
            $process->run();

            if (!$process->isSuccessful()) {
                $detail = trim($process->getErrorOutput() ?: $process->getOutput());
                throw new RuntimeException('Local background-removal batch failed: ' . ($detail ?: 'Python worker returned an error.'));
            }

            $decoded = json_decode($process->getOutput(), true);
            if (!is_array($decoded)) {
                throw new RuntimeException('Background-removal worker returned invalid batch results.');
            }

            $results = [];
            foreach ($decoded as $item) {
                if (!isset($item['key'])) {
                    continue;
                }
                if (!empty($item['ok']) && !empty($item['output']) && is_file($item['output'])) {
                    $png = file_get_contents($item['output']);
                    if (is_string($png) && str_starts_with($png, pack('C*', 137, 80, 78, 71, 13, 10, 26, 10))) {
                        $results[$item['key']] = ['png' => $png];
                        continue;
                    }
                }
                $results[$item['key']] = ['error' => $item['error'] ?? 'Background removal failed for this image.'];
            }

            return $results;
        } finally {
            foreach (glob($workDir . '/*') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            @rmdir($workDir);
        }
    }
}
