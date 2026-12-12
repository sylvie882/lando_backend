<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\BackgroundRemovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RemoveProductImageBackgrounds extends Command
{
    protected $signature = 'products:remove-backgrounds
        {--limit=0 : Maximum number of images to process; 0 means all}
        {--batch=10 : Images per model-loaded batch}
        {--force : Reprocess images even when a -nobg version already exists}';

    protected $description = 'Remove backgrounds from existing product thumbnails and gallery images';

    public function handle(BackgroundRemovalService $backgroundRemoval): int
    {
        if (!is_file(base_path('scripts/remove_background.py'))) {
            $this->error('Local background-removal worker is missing: scripts/remove_background.py');
            return self::FAILURE;
        }

        $limit = max(0, (int) $this->option('limit'));
        $batchSize = max(1, min(25, (int) $this->option('batch')));
        $force = (bool) $this->option('force');
        $processed = $failed = $skipped = 0;
        $pending = [];

        $flush = function () use (&$pending, &$processed, &$failed, $backgroundRemoval): void {
            if ($pending === []) return;

            $contents = [];
            foreach ($pending as $key => $item) {
                try {
                    $contents[$key] = Storage::disk('public')->get($item['path']);
                } catch (Throwable $exception) {
                    $this->error("Failed reading {$item['path']}: {$exception->getMessage()}");
                    $failed++;
                }
            }

            if ($contents !== []) {
                try {
                    $results = $backgroundRemoval->removeBatch($contents);
                    foreach ($pending as $key => $item) {
                        if (!isset($contents[$key])) continue;
                        $result = $results[$key] ?? ['error' => 'No result returned by worker.'];
                        if (!isset($result['png'])) {
                            $this->error("Failed {$item['path']}: " . ($result['error'] ?? 'Unknown worker error'));
                            $failed++;
                            continue;
                        }
                        $directory = dirname($item['path']);
                        $filename = pathinfo($item['path'], PATHINFO_FILENAME) . '-nobg.png';
                        $newPath = ($directory === '.' ? '' : $directory . '/') . $filename;
                        Storage::disk('public')->put($newPath, $result['png']);
                        $item['product']->setAttribute($item['field'], $item['value']);
                        if ($item['field'] === 'gallery') {
                            $gallery = is_array($item['product']->gallery) ? $item['product']->gallery : [];
                            $gallery[$item['index']] = $newPath;
                            $item['product']->gallery = array_values($gallery);
                        } else {
                            $item['product']->thumbnail = $newPath;
                        }
                        $item['product']->save();
                        $processed++;
                        $this->line("Converted {$processed}: {$item['path']}");
                    }
                } catch (Throwable $exception) {
                    $this->error('Batch failed: ' . $exception->getMessage());
                    $failed += count($contents);
                }
            }
            $pending = [];
        };

        Product::query()
            ->where(fn ($query) => $query->whereNotNull('thumbnail')->orWhereNotNull('gallery'))
            ->orderBy('id')
            ->chunkById(50, function ($products) use (
                &$pending, &$processed, &$failed, &$skipped, $limit, $batchSize, $force, $flush
            ) {
                foreach ($products as $product) {
                    $images = [];
                    if ($product->thumbnail) {
                        $images[] = ['field' => 'thumbnail', 'index' => null, 'path' => $product->thumbnail];
                    }
                    $gallery = is_array($product->gallery) ? $product->gallery : [];
                    foreach ($gallery as $index => $path) {
                        if (is_string($path) && $path !== '') {
                            $images[] = ['field' => 'gallery', 'index' => $index, 'path' => $path];
                        }
                    }

                    foreach ($images as $image) {
                        if ($limit > 0 && ($processed + count($pending)) >= $limit) {
                            $flush();
                            return false;
                        }
                        $path = $image['path'];
                        if (filter_var($path, FILTER_VALIDATE_URL) || (!$force && preg_match('/-nobg\.png$/i', $path))) {
                            $skipped++;
                            continue;
                        }
                        $disk = Storage::disk('public');
                        if (!$disk->exists($path)) {
                            $this->warn("Missing file: {$path}");
                            $skipped++;
                            continue;
                        }
                        $key = 'image_' . count($pending);
                        $pending[$key] = [
                            'product' => $product,
                            'field' => $image['field'],
                            'index' => $image['index'],
                            'path' => $path,
                        ];
                        if (count($pending) >= $batchSize) $flush();
                    }
                }
            });

        $flush();
        $this->newLine();
        $this->info("Completed. Converted: {$processed}; failed: {$failed}; skipped: {$skipped}.");
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
