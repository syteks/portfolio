<?php

namespace App\Album\Http\Controllers;

use App\Album\AlbumFiles;
use App\Album\Content\Bucket;
use App\Album\Content\Photos;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Private files: the built Vue app, photos and bucket-list photos. All behind login. */
final class MediaController
{
    private const ASSET_TYPES = ['js' => 'text/javascript', 'css' => 'text/css', 'woff2' => 'font/woff2', 'svg' => 'image/svg+xml', 'png' => 'image/png'];

    public function asset(string $file): BinaryFileResponse
    {
        $type = self::ASSET_TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
        $path = resource_path('album/dist/assets/'.basename($file));

        abort_if($type === null || ! is_file($path), 404);

        return self::private($path, 31536000, ['Content-Type' => $type])->setImmutable();
    }

    public function photo(Request $request, Photos $photos, AlbumFiles $files, string $photo): BinaryFileResponse
    {
        $relative = (string) ($photos->find($photo)['file'] ?? '');
        $path = $request->boolean('thumb') ? $files->thumbnail($relative) : $files->absolute($relative);

        abort_if($path === null, 404);

        return self::private($path, 86400);
    }

    public function bucket(Request $request, Bucket $bucket, AlbumFiles $files, string $item): BinaryFileResponse
    {
        $relative = (string) ($bucket->find($item)['photo'] ?? '');
        $path = $request->boolean('thumb') ? $files->thumbnail($relative) : $files->absolute($relative);

        abort_if($path === null, 404);

        return self::private($path, 86400);
    }

    /** BinaryFileResponse defaults to "public"; these files must never sit in a shared cache. */
    private static function private(string $path, int $maxAge, array $headers = []): BinaryFileResponse
    {
        $response = new BinaryFileResponse($path, 200, $headers, false);
        $response->setPrivate();
        $response->setMaxAge($maxAge);

        return $response;
    }
}
