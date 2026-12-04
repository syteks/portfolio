<?php

namespace App\Album;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Session login for the two album accounts (kept apart from Laravel's own auth). */
final class Auth
{
    private const KEY = 'album.user';

    /** Fingerprint of the password hash at login; a password change ends every older session. */
    private const PASSWORD_KEY = 'album.pw';

    /** Unix time of the last real activity; older than album.idle_minutes means locked. */
    private const ACTIVE_KEY = 'album.active_at';

    private ?array $user = null;

    private bool $resolved = false;

    public function __construct(private readonly Users $users, private readonly Request $request) {}

    public function user(): ?array
    {
        if (! $this->resolved) {
            $session = $this->request->session();
            $user = $this->users->find($session->get(self::KEY));
            $valid = $user !== null && hash_equals(self::fingerprint($user), (string) $session->get(self::PASSWORD_KEY));

            if ($valid && $this->idleTooLong()) {
                $session->forget('album');
                $valid = false;
            }

            $this->user = $valid ? $user : null;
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
        $this->request->session()->put(self::PASSWORD_KEY, self::fingerprint($user));
        $this->touch();
        $this->user = $user;
        $this->resolved = true;
    }

    /** Marks real activity now. */
    public function touch(): void
    {
        $this->request->session()->put(self::ACTIVE_KEY, now()->getTimestamp());
    }

    private function idleTooLong(): bool
    {
        $last = $this->request->session()->get(self::ACTIVE_KEY);

        return ! is_int($last) || now()->getTimestamp() - $last > config('album.idle_minutes') * 60;
    }

    public static function fingerprint(array $user): string
    {
        return hash('sha256', (string) ($user['password_hash'] ?? ''));
    }

    public function logout(): void
    {
        $this->request->session()->forget('album');
        $this->request->session()->regenerate();
        $this->user = null;
    }
}
