<?php

namespace App\Album\Console;

use App\Album\AlbumFiles;
use App\Album\Store\AlbumStore;
use Illuminate\Console\Command;
use Throwable;

/**
 * Proves a deployment works: risky settings, a write/read/delete round trip on the store
 * (Firestore in production), a real photo + thumbnail written to the album volume (the
 * bucket), and that every photo the store knows about exists on that volume.
 */
final class CheckCommand extends Command
{
    protected $signature = 'album:check {--keep : Leave the probe photo in the bucket so you can look at it}';

    protected $description = 'Check the album configuration, store and photo storage';

    private bool $failed = false;

    public function handle(AlbumStore $store, AlbumFiles $files): int
    {
        $this->settings();
        $this->store($store);
        $this->photos($files);
        $this->references($store, $files);

        $this->newLine();
        $this->failed ? $this->error('Some checks failed.') : $this->info('Everything looks good ♥');

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function settings(): void
    {
        $this->line('<comment>Settings</comment>');
        $production = app()->isProduction();
        $driver = (string) config('album.store.driver');

        $this->row('APP_ENV', (string) config('app.env'), true);
        $this->row('APP_DEBUG off', config('app.debug') ? 'on' : 'off', ! ($production && config('app.debug')));
        $this->row('APP_KEY set', config('app.key') ? 'yes' : 'no', (bool) config('app.key'));
        $this->row('ALBUM_PATH valid', preg_match('/^[A-Za-z0-9_-]{12,64}$/', (string) config('album.path')) ? 'yes' : 'no (12–64 of A-Z a-z 0-9 _ -)', (bool) preg_match('/^[A-Za-z0-9_-]{12,64}$/', (string) config('album.path')));
        $this->row('ALBUM_STORE', $driver, ! $production || $driver === 'firestore');
        if ($driver === 'firestore') {
            $this->row('Firestore', config('album.store.firestore.project').' / '.config('album.store.firestore.database').' / prefix '.config('album.store.firestore.prefix'), (bool) config('album.store.firestore.project'));
        }
        $this->row('ALBUM_STORAGE_PATH', (string) config('album.storage_path'), true);
        $this->row('ALBUM_IDLE_MINUTES', (string) config('album.idle_minutes'), config('album.idle_minutes') > 0);

        // Cloud Run: instances are replaceable and several may run, so nothing may live in the container.
        $session = (string) config('session.driver');
        $this->row('SESSION_DRIVER', $session, ! $production || $session === 'cookie');
        $this->row('SESSION_SECURE_COOKIE', config('session.secure') ? 'on' : 'off', ! $production || (bool) config('session.secure'));
        $cache = (string) config('cache.default');
        $this->row('CACHE_STORE', $cache, ! $production || in_array($cache, ['file', 'array'], true));
    }

    private function store(AlbumStore $store): void
    {
        $this->newLine();
        $this->line('<comment>Store ('.config('album.store.driver').')</comment>');

        try {
            $value = bin2hex(random_bytes(6));
            $store->put('checks', 'probe', ['value' => $value, 'at' => now()->toIso8601ZuluString()]);
            $this->row('write', 'ok', true);
            $read = $store->get('checks', 'probe');
            $this->row('read back', ($read['value'] ?? null) === $value ? 'ok' : 'got '.json_encode($read), ($read['value'] ?? null) === $value);
            $store->delete('checks', 'probe');
            $this->row('delete', $store->get('checks', 'probe') === null ? 'ok' : 'still there', $store->get('checks', 'probe') === null);
            $this->row('users', (string) count($store->list('users')), count($store->list('users')) > 0);
        } catch (Throwable $e) {
            $this->row('round trip', $e->getMessage(), false);
        }
    }

    private function photos(AlbumFiles $files): void
    {
        $this->newLine();
        $this->line('<comment>Photo storage ('.$files->root().')</comment>');

        $root = $files->root();
        $this->row('volume', is_dir($root) ? (is_writable($root) ? 'writable' : 'NOT writable') : 'missing', is_dir($root) && is_writable($root));
        if (! is_dir($root) || ! is_writable($root)) {
            return;
        }

        $source = tempnam(sys_get_temp_dir(), 'probe');
        $image = imagecreatetruecolor(1200, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 66, 77));
        imagestring($image, 5, 40, 40, 'album:check '.now()->toDateTimeString(), imagecolorallocate($image, 255, 255, 255));
        imagejpeg($image, $source, 85);

        $relative = 'checks/probe-'.now()->format('Ymd-His').'.jpg';

        try {
            try {
                $stored = $files->store($source, $relative);
            } catch (Throwable $e) {
                $this->row('write photo', $e->getMessage(), false);

                return;
            }
            $this->row('write photo', $stored ? $relative : 'failed', $stored);
            $size = $stored ? $files->dimensions($relative) : null;
            $this->row('read photo', $size ? "{$size[0]}×{$size[1]}" : 'failed', $size !== null);
            $thumb = $stored ? $files->thumbnail($relative) : null;
            $this->row('thumbnail', $thumb ? basename(dirname($thumb)).'/'.basename($thumb) : 'failed', $thumb !== null);

            if ($this->option('keep')) {
                $this->row('kept', "{$relative} (delete it from the bucket when done)", true);
            } else {
                $files->delete($relative);
                $this->row('cleanup', $files->absolute($relative) === null ? 'ok' : 'still there', $files->absolute($relative) === null);
            }
        } finally {
            @unlink($source);
        }
    }

    /** Every photo/card/bucket file the store points at must exist on the volume. */
    private function references(AlbumStore $store, AlbumFiles $files): void
    {
        $this->newLine();
        $this->line('<comment>Photos referenced by the store</comment>');

        try {
            $refs = [];
            foreach ($store->list('photos') as $id => $p) {
                $refs["photo {$id}"] = $p['file'] ?? '';
            }
            foreach (['bucket', 'cards'] as $collection) {
                foreach ($store->list($collection) as $id => $doc) {
                    if (! empty($doc['photo'])) {
                        $refs["{$collection} {$id}"] = $doc['photo'];
                    }
                }
            }

            $missing = array_filter($refs, fn (string $file) => $files->absolute($file) === null);
            $this->row('found', count($refs) - count($missing).' of '.count($refs), $missing === []);
            foreach (array_slice($missing, 0, 10, true) as $what => $file) {
                $this->line("    missing: {$what} → ".($file !== '' ? $file : '(no file)'));
            }
        } catch (Throwable $e) {
            $this->row('scan', $e->getMessage(), false);
        }
    }

    private function row(string $label, string $value, bool $ok): void
    {
        $this->failed = $this->failed || ! $ok;
        $this->line(sprintf('  %s %-22s %s', $ok ? '<info>✓</info>' : '<error>✗</error>', $label, $value));
    }
}
