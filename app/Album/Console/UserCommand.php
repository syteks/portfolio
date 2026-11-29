<?php

namespace App\Album\Console;

use App\Album\Users;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

final class UserCommand extends Command
{
    protected $signature = 'album:user
        {email : Login email}
        {--role=partner : owner or partner}
        {--name= : Display name}
        {--timezone= : e.g. America/Bogota}
        {--password-stdin : Read the password from STDIN (for scripts / Cloud Run jobs)}';

    protected $description = 'Create an album account, or reset its password and role';

    public function handle(Users $users): int
    {
        $role = (string) $this->option('role');

        if (! in_array($role, Users::ROLES, true)) {
            $this->error('--role must be owner or partner.');

            return self::FAILURE;
        }

        $email = Users::normalizeEmail((string) $this->argument('email'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email.');

            return self::FAILURE;
        }

        $secret = $this->option('password-stdin')
            ? trim((string) stream_get_contents(STDIN))
            : password('Password (min 10 characters)', required: true);

        if (mb_strlen($secret) < 10) {
            $this->error('The password must be at least 10 characters.');

            return self::FAILURE;
        }

        $existing = $users->findByEmail($email);
        $timezone = (string) ($this->option('timezone') ?: ($existing['timezone'] ?? ($role === 'partner' ? 'America/Bogota' : config('app.timezone'))));
        $user = $users->upsert($email, (string) $this->option('name'), $role, $secret, $timezone);

        $this->info(($existing ? 'Updated' : 'Created')." {$user['role']} {$user['email']} ({$user['name']}, {$user['timezone']}).");

        return self::SUCCESS;
    }
}
