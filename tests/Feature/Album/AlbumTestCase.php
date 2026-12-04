<?php

namespace Tests\Feature\Album;

use App\Album\Auth;
use App\Album\Users;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

abstract class AlbumTestCase extends TestCase
{
    protected string $root;

    protected string $base;

    protected array $owner;

    protected array $partner;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-11-29 12:00:00', 'UTC'));

        $this->root = sys_get_temp_dir().'/album-test-'.bin2hex(random_bytes(4));
        File::makeDirectory($this->root, 0775, true);

        config([
            'album.storage_path' => $this->root,
            'album.together_since' => '2024-08-18',
            'album.store.driver' => 'file',
        ]);

        $users = app(Users::class);
        $this->owner = $users->upsert('me@example.com', 'Sergiu', 'owner', 'owner-password', 'America/Toronto');
        $this->partner = $users->upsert('her@example.com', 'Mi amor', 'partner', 'partner-password', 'America/Bogota');
        $this->base = '/'.config('album.path');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    protected function as(array $user): static
    {
        // Fresh instances so the per-request store memo and auth don't leak between "requests".
        $this->app->forgetScopedInstances();

        $fresh = app(Users::class)->find($user['id']) ?? $user;

        return $this->withSession(['album.user' => $user['id'], 'album.pw' => Auth::fingerprint($fresh), 'album.active_at' => now()->getTimestamp()]);
    }

    protected function api(string $path): string
    {
        return $this->base.'/api'.$path;
    }

    protected static function jpegBytes(int $w = 60, int $h = 40): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 80, 90));
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    /** A JPEG with an APP1/Exif segment carrying a fake GPS marker string. */
    protected static function jpegWithExif(): UploadedFile
    {
        $jpeg = self::jpegBytes();
        $payload = "Exif\0\0GPSINFO-SECRET-48.8584N-2.2945E";
        $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
        $path = tempnam(sys_get_temp_dir(), 'exif');
        file_put_contents($path, substr($jpeg, 0, 2).$segment.substr($jpeg, 2));

        return new UploadedFile($path, 'IMG_0001.jpg', 'image/jpeg', null, true);
    }
}
