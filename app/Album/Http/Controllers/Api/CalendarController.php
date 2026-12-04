<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Content\Calendar;
use App\Album\Permissions;
use App\Album\Users;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CalendarController extends ApiController
{
    /** ?month=YYYY-MM: that month plus the days its 6-week grid shows from the months around it. */
    public function index(Request $request, Calendar $calendar): JsonResponse
    {
        $month = $request->query('month');
        $tz = Users::timezone($this->me()['timezone'] ?? null);
        $first = is_string($month) && preg_match('/^(20\d\d|21\d\d)-(0[1-9]|1[0-2])$/', $month)
            ? CarbonImmutable::createFromFormat('!Y-m', $month, $tz)
            : CarbonImmutable::now($tz)->startOfMonth();

        $me = $this->me();
        $events = array_map(fn (array $e) => $e + [
            'can_edit' => ! $e['auto'] && Permissions::canEditCalendarEvent($me, $e),
        ], $calendar->between($first->subDays(7), $first->endOfMonth()->addDays(14)));

        return response()->json([
            'month' => $first->format('Y-m'),
            'events' => $events,
            'upcoming' => $calendar->upcoming(CarbonImmutable::now($tz)->startOfDay()),
        ]);
    }

    public function store(Request $request, Calendar $calendar): JsonResponse
    {
        $me = $this->me();
        $calendar->save(null, $me['id'], Users::timezone($me['timezone'] ?? null), $this->fields($request));
        $this->changed();

        return $this->index($request, $calendar)->setStatusCode(201);
    }

    public function update(Request $request, Calendar $calendar, string $event): JsonResponse
    {
        $found = $calendar->find($event);
        $me = $this->me();

        abort_if($found === null, 404);
        abort_unless(Permissions::canEditCalendarEvent($me, $found), 403);

        $calendar->save($event, $me['id'], Users::timezone($me['timezone'] ?? null), $this->fields($request));
        $this->changed();

        return $this->index($request, $calendar);
    }

    public function destroy(Request $request, Calendar $calendar, string $event): JsonResponse
    {
        $found = $calendar->find($event);

        abort_if($found === null, 404);
        abort_unless(Permissions::canEditCalendarEvent($this->me(), $found), 403);

        $calendar->delete($event);
        $this->changed();

        return $this->index($request, $calendar);
    }

    private function fields(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(Calendar::KINDS)],
            'date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date', 'before:2100-01-01'],
            'time' => ['nullable', 'date_format:H:i'],
            'repeat' => ['sometimes', Rule::in(Calendar::REPEATS)],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date', 'before:2100-01-01'],
            'important' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $end = $data['end'] ?? null;
        if ($end === $data['date']) {
            $end = null;
        }
        abort_if($end && CarbonImmutable::parse($data['date'])->diffInDays(CarbonImmutable::parse($end)) > Calendar::MAX_SPAN, 422, 'That is a very long trip! Keep it under '.Calendar::MAX_SPAN.' days.');

        return [
            'title' => trim($data['title']),
            'kind' => $data['kind'],
            'date' => $data['date'],
            'end' => $end,
            'time' => $data['time'] ?? null,
            'repeat' => $data['repeat'] ?? 'none',
            'until' => $data['until'] ?? null,
            'important' => (bool) ($data['important'] ?? false),
            'note' => isset($data['note']) ? (trim($data['note']) ?: null) : null,
        ];
    }
}
