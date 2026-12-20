<?php

namespace App\Support;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SosEvidence
{
    private const TYPE = 'authenticated';

    public const MAX_BYTES = 2048 * 1024;

    public function store(UploadedFile $file): array
    {
        $id = 'samudera/sos-followups/'.Str::uuid();
        $expectedFormat = $file->getMimeType() === 'image/png' ? 'png' : 'jpg';
        try {
            // The existing Flysystem adapter does not support authenticated reads/deletes.
            // Use the same Cloudinary account via the SDK bound by its storage provider.
            $asset = app(Cloudinary::class)->uploadApi()->upload($file->getRealPath(), [
                'resource_type' => 'image',
                'type' => self::TYPE,
                'public_id' => $id,
                'overwrite' => false,
            ]);
            if (($asset['type'] ?? null) !== self::TYPE || ($asset['public_id'] ?? null) !== $id
                || ($asset['format'] ?? null) !== $expectedFormat) {
                throw new RuntimeException('Unexpected evidence upload result.');
            }

            return ['evidence_id' => $id, 'evidence_format' => $expectedFormat];
        } catch (Throwable $error) {
            $this->discard($id);
            Log::warning('SOS evidence upload failed.', ['exception_type' => $error::class]);
            throw new RuntimeException('Evidence unavailable.');
        }
    }

    public function discard(string $id): void
    {
        try {
            app(Cloudinary::class)->uploadApi()->destroy($id, ['resource_type' => 'image', 'type' => self::TYPE]);
        } catch (Throwable $error) {
            Log::warning('SOS evidence cleanup failed.', ['exception_type' => $error::class]);
        }
    }

    public function read(string $id, string $format): string
    {
        try {
            $url = app(Cloudinary::class)->uploadApi()->privateDownloadUrl($id, $format, [
                'resource_type' => 'image', 'type' => self::TYPE, 'expires_at' => now()->addMinute()->timestamp,
            ]);
            if (parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== 'api.cloudinary.com') {
                throw new RuntimeException('Unexpected evidence origin.');
            }
            $response = Http::connectTimeout(4)->timeout(12)
                ->withOptions(['allow_redirects' => false, 'stream' => true, 'read_timeout' => 4])->get($url);
            $body = $response->toPsrResponse()->getBody();
            try {
                if (! $response->ok() || (int) $response->header('Content-Length') > self::MAX_BYTES) {
                    throw new RuntimeException('Unexpected evidence response.');
                }
                $bytes = '';
                $deadline = microtime(true) + 12;
                while (! $body->eof()) {
                    $chunk = $body->read(8192);
                    if ($chunk === '' && $body->eof()) {
                        break;
                    }
                    if ($chunk === '' || microtime(true) > $deadline || strlen($bytes) + strlen($chunk) > self::MAX_BYTES) {
                        throw new RuntimeException('Evidence response exceeded limits.');
                    }
                    $bytes .= $chunk;
                }
                if ((@getimagesizefromstring($bytes)[2] ?? null) !== ($format === 'png' ? IMAGETYPE_PNG : IMAGETYPE_JPEG)) {
                    throw new RuntimeException('Unexpected evidence image.');
                }

                return $bytes;
            } finally {
                $body->close();
            }
        } catch (Throwable $error) {
            Log::warning('SOS evidence read failed.', ['exception_type' => $error::class]);
            throw new RuntimeException('Evidence unavailable.');
        }
    }
}
