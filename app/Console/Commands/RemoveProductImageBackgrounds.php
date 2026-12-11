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
        {--force : Reprocess images even when a -nobg version already exists}';

    protected $description = 'Remove backgrounds from existing product thumbnails and gallery images';

    public function handle(BackgroundRemovalService $backgroundRemoval): int
    {
        if (!is_file(base_path('scripts/remove_background.py'))) {
            $this->error('Local background-removal worker is missing: scripts/remove_background.py');
            return self::FAILURE;
        }

        $limit = max(0, (int) $this->option('limit'));
        $force = (bool) $this->option('force');
        $processed = $failed = $skipped = 0;

        Product::query()
            ->where(function ($query) {
                $query->whereNotNull('thumbnail')->orWhereNotNull('gallery');
            })
            ->orderBy('id')
            ->chunkById(50, function ($products) use ($backgroundRemoval, $limit, $force, &$processed, &$failed, &$skipped) {
                foreach ($products as $product) {
                    $changed = false;

                    if ($product->thumbnail) {
                        if ($limit > 0 && $processed >= $limit) return false;
                        $newPath = $this->convert($product->thumbnail, $backgroundRemoval, $force, $failed, $skipped);
                        if ($newPath && $newPath !== $product->thumbnail) {
                            $product->thumbnail = $newPath;
                            $changed = true;
                            $processed++;
                        }
                    }

                    $gallery = is_array($product->gallery) ? $product->gallery : [];
                    foreach ($gallery as $index => $path) {
                        if ($limit > 0 && $processed >= $limit) break;
                        $newPath = $this->convert($path, $backgroundRemoval, $force, $failed, $skipped);
                        if ($newPath && $newPath !== $path) {
                            $gallery[$index] = $newPath;
                            $changed = true;
                            $processed++;
                        }
                    }

                    if ($changed) {
                        $product->gallery = array_values($gallery);
                        $product->save();
                    }
                    if ($limit > 0 && $processed >= $limit) return false;
                }
            });

        $this->info("Completed. Converted: {$processed}; failed: {$failed}; skipped: {$skipped}.");
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function convert(
        string $path,
        BackgroundRemovalService $backgroundRemoval,
        bool $force,
        int &$failed,
        int &$skipped
    ): ?string {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $skipped++;
            return null;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            $this->warn("Missing file: {$path}");
            $skipped++;
            return null;
        }
        if (!$force && preg_match('/-nobg\.png$/i', $path)) {
            $skipped++;
            return null;
        }

        try {
            $png = $backgroundRemoval->remove($disk->get($path), basename($path));
            $directory = dirname($path);
            $filename = pathinfo($path, PATHINFO_FILENAME) . '-nobg.png';
            $newPath = ($directory === '.' ? '' : $directory . '/') . $filename;
            $disk->put($newPath, $png); // Original remains available for rollback.
            return $newPath;
        } catch (Throwable $exception) {
            $failed++;
            $this->error("Failed {$path}: {$exception->getMessage()}");
            return null;
        }
    }
}
