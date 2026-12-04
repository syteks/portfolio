<?php

namespace App\Album\Console;

use App\Album\Content\Photos;
use App\Album\Content\Settings;
use App\Album\Store\AlbumStore;
use App\Album\Timeline;
use App\Album\Users;
use Illuminate\Console\Command;

/** Mock content for every feature, tagged so --clear removes only what it made. */
final class DemoCommand extends Command
{
    protected $signature = 'album:demo {--clear : Remove only the demo content}';

    protected $description = 'Fill the album with mock photos, letters and activities';

    private const COLLECTIONS = ['letters', 'coupons', 'bucket', 'quiz', 'questions'];

    private const OWNER_NOTE = "Dear you,\n\nThis is where **my** letter for this year goes. The moments I remember most, the little things.\n\nAlways, me ♥";

    private const PARTNER_NOTE = "Mi amor,\n\nAnd this is where *her* note goes — she can write it from her account. 💛";

    private const PALETTES = [
        [[247, 205, 198], [196, 112, 128]],
        [[205, 228, 220], [86, 140, 124]],
        [[250, 228, 176], [214, 140, 92]],
        [[208, 222, 243], [110, 128, 190]],
        [[236, 214, 240], [150, 104, 170]],
        [[255, 236, 222], [232, 150, 140]],
    ];

    private const ALBUMS = [
        ['The year it all started', 'Nervous texts, long calls, and the first time I saw you in person.',
            ['Our first video call ☕', 'You laughed so hard here', 'The view we found by accident', 'Rainy day, best day', 'Your favourite place']],
        ['Learning each other', 'Flights, airports, inside jokes and too many photos of food.',
            ['Airport hug ✈️', 'Arepas for breakfast', 'You, being cute', 'The tiny café', 'Got lost, didn\'t care', 'Late-night pancakes']],
        ['Closer every day', 'Different cities, same sky.',
            ['Snow! ❄', 'Holiday lights', 'You in that sweater', 'Us, always', 'Christmas market 🎄']],
    ];

