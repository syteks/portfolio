<?php

namespace App\Album;

use App\Album\Store\AlbumStore;
use DateTimeZone;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Throwable;

/**
 * The two accounts. A user is ['id', 'email', 'name', 'role' (owner|partner),
 * 'password_hash', 'timezone', 'city', 'flag', 'created_at'].
 */
final class Users
{
    public const ROLES = ['owner', 'partner'];

    public function __construct(private readonly AlbumStore $store) {}

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $users = [];

        foreach ($this->store->list('users') as $id => $user) {
            $users[$id] = ['id' => $id] + $user;
        }

        uasort($users, fn ($a, $b) => strcmp($a['role'] ?? '', $b['role'] ?? '') ?: strcmp($a['created_at'] ?? '', $b['created_at'] ?? ''));

        return $users;
    }

    public function find(mixed $id): ?array
    {
        return is_string($id) ? ($this->all()[$id] ?? null) : null;
    }

    public function findByEmail(string $email): ?array
    {
        $email = self::normalizeEmail($email);

        foreach ($this->all() as $user) {
            if (hash_equals((string) ($user['email'] ?? ''), $email)) {
                return $user;
            }
        }

        return null;
    }

    /** The other person, or null while only one account exists. */
    public function other(array $user): ?array
    {
        foreach ($this->all() as $candidate) {
            if ($candidate['id'] !== $user['id']) {
                return $candidate;
            }
        }

        return null;
    }

    public function partnerTimezone(): string
    {
        foreach ($this->all() as $user) {
            if (($user['role'] ?? null) === 'partner') {
                return self::timezone($user['timezone'] ?? null);
            }
        }

        return 'America/Bogota';
    }

    /** Creates the user, or resets the password and role when the email already exists. */
    public function upsert(string $email, string $name, string $role, string $password, string $timezone): array
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Role must be owner or partner.');
        }

        $existing = $this->findByEmail($email);
        $id = $existing['id'] ?? 'u_'.bin2hex(random_bytes(6));

        $this->store->put('users', $id, array_filter([
            'email' => self::normalizeEmail($email),
            'name' => $name !== '' ? $name : ($existing['name'] ?? $email),
            'role' => $role,
            'password_hash' => Hash::make($password),
            'timezone' => self::timezone($timezone),
            'created_at' => $existing['created_at'] ?? now()->toIso8601ZuluString(),
        ], fn ($v) => $v !== null));

        return $this->find($id);
    }

    /** @param array{name?: string, timezone?: string, city?: string, flag?: string, birthday?: ?string} $fields */
    public function updateProfile(string $id, array $fields): void
    {
        $allowed = array_intersect_key($fields, array_flip(['name', 'timezone', 'city', 'flag', 'birthday']));

        if (isset($allowed['timezone'])) {
            $allowed['timezone'] = self::timezone($allowed['timezone']);
        }

        $this->store->put('users', $id, $allowed);
    }

    public function setPassword(string $id, string $password): void
    {
        $this->store->put('users', $id, ['password_hash' => Hash::make($password)]);
    }

    /** Safe to send to the browser. */
    public static function public(?array $user): ?array
    {
        return $user === null ? null : [
            'id' => $user['id'],
            'name' => (string) ($user['name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role' => (string) ($user['role'] ?? 'partner'),
            'timezone' => self::timezone($user['timezone'] ?? null),
            'city' => (string) ($user['city'] ?? ''),
            'flag' => (string) ($user['flag'] ?? ''),
            'birthday' => $user['birthday'] ?? null,
        ];
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function timezone(mixed $timezone): string
    {
        try {
            return (new DateTimeZone(is_string($timezone) && $timezone !== '' ? $timezone : 'UTC'))->getName();
        } catch (Throwable) {
            return 'UTC';
        }
    }
}
