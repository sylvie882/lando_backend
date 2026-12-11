<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BackgroundRemovalService
{
    public function remove(string $imageContents, string $filename = 'product-image'): string
    {
        $apiKey = config('services.remove_bg.key');
        if (!$apiKey) {
            throw new RuntimeException('Background removal is not configured. Set REMOVE_BG_API_KEY in the backend environment.');
        }
        if ($imageContents === '') {
            throw new RuntimeException('The uploaded image is empty.');
        }

        $response = Http::timeout(120)
            ->retry(2, 1000)
            ->withHeaders(['X-Api-Key' => $apiKey])
            ->attach('image_file', $imageContents, basename($filename))
            ->post('https://api.remove.bg/v1.0/removebg', [
                'size' => 'auto',
                'format' => 'png',
            ]);

        if (!$response->successful()) {
            $message = $response->json('errors.0.title')
                ?? $response->json('errors.0.detail')
                ?? 'The background removal provider rejected the image.';
            throw new RuntimeException('Background removal failed (HTTP ' . $response->status() . '): ' . $message);
        }

        $png = $response->body();
        if (substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new RuntimeException('Background removal returned an invalid PNG image.');
        }
        return $png;
    }
}