    public function handle(AlbumStore $store, Users $users, Photos $photos, Settings $settings, Timeline $timeline): int
    {
        if ($this->option('clear')) {
            return $this->clear($store, $photos);
        }

        $owner = collect($users->all())->firstWhere('role', 'owner');
        $partner = collect($users->all())->firstWhere('role', 'partner');

        if (! $owner || ! $partner) {
            $this->error('Create both accounts first with album:user (one --role=owner, one --role=partner).');

            return self::FAILURE;
        }

        if (! (gd_info()['JPEG Support'] ?? false)) {
            $this->error('GD has no JPEG support in this PHP build; rebuild the image.');

            return self::FAILURE;
        }

        if (($settings->all()['intro'] ?? '') === '') {
            $settings->update(['intro' => "My love,\n\nI made this little place just for us. Send me a heart whenever you think of me, "
                ."answer today's question, and open a letter whenever you need one. ♥"]);
        }

        $now = now()->toIso8601ZuluString();
        $id = fn () => bin2hex(random_bytes(8));

        for ($n = 1; $n <= max(1, $timeline->current()); $n++) {
            [$title, $subtitle, $captions] = self::ALBUMS[($n - 1) % count(self::ALBUMS)];
            $store->put('albums', (string) $n, [
                'title' => $title,
                'subtitle' => $subtitle,
                'demo' => true,
                "notes.{$owner['id']}" => self::OWNER_NOTE,
                "notes.{$partner['id']}" => self::PARTNER_NOTE,
            ]);

            foreach ($captions as $i => $caption) {
                $tmp = tempnam(sys_get_temp_dir(), 'demo');
                $portrait = ($i + $n) % 3 === 1;
                $this->drawPhoto($tmp, $portrait ? 900 : 1200, $portrait ? 1200 : 900, self::PALETTES[($i + $n * 2) % count(self::PALETTES)], $i * 7 + $n);
                $photos->add((string) $n, $tmp, $i % 2 ? $partner['id'] : $owner['id'], $caption, null, "demo:$n-$i");
                @unlink($tmp);
            }
        }

        $trip = 'c_'.bin2hex(random_bytes(6));
        $store->put('albums', $trip, ['title' => 'Cartagena trip', 'emoji' => '✈️', 'subtitle' => 'Sun, salt and the walled city.',
            'date' => now()->subMonths(4)->toDateString(), 'created_by' => $partner['id'], 'created_at' => $now, 'demo' => true]);
        foreach (['Ciudad amurallada 🏰', 'Sunset at Café del Mar', 'Too much mango'] as $i => $caption) {
            $tmp = tempnam(sys_get_temp_dir(), 'demo');
            $this->drawPhoto($tmp, 1200, 900, self::PALETTES[(4 + $i) % count(self::PALETTES)], 90 + $i);
            $photos->add($trip, $tmp, $partner['id'], $caption, null, "demo:trip-$i");
            @unlink($tmp);
        }

        $christmas = now()->month === 12 && now()->day > 25 ? now()->addYear()->year : now()->year;
        $letters = [
            [$owner, $partner, 'Open when you miss me', "Close your eyes for a second. I'm thinking about you right now too, I promise.\n\nSend me a heart ♥", null],
            [$owner, $partner, "Open when you can't sleep", 'Put on our song, breathe slowly, and imagine I am there telling you about my day until you fall asleep.', null],
            [$owner, $partner, 'Open when you had a bad day', "You are so much stronger than you think. Tomorrow is new, and I'm proud of you. Always.", null],
            [$owner, $partner, 'Open on Christmas morning', "Feliz Navidad, mi amor 🎄\n\nThis letter waited until today on purpose.", "$christmas-12-25"],
            [$partner, $owner, 'Open when you are stressed at work', "Breathe. You've got this, and I'm right here cheering for you. 💪", null],
        ];
        foreach ($letters as [$from, $to, $title, $body, $unlocks]) {
            $store->put('letters', $id(), ['from' => $from['id'], 'to' => $to['id'], 'title' => $title, 'body' => $body,
                'unlocks_on' => $unlocks, 'created_at' => $now, 'updated_at' => $now, 'demo' => true]);
        }

        $coupons = [
            [$owner, $partner, '🎬', 'Movie night, your pick', 'Any movie, no complaints from me. Popcorn included.'],
            [$owner, $partner, '🥞', 'Breakfast in bed', 'Redeemable the next time we are together.'],
            [$owner, $partner, '💆', 'One long massage', 'No time limit. Seriously.'],
            [$partner, $owner, '🍳', 'I cook your favourite dish', 'Colombian style, of course.'],
        ];
        foreach ($coupons as [$from, $to, $emoji, $title, $description]) {
            $store->put('coupons', $id(), ['from' => $from['id'], 'to' => $to['id'], 'emoji' => $emoji, 'title' => $title,
                'description' => $description, 'created_at' => $now, 'demo' => true]);
        }

        foreach (['See the coffee farms in Salento ☕', 'Ice skating in winter ⛸', 'Watch the sunrise together', 'Cook a three-course dinner over video call', 'Visit Cartagena'] as $i => $title) {
            $store->put('bucket', $id(), ['title' => $title, 'added_by' => ($i % 2 ? $partner : $owner)['id'], 'created_at' => $now, 'demo' => true]
                + ($i === 3 ? ['done_at' => $now, 'done_by' => $owner['id'], 'note' => 'Pasta was a disaster, dessert was perfect.'] : []));
        }

        $quiz = [
            [$owner, 'What is my favourite food?', ['Pizza', 'Sushi', 'Sarmale', 'Tacos'], 2],
            [$owner, 'Where would I travel first?', ['Japan', 'Iceland', 'Peru', 'Italy'], 0],
            [$partner, 'What is my comfort movie?', ['Mamma Mia!', 'Coco', 'Titanic', 'Encanto'], 1],
            [$partner, 'What do I order at a café?', ['Tinto', 'Cappuccino', 'Hot chocolate', 'Tea'], 0],
        ];
        foreach ($quiz as [$about, $question, $options, $correct]) {
            $store->put('quiz', $id(), ['about' => $about['id'], 'question' => $question, 'options' => $options,
                'correct' => $correct, 'created_at' => $now, 'demo' => true]);
        }

        $store->put('questions', $id(), ['text' => 'What was the first song you ever sent me?', 'by' => $owner['id'], 'created_at' => $now, 'demo' => true]);
        $store->increment('state', 'live', 'version');

        $this->info('Demo content ready. Remove it with: php artisan album:demo --clear');

        return self::SUCCESS;
    }

