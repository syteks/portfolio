<?php

namespace App\Album;

use RuntimeException;

/**
 * Binary image files on the album volume (the bucket on Cloud Run).
 * Paths are relative, e.g. "year-2/3f9a….jpg" or "bucket/9c1e….jpg".
 */
final class AlbumFiles
{
    private readonly string $root;

    public function __construct(private readonly PhotoProcessor $processor, ?string $root = null)
    {
        $this->root = rtrim($root ?? (string) config('album.storage_path'), '/');
    }

    public function root(): string
    {
        return $this->root;
    }

    public function absolute(string $relative): ?string
    {
        if (! self::valid($relative)) {
            return null;
        }

        $path = $this->root.'/'.$relative;

        return is_file($path) ? $path : null;
    }

    /**
     * Re-encodes $source into $relative (metadata stripped). False means the file isn't a
     * readable image; a storage problem (volume missing or read-only) throws instead, so it
     * reaches the logs as a 500 rather than looking like a bad photo.
     */
    public function store(string $source, string $relative, ?int $maxEdge = null): bool
    {
        if (! self::valid($relative)) {
            return false;
        }

        $dir = dirname($this->root.'/'.$relative);

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException(sprintf(
                'Album storage: cannot create %s (root %s: %s).',
                $dir, $this->root, ! is_dir($this->root) ? 'missing' : (is_writable($this->root) ? 'writable' : 'not writable'),
            ));
        }

        return $this->processor->normalize($source, $this->root.'/'.$relative, $maxEdge ?? (int) config('album.photo_max_edge', 2560));
    }

    public function thumbnail(string $relative): ?string
    {
        if (($source = $this->absolute($relative)) === null) {
            return null;
        }

        $thumbDir = dirname($source).'/.thumbs';
        $thumb = $thumbDir.'/'.pathinfo($source, PATHINFO_FILENAME).'.jpg';

        if (is_file($thumb) && filemtime($thumb) >= filemtime($source)) {
            return $thumb;
        }

        if (! is_dir($thumbDir) && ! @mkdir($thumbDir, 0775, true) && ! is_dir($thumbDir)) {
            return $source;
        }

        try {
            return $this->processor->normalize($source, $thumb, (int) config('album.thumb_max_edge', 900)) ? $thumb : $source;
        } catch (RuntimeException $e) {
            report($e); // logged; the full-size photo still shows

            return $source;
        }
    }

    public function delete(string $relative): void
    {
        if (($path = $this->absolute($relative)) !== null) {
            @unlink($path);
            @unlink(dirname($path).'/.thumbs/'.pathinfo($path, PATHINFO_FILENAME).'.jpg');
        }
    }

    /** @return array{0: int, 1: int}|null */
    public function dimensions(string $relative): ?array
    {
        $path = $this->absolute($relative);
        $size = $path ? @getimagesize($path) : false;

        return $size ? [$size[0], $size[1]] : null;
    }

    private static function valid(string $relative): bool
    {
        return (bool) preg_match('#^[a-z0-9-]{1,40}/[A-Za-z0-9_-]{1,80}\.(jpg|jpeg|png|webp|gif)$#', $relative);
    }
}
