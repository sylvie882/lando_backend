<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\BackgroundRemovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RemoveCategoryImageBackgrounds extends Command
{
    protected $signature = 'categories:remove-backgrounds
        {--limit=0 : Maximum number of category images to process; 0 means all}
        {--batch=10 : Images per model-loaded batch}
        {--force : Reprocess images even when a -nobg version already exists}';

    protected $description = 'Remove backgrounds from existing category images';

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
                        $newPath = 'categories/' . pathinfo($item['path'], PATHINFO_FILENAME) . '-nobg.png';
                        Storage::disk('public')->put($newPath, $result['png']);
                        $item['category']->image = $newPath;
                        $item['category']->save();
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

        Category::query()->whereNotNull('image')->orderBy('id')->chunkById(50, function ($categories) use (
            &$pending, &$processed, &$failed, &$skipped, $limit, $batchSize, $force, $flush
        ) {
            foreach ($categories as $category) {
                $path = $category->image;
                if (!is_string($path) || $path === '' || filter_var($path, FILTER_VALIDATE_URL) ||
                    (!$force && preg_match('/-nobg\.png$/i', $path))) {
                    $skipped++;
                    continue;
                }
                if ($limit > 0 && ($processed + count($pending)) >= $limit) {
                    $flush();
                    return false;
                }
                if (!Storage::disk('public')->exists($path)) {
                    $this->warn("Missing file: {$path}");
                    $skipped++;
                    continue;
                }
                $key = 'category_' . count($pending);
                $pending[$key] = ['category' => $category, 'path' => $path];
                if (count($pending) >= $batchSize) $flush();
            }
        });

        $flush();
        $this->newLine();
        $this->info("Completed. Converted: {$processed}; failed: {$failed}; skipped: {$skipped}.");
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
