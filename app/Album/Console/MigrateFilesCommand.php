<?php

namespace App\Album\Console;

use App\Album\AlbumFiles;
use App\Album\Content\Albums;
use App\Album\Content\Letters;
use App\Album\Content\Photos;
use App\Album\Content\Settings;
use App\Album\Users;
use Illuminate\Console\Command;

/**
 * One-time move of the old file layout (meta.json, intro.md, year-N/{meta.json,letter.md,*.jpg},
 * open-when/*.md) into the store. Safe to re-run: photos and letters already moved are skipped.
 */
final class MigrateFilesCommand extends Command
{
    protected $signature = 'album:migrate-files {--keep : Keep the original photo files}';

    protected $description = 'Move file-based album content into the store';

    public function handle(AlbumFiles $files, Users $users, Settings $settings, Albums $albums, Photos $photos, Letters $letters): int
    {
        $owner = collect($users->all())->firstWhere('role', 'owner');
        $partner = collect($users->all())->firstWhere('role', 'partner');

        if (! $owner || ! $partner) {
            $this->error('Create both accounts first: php artisan album:user you@… --role=owner, then her email with --role=partner.');

            return self::FAILURE;
        }

        $root = $files->root();
        $counts = ['photos' => 0, 'letters' => 0, 'albums' => 0];

        $meta = $this->json("$root/meta.json");
        $intro = is_file("$root/intro.md") ? (string) file_get_contents("$root/intro.md") : null;
        $settings->update(array_filter(array_intersect_key($meta, Settings::DEFAULTS) + ['intro' => $intro]));

        foreach (glob("$root/year-*", GLOB_ONLYDIR) ?: [] as $dir) {
            if (! preg_match('/^year-([1-9][0-9]{0,2})$/', basename($dir), $m)) {
                continue;
            }

            $n = $m[1];
            $yearMeta = $this->json("$dir/meta.json");
            $captions = (array) ($yearMeta['captions'] ?? []);
            $albums->update($n, array_filter(['title' => $yearMeta['title'] ?? null, 'subtitle' => $yearMeta['subtitle'] ?? null]));

            if (is_file("$dir/letter.md") && empty($albums->meta($n)['notes'][$owner['id']])) {
                $albums->setNote($n, $owner['id'], (string) file_get_contents("$dir/letter.md"));
            }

            foreach (scandir($dir) ?: [] as $file) {
                if ($file[0] === '.' || ! preg_match('/\.(jpe?g|png|webp|gif)$/i', $file)) {
                    continue;
                }

                $source = 'file:'.basename($dir).'/'.$file;

                if ($photos->hasSource($source)) {
                    continue;
                }

                if ($photos->add($n, "$dir/$file", $owner['id'], $captions[$file] ?? null, null, $source)) {
                    $counts['photos']++;

                    if (! $this->option('keep')) {
                        @unlink("$dir/$file");
                    }
                }
            }

            $counts['albums']++;
        }

        $existingTitles = array_column($letters->outbox($owner['id']), 'title');

        foreach (glob("$root/open-when/*.md") ?: [] as $path) {
            $name = pathinfo($path, PATHINFO_FILENAME);
            $unlocksOn = preg_match('/^(\d{4}-\d{2}-\d{2})--/', $name, $m) ? $m[1] : null;
            $text = (string) file_get_contents($path);
            $title = preg_match('/^\s*#\s+(.+?)\s*(?:\R|$)/', $text, $h) ? $h[1] : ucfirst(str_replace('-', ' ', $name));
            $body = isset($h[0]) ? substr($text, strlen($h[0])) : $text;

            if (in_array($title, $existingTitles, true)) {
                continue;
            }

            $letters->save(null, $owner['id'], $partner['id'], $title, trim($body), $unlocksOn);
            $counts['letters']++;
        }

        $this->info("Moved {$counts['photos']} photos and {$counts['letters']} letters across {$counts['albums']} albums.");

        return self::SUCCESS;
    }

    private function json(string $path): array
    {
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }
}
