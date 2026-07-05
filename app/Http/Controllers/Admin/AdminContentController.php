<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Content\ContentResourceRegistry;
use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfilePhoto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * Single bootstrap endpoint for the dashboard: returns every editable resource
 * (both locales) plus the profile, so the admin SPA loads all content in one
 * request and then edits sections independently.
 */
class AdminContentController extends Controller
{
    public function __construct(private readonly ContentResourceRegistry $registry)
    {
    }

    public function index(): JsonResponse
    {
        $resources = [];

        foreach ($this->registry->all() as $slug => $definition) {
            $resources[$slug] = $definition->query()->get()
                ->map(fn (Model $model) => $definition->serialize($model))
                ->all();
        }

        return response()->json([
            'profile' => $this->profile(),
            'resources' => $resources,
        ]);
    }

    private function profile(): array
    {
        $profile = Profile::firstOrFail();

        return [
            'name' => $profile->name,
            'handle' => $profile->handle,
            'host' => $profile->host,
            'avatar' => $profile->avatar,
            'email' => $profile->email,
            'location' => $profile->location,
            'timezone' => $profile->timezone,
            'experience_since' => $profile->experience_since,
            'avatar_interval' => $profile->avatar_interval,
            'bio' => $profile->getTranslations('bio'),
            'roles' => $profile->getTranslations('roles'),
            'avatars' => ProfilePhoto::orderBy('position')->get()
                ->map(fn (ProfilePhoto $photo) => ['id' => $photo->id, 'url' => $photo->url])
                ->all(),
        ];
    }
}
