<?php

namespace App\Album;

use App\Album\Console\CheckCommand;
use App\Album\Console\DemoCommand;
use App\Album\Console\MigrateFilesCommand;
use App\Album\Console\UserCommand;
use App\Album\Store\AlbumStore;
use App\Album\Store\CachedStore;
use App\Album\Store\FileStore;
use App\Album\Store\FirestoreStore;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AlbumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(AlbumStore::class, function () {
            $inner = config('album.store.driver') === 'firestore'
                ? new FirestoreStore(
                    (string) config('album.store.firestore.project'),
                    (string) config('album.store.firestore.database', '(default)'),
                    (string) config('album.store.firestore.prefix', ''),
                    config('album.store.firestore.token'),
                )
                : new FileStore(rtrim((string) config('album.storage_path'), '/').'/.state.json');

            return new CachedStore($inner);
        });

        $this->app->scoped(Auth::class);
    }

    public function boot(): void
    {
        RateLimiter::for('album-login', fn (Request $request) => [
            Limit::perMinute(5)->by('album-login-ip|'.$request->ip()),
            Limit::perHour(20)->by('album-login-email|'.mb_strtolower((string) $request->input('email'))),
        ]);
        RateLimiter::for('album-actions', fn (Request $request) => Limit::perMinute(120)->by('album-actions|'.$request->session()->getId()));
        RateLimiter::for('album-uploads', fn (Request $request) => Limit::perMinute(60)->by('album-uploads|'.$request->session()->getId()));

        $this->loadRoutesFrom(base_path('routes/album.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([CheckCommand::class, DemoCommand::class, MigrateFilesCommand::class, UserCommand::class]);
        }
    }
}
