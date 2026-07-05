<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Content\PersistContentChange;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function __construct(private readonly PersistContentChange $persist)
    {
    }

    public function show(): JsonResponse
    {
        return response()->json($this->serialize(Profile::firstOrFail()));
    }

    public function update(ProfileRequest $request): JsonResponse
    {
        $data = $request->validated();

        $profile = $this->persist->run('Updated profile', function () use ($data): Profile {
            $profile = Profile::firstOrFail();
            $profile->fill(collect($data)->except(['bio', 'roles'])->all());
            $profile->setTranslations('bio', $data['bio']);
            $profile->setTranslations('roles', $data['roles']);
            $profile->save();

            return $profile;
        });

        return response()->json($this->serialize($profile));
    }

    private function serialize(Profile $profile): array
    {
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
        ];
    }
}
