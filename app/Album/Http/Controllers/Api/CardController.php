<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\AlbumFiles;
use App\Album\Content\Cards;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** One Christmas postcard per year (a photo of us + a greeting): whoever creates it is that year's maker. */
final class CardController extends ApiController
{
    public function index(Cards $cards): JsonResponse
    {
        return response()->json([
            'current_year' => $cards->currentYear(),
            'years' => $cards->forUser($this->me()['id']),
        ]);
    }

    public function update(Request $request, Cards $cards, int $year): JsonResponse
    {
        abort_unless($cards->allowedYear($year), 422, 'Cards go from the year we got together up to this year.');
        $this->ownOrNew($cards, $year);

        $data = $request->validate([
            'design' => ['required', Rule::in(Cards::DESIGNS)],
            'format' => ['required', Rule::in(Cards::FORMATS)],
            'title' => ['nullable', 'string', 'max:60'],
            'subtitle' => ['nullable', 'string', 'max:80'],
            'signature' => ['nullable', 'string', 'max:80'],
        ]);

        $cards->save($year, $this->me()['id'], array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data));
        $this->changed();

        return $this->index($cards);
    }

    public function destroy(Cards $cards, int $year): JsonResponse
    {
        abort_if($cards->find($year) === null, 404);
        $this->ownOrNew($cards, $year);

        $cards->delete($year);
        $this->changed();

        return $this->index($cards);
    }

    public function photo(Request $request, Cards $cards, int $year): JsonResponse
    {
        abort_if($cards->find($year) === null, 404);
        $this->ownOrNew($cards, $year);

        $data = $request->validate(['photo' => ['required', 'file', 'max:20480', 'mimetypes:image/jpeg,image/png,image/webp,image/gif']]);

        abort_unless($cards->setPhoto($year, $data['photo']->getRealPath()), 422, 'That file could not be read as a photo.');
        $this->changed();

        return $this->index($cards);
    }

    public function removePhoto(Cards $cards, int $year): JsonResponse
    {
        abort_if($cards->find($year) === null, 404);
        $this->ownOrNew($cards, $year);

        $cards->removePhoto($year);
        $this->changed();

        return $this->index($cards);
    }

    /** The card's photo (both of us can see it). */
    public function image(Request $request, Cards $cards, AlbumFiles $files, int $year): BinaryFileResponse
    {
        $card = $cards->find($year);

        abort_if($card === null || empty($card['photo']), 404);

        $path = $request->boolean('thumb') ? $files->thumbnail($card['photo']) : $files->absolute($card['photo']);

        abort_if($path === null, 404);

        $response = new BinaryFileResponse($path, 200, [], false);
        $response->setPrivate();
        $response->setMaxAge(3600);

        return $response;
    }

    /** A year's card belongs to whoever made it; an empty year can be claimed by either of us. */
    private function ownOrNew(Cards $cards, int $year): void
    {
        $card = $cards->find($year);

        abort_if($card !== null && ($card['by'] ?? null) !== $this->me()['id'], 403, 'This year\'s card is being made by the other person ♥');
    }
}