    private function clear(AlbumStore $store, Photos $photos): int
    {
        $removed = 0;

        foreach ($photos->all() as $photo) {
            if (str_starts_with((string) ($photo['source'] ?? ''), 'demo:')) {
                $photos->delete($photo['id']);
                $removed++;
            }
        }

        // Albums may have real edits on top of the demo, so only undo the demo's own values.
        $demoTexts = [self::OWNER_NOTE, self::PARTNER_NOTE, ...array_column(self::ALBUMS, 0), ...array_column(self::ALBUMS, 1)];
        foreach ($store->list('albums') as $n => $doc) {
            if (($doc['demo'] ?? false) !== true) {
                continue;
            }
            if (str_starts_with((string) $n, 'c_')) {
                $store->delete('albums', (string) $n);
                $removed++;

                continue;
            }
            $reset = ['demo' => null];
            foreach (['title', 'subtitle'] as $field) {
                if (in_array($doc[$field] ?? null, $demoTexts, true)) {
                    $reset[$field] = null;
                }
            }
            foreach ((array) ($doc['notes'] ?? []) as $uid => $note) {
                if (in_array($note, $demoTexts, true)) {
                    $reset["notes.$uid"] = null;
                }
            }
            $store->put('albums', (string) $n, $reset);
            $removed++;
        }

        foreach (self::COLLECTIONS as $collection) {
            foreach ($store->list($collection) as $docId => $doc) {
                if (($doc['demo'] ?? false) === true) {
                    $store->delete($collection, (string) $docId);
                    $removed++;
                }
            }
        }

        $store->increment('state', 'live', 'version');
        $this->info("Removed $removed demo items. Your own content was left untouched.");

        return self::SUCCESS;
    }

    /** @param array{0: array{int,int,int}, 1: array{int,int,int}} $palette */
    private function drawPhoto(string $path, int $width, int $height, array $palette, int $seed): void
    {
        mt_srand($seed + 1);
        $image = imagecreatetruecolor($width, $height);
        [$top, $bottom] = $palette;

        for ($y = 0; $y < $height; $y++) {
            $t = $y / $height;
            imageline($image, 0, $y, $width, $y, imagecolorallocate($image, ...array_map(fn ($a, $b) => (int) ($a + ($b - $a) * $t), $top, $bottom)));
        }

        for ($i = 0; $i < 28; $i++) {
            $size = mt_rand(30, 160);
            imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), $size, $size, imagecolorallocatealpha($image, 255, 255, 255, mt_rand(88, 115)));
        }

        $points = [];
        $scale = min($width, $height) / 48;
        for ($t = 0; $t < 2 * M_PI; $t += 0.05) {
            $points[] = (int) ($width / 2 + 16 * sin($t) ** 3 * $scale);
            $points[] = (int) ($height / 2 - (13 * cos($t) - 5 * cos(2 * $t) - 2 * cos(3 * $t) - cos(4 * $t)) * $scale);
        }
        imagefilledpolygon($image, $points, imagecolorallocatealpha($image, 255, 255, 255, 40));

        imagejpeg($image, $path, 85);
    }
}
