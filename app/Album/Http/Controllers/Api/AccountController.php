<?php

namespace App\Album\Http\Controllers\Api;

use App\Album\Auth;
use App\Album\Content\Settings;
use App\Album\Users;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

final class AccountController extends ApiController
{
    public function update(Request $request): JsonResponse
    {
        $this->accounts()->updateProfile($this->me()['id'], $this->profileRules($request));
        $this->changed();

        return response()->json(Users::public($this->accounts()->find($this->me()['id'])));
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)],
        ]);

        abort_unless(Hash::check($data['current'], (string) ($this->me()['password_hash'] ?? '')), 422, 'Your current password is not right.');

        $this->accounts()->setPassword($this->me()['id'], $data['password']);
        // New fingerprint keeps this session; every other one is logged out.
        app(Auth::class)->login($this->accounts()->find($this->me()['id']));

        return response()->json(['ok' => true]);
    }

    public function settings(Request $request, Settings $settings): JsonResponse
    {
        $data = $request->validate([
            'greeting' => ['sometimes', 'string', 'max:120'],
            'title' => ['sometimes', 'string', 'max:120'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:300'],
            'signature' => ['sometimes', 'nullable', 'string', 'max:120'],
            'ending' => ['sometimes', 'nullable', 'string', 'max:200'],
            'intro' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'together_since' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        $settings->update($data);
        $this->changed();

        return response()->json($settings->all());
    }

    public function users(): JsonResponse
    {
        return response()->json(['users' => array_values(array_map([Users::class, 'public'], $this->accounts()->all()))]);
    }

    /** The owner can fix the partner's profile or reset their password. */
    public function updateUser(Request $request, string $user): JsonResponse
    {
        abort_if($this->accounts()->find($user) === null, 404);

        $profile = $this->profileRules($request);
        $data = $request->validate(['password' => ['sometimes', 'nullable', 'string', Password::min(10)]]);

        $this->accounts()->updateProfile($user, $profile);

        if (! empty($data['password'])) {
            $this->accounts()->setPassword($user, $data['password']);

            if ($user === $this->me()['id']) {
                app(Auth::class)->login($this->accounts()->find($user));
            }
        }

        $this->changed();

        return response()->json(Users::public($this->accounts()->find($user)));
    }

    private function profileRules(Request $request): array
    {
        return $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'timezone' => ['sometimes', 'timezone:all'],
            'city' => ['sometimes', 'nullable', 'string', 'max:60'],
            'flag' => ['sometimes', 'nullable', 'string', 'regex:/^[\x{1F1E6}-\x{1F1FF}]{2}$/u'],
            'birthday' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
        ]);
    }
}
