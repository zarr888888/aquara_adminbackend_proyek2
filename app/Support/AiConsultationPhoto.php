<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiConsultationPhoto
{
    private const MAX_BYTES = 3 * 1024 * 1024;

    private static function cloudPath(?string $path): ?array
    {
        if (! CloudinaryUrl::isCloudinaryUrl($path) || ! preg_match(
            '#\Ahttps://res\.cloudinary\.com/([a-zA-Z0-9_-]+)/image/upload/((?:v[0-9]+/)?(?:samudera/)?consultations/[a-zA-Z0-9_/-]+(?:\.(?:jpg|jpeg|png))?)\z#i', $path, $parts
        )) {
            return null;
        }

        return [$parts[1], $parts[2]];
    }

    private static function legacyLocal(?string $path): bool
    {
        return is_string($path) && preg_match('#\Aconsultations/[a-zA-Z0-9_/-]+\.(?:jpg|jpeg|png)\z#i', $path) === 1;
    }

    public static function supports(?string $path): bool
    {
        return self::cloudPath($path) !== null || self::legacyLocal($path);
    }

    public function read(?string $path, bool $thumbnail): ?array
    {
        try {
            if ($cloud = self::cloudPath($path)) {
                [$account, $asset] = $cloud;
                $size = $thumbnail ? 160 : 1280;
                $url = "https://res.cloudinary.com/$account/image/upload/c_limit,w_$size,h_$size,q_auto/$asset";
                $response = Http::connectTimeout(3)->timeout(8)
                    ->withOptions(['allow_redirects' => false, 'stream' => true, 'read_timeout' => 3])->get($url);
                $stream = $response->toPsrResponse()->getBody();
                try {
                    if (! $response->ok() || (int) $response->header('Content-Length') > self::MAX_BYTES) {
                        return null;
                    }
                    $bytes = '';
                    $deadline = microtime(true) + 8;
                    while (! $stream->eof()) {
                        $chunk = $stream->read(8192);
                        if (($chunk === '' && ! $stream->eof()) || microtime(true) > $deadline || strlen($bytes) + strlen($chunk) > self::MAX_BYTES) {
                            return null;
                        }
                        $bytes .= $chunk;
                    }
                } finally {
                    $stream->close();
                }
            } elseif (self::legacyLocal($path)) {
                $disk = Storage::disk('public');
                if (! $disk->exists($path) || $disk->size($path) > self::MAX_BYTES) {
                    return null;
                }
                $bytes = $disk->get($path);
            } else {
                return null;
            }

            $mime = match (@getimagesizefromstring($bytes ?? '')[2] ?? null) {
                IMAGETYPE_JPEG => 'image/jpeg',
                IMAGETYPE_PNG => 'image/png',
                default => null,
            };

            return $mime ? ['mime' => $mime, 'base64' => base64_encode($bytes)] : null;
        } catch (Throwable) {
            return null;
        }
    }
}
