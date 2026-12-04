<?php

namespace App\Album\Http\Controllers;

use App\Album\Auth;
use App\Album\Occasions;
use App\Album\Permissions;
use App\Album\Users;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The lock page, login/logout, and the shell that boots the private Vue app. */
final class AppController
{
    public function show(Request $request, Users $users, Occasions $occasions, ?string $view = null): View
    {
        $user = app(Auth::class)->user();

        if ($user === null) {
            if ($view) {
                $request->session()->put('album.intended', $view);
            }

            return view('album.lock');
        }

        app(Auth::class)->touch();

        $manifest = $this->manifest();

        return view('album.app', [
            'entry' => $manifest['resources/album/src/main.js'] ?? null,
            'boot' => [
                'base' => '/'.config('album.path'),
                'csrf' => csrf_token(),
                'idleMinutes' => config('album.idle_minutes'),
                'me' => Users::public($user),
                'other' => Users::public($users->other($user)),
                'isOwner' => Permissions::isOwner($user),
                'justUnlocked' => $request->session()->get('album.just_unlocked') === true,
                'occasion' => $occasions->for($user),
            ],
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $user = is_string($email) && is_string($password) && strlen($email) <= 200 && strlen($password) <= 200
            ? app(Auth::class)->attempt($email, $password)
            : null;

        if ($user === null) {
            return redirect()->route('album.show')->withErrors(['password' => 'Not quite, try again ♥'])->withInput($request->only('email'));
        }

        $intended = $request->session()->pull('album.intended');
        app(Auth::class)->login($user);
        $request->session()->flash('album.just_unlocked', true);

        return redirect()->route('album.show', is_string($intended) && preg_match('#^[A-Za-z0-9/_-]{1,100}$#', $intended) ? ['view' => $intended] : []);
    }

    public function logout(): RedirectResponse
    {
        app(Auth::class)->logout();

        return redirect()->route('album.show');
    }

    /** @return array<string, array<string, mixed>> */
    private function manifest(): array
    {
        $path = resource_path('album/dist/.vite/manifest.json');

        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }
}
