<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PhotoStorageService
{
    private function headers(): array
    {
        $key = (string) config(
            'deluvion_storage.key'
        );

        if ($key === '') {
            throw new RuntimeException(
                'STORAGE_KEY_NOT_CONFIGURED'
            );
        }

        $headers = [
            'apikey' => $key,
        ];

        if (!str_starts_with($key, 'sb_secret_')) {
            $headers['Authorization'] = 'Bearer '.$key;
        }

        return $headers;
    }

    private function client()
    {
        return Http::withHeaders($this->headers())
            ->connectTimeout(10)
            ->timeout(
                config('deluvion_storage.timeout', 30)
            )
            ->withoutRedirecting();
    }

    private function objectUrl(string $path): string
    {
        $url = rtrim(
            (string) config('deluvion_storage.url'),
            '/'
        );

        $bucket = rawurlencode(
            config('deluvion_storage.bucket')
        );

        $encodedPath = implode(
            '/',
            array_map(
                'rawurlencode',
                explode('/', $path)
            )
        );

        return $url.'/storage/v1/object/'
            .$bucket.'/'.$encodedPath;
    }

    // Generate a public URL for displaying photos
    // on the monitoring dashboard and image logs.
    // Ignore legacy values that are not photo paths.

    public function publicUrl(?string $path): ?string
    {
        if (
            $path === null ||
            !preg_match(
                '~^node_[^/]+/\d{4}/\d{2}/\d{2}/[^/]+\.jpg$~iD',
                $path
            )
        ) {
            return null;
        }

        $url = rtrim(
            (string) config('deluvion_storage.url'),
            '/'
        );

        $bucket = rawurlencode(
            (string) config('deluvion_storage.bucket')
        );

        $encodedPath = implode(
            '/',
            array_map(
                'rawurlencode',
                explode('/', $path)
            )
        );

        return $url.'/storage/v1/object/public/'
            .$bucket.'/'.$encodedPath;
    }

    public function upload(
        string $path,
        string $contents,
        string $expectedHash
    ): array {

        $actualHash = hash('sha256', $contents);

        if (!hash_equals($expectedHash, $actualHash)) {
            throw new RuntimeException(
                'PHOTO_HASH_MISMATCH'
            );
        }

        $maxBytes = config(
            'deluvion_storage.max_size_kb',
            2048
        ) * 1024;

        if (
            strlen($contents) === 0 ||
            strlen($contents) > $maxBytes
        ) {
            throw new RuntimeException(
                'PHOTO_SIZE_INVALID'
            );
        }

        $response = $this->client()
            ->withHeaders([
                'x-upsert' => 'false',
            ])
            ->withBody($contents, 'image/jpeg')
            ->post($this->objectUrl($path));

        if ($response->successful()) {

            Log::info('PHOTO_STORAGE_UPLOADED', [
                'path' => $path,
                'size' => strlen($contents),
            ]);

            return [
                'status' => 'UPLOADED',
                'path' => $path,
                'hash' => $actualHash,
            ];
        }

        // Verify an existing object before accepting
        // a repeated upload as successful.

        $errorCode = (string) $response->json(
            'statusCode',
            ''
        );

        if (
            $response->status() === 409 ||
            $errorCode === '409'
        ) {

            $existing = $this->client()->get(
                $this->objectUrl($path)
            );

            if (
                $existing->successful() &&
                hash_equals(
                    $actualHash,
                    hash('sha256', $existing->body())
                )
            ) {

                Log::info(
                    'PHOTO_STORAGE_DUPLICATE',
                    ['path' => $path]
                );

                return [
                    'status' => 'DUPLICATE',
                    'path' => $path,
                    'hash' => $actualHash,
                ];
            }

            throw new RuntimeException(
                'PHOTO_STORAGE_CONFLICT'
            );
        }

        Log::warning('PHOTO_STORAGE_FAILED', [
            'path' => $path,
            'http_status' => $response->status(),
        ]);

        throw new RuntimeException(
            'PHOTO_STORAGE_UPLOAD_FAILED'
        );
    }
}
