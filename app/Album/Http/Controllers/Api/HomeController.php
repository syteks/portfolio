<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Albums;
use App\Album\Content\Board;
use App\Album\Content\Bucket;
use App\Album\Content\Calendar;
use App\Album\Content\Coupons;
use App\Album\Content\Daily;
use App\Album\Content\HelpList;
use App\Album\Content\Letters;
use App\Album\Content\Live;
use App\Album\Content\Markdown;
use App\Album\Content\Quiz;
use App\Album\Content\Settings;
use App\Album\Occasions;
use App\Album\Store\AlbumStore;
use App\Album\Store\CachedStore;
use App\Album\Timeline;
use App\Album\Users;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class HomeController extends ApiController
{
    public function home(Settings $settings, Albums $albums, Letters $letters, Daily $daily, Coupons $coupons, Bucket $bucket, Quiz $quiz, Board $board, Calendar $calendar, HelpList $help, Timeline $timeline, Occasions $occasions): JsonResponse
    {
        // One parallel round to Firestore instead of a dozen sequential reads.
        $store = app(AlbumStore::class);
        if ($store instanceof CachedStore) {
            $store->warm(['users', 'settings', 'state', 'albums', 'photos', 'letters', 'coupons', 'bucket', 'quiz', 'quiz_answers', 'questions', 'board', 'board_questions', 'calendar', 'help']);
        }

        $me = $this->me();
        $other = $this->other();
        $all = $settings->all();
        $myCoupons = $coupons->forUser($me['id']);
        $items = $bucket->all();
        $today = $daily->forUser($me['id'], $other['id'] ?? null);

        return response()->json([
            'me' => Users::public($me),
            'other' => Users::public($other),
            'settings' => $all + ['intro_html' => Markdown::render($all['intro'])],
            'occasion' => $occasions->for($me),
            'current_album' => $timeline->current(),
            'albums' => $albums->summaries(),
            'letters' => $letters->inbox($me['id']),
            'live' => $this->liveState()->state(),
            'activities' => [
                'daily' => ['question' => $today['question'], 'answered' => $today['mine'] !== null, 'they_answered' => $today['they_answered']],
                'coupons' => count(array_filter($myCoupons['received'], fn ($c) => empty($c['redeemed_at']))),
                'bucket' => ['done' => count(array_filter($items, fn ($i) => ! empty($i['done_at']))), 'total' => count($items)],
                'quiz' => count($quiz->forUser($me['id'])['play']),
                'board' => $board->isMyTurn($me['id']),
                'calendar' => $calendar->upcoming(CarbonImmutable::now(Users::timezone($me['timezone'] ?? null))->startOfDay(), 1)[0] ?? null,
                'help' => count(array_filter($help->open(), fn ($i) => ($i['by'] ?? null) !== $me['id'] && empty($i['helper']))),
            ],
        ]);
    }

    public function live(): JsonResponse
    {
        return response()->json($this->liveState()->state());
    }

    /** Poll + heartbeat in one request. */
    public function touch(Request $request): JsonResponse
    {
        $where = $request->input('where');
        $this->liveState()->touch($this->me()['id'], is_string($where) ? $where : 'home');

        return response()->json($this->liveState()->state());
    }

    public function leave(): JsonResponse
    {
        $this->liveState()->leave($this->me()['id']);

        return response()->json(['ok' => true]);
    }

    public function mood(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mood' => ['nullable', 'string', Rule::in(Live::MOODS)],
            'note' => ['nullable', 'string', 'max:80'],
        ]);

        $mood = $data['mood'] ?? null;
        $this->liveState()->setMood($this->me()['id'], $mood, $mood ? (trim((string) ($data['note'] ?? '')) ?: null) : null);

        return response()->json($this->liveState()->state());
    }

    public function heart(): JsonResponse
    {
        $this->liveState()->heart($this->me()['id']);

        return response()->json($this->liveState()->state());
    }

    public function countdown(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'label' => ['nullable', 'string', 'max:80'],
        ]);

        $date = self::cleanDate($data['date'] ?? null);
        $this->liveState()->setCountdown($date, $date ? ($data['label'] ?? null) : null, $this->me()['id']);

        return response()->json($this->liveState()->state());
    }

    public function markdown(Request $request): JsonResponse
    {
        $data = $request->validate(['text' => ['nullable', 'string', 'max:20000']]);

        return response()->json(['html' => Markdown::render($data['text'] ?? '')]);
    }
}
