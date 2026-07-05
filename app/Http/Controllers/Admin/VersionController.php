<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Content\RestoreContentVersion;
use App\Http\Controllers\Controller;
use App\Models\ContentVersion;
use Illuminate\Http\JsonResponse;

class VersionController extends Controller
{
    public function index(): JsonResponse
    {
        $versions = ContentVersion::with('causer')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (ContentVersion $version) => [
                'id' => $version->id,
                'note' => $version->note,
                'causer' => $version->causer?->name,
                'created_at' => $version->created_at?->toIso8601String(),
            ]);

        return response()->json($versions);
    }

    public function restore(ContentVersion $version, RestoreContentVersion $restore): JsonResponse
    {
        $restore->run($version);

        return response()->json(null, 204);
    }
}
