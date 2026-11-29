<?php

namespace App\Album;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Session login for the two album accounts (kept apart from Laravel's own auth). */
final class Auth
{
    private const KEY = 'album.user';

    private ?array $user = null;

    private bool $resolved = false;

    public function __construct(private readonly Users $users, private readonly Request $request) {}

    public function user(): ?array
    {
        if (! $this->resolved) {
            $this->user = $this->users->find($this->request->session()->get(self::KEY));
            $this->resolved = true;
        }

        return $this->user;
    }

    public function id(): ?string
    {
        return $this->user()['id'] ?? null;
    }

    public function attempt(string $email, string $password): ?array
    {
        $user = $this->users->findByEmail($email);

        // Hash even when the email is unknown, so timing doesn't reveal which emails exist.
        $hash = (string) ($user['password_hash'] ?? '$2y$12$'.str_repeat('a', 53));
        $valid = Hash::check($password, $hash);

        return $user !== null && $valid ? $user : null;
    }

    public function login(array $user): void
    {
        $this->request->session()->regenerate();
        $this->request->session()->put(self::KEY, $user['id']);
        $this->user = $user;
        $this->resolved = true;
    }

    public function logout(): void
    {
        $this->request->session()->forget('album');
        $this->request->session()->regenerate();
        $this->user = null;
    }
}
