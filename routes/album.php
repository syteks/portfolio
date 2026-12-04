<?php

use App\Album\Http\Controllers\Api\AccountController;
use App\Album\Http\Controllers\Api\AlbumController;
use App\Album\Http\Controllers\Api\BoardController;
use App\Album\Http\Controllers\Api\BucketController;
use App\Album\Http\Controllers\Api\CalendarController;
use App\Album\Http\Controllers\Api\CardController;
use App\Album\Http\Controllers\Api\CouponController;
use App\Album\Http\Controllers\Api\DailyController;
use App\Album\Http\Controllers\Api\HelpController;
use App\Album\Http\Controllers\Api\HomeController;
use App\Album\Http\Controllers\Api\LetterController;
use App\Album\Http\Controllers\Api\QuizController;
use App\Album\Http\Controllers\AppController;
use App\Album\Http\Controllers\MediaController;
use App\Album\Http\Middleware\AlbumHeaders;
use App\Album\Http\Middleware\EnsureMember;
use App\Album\Http\Middleware\EnsureOwner;
use Illuminate\Support\Facades\Route;

$path = (string) config('album.path');

if (! preg_match('/^[A-Za-z0-9_-]{12,64}$/', $path)) {
    return;
}

Route::prefix($path)->middleware(['web', AlbumHeaders::class])->name('album.')->group(function () {
    Route::post('/unlock', [AppController::class, 'login'])->middleware('throttle:album-login')->name('unlock');
    Route::post('/lock', [AppController::class, 'logout'])->name('lock');

    Route::middleware(EnsureMember::class)->group(function () {
        Route::get('/assets/{file}', [MediaController::class, 'asset'])->where('file', '[A-Za-z0-9._-]+')->name('asset');
        Route::get('/photo/{photo}', [MediaController::class, 'photo'])->where('photo', '[a-f0-9]{16}')->name('photo');
        Route::get('/bucket-photo/{item}', [MediaController::class, 'bucket'])->where('item', '[a-f0-9]{16}')->name('bucket-photo');
        Route::get('/card-photo/{year}', [CardController::class, 'image'])->where('year', '20[0-9]{2}');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/home', [HomeController::class, 'home'])->name('home');
            Route::get('/live', [HomeController::class, 'live'])->name('live');
            Route::get('/albums/{album}', [AlbumController::class, 'show'])->where('album', '[1-9][0-9]{0,2}|c_[a-f0-9]{12}');
            Route::get('/letters', [LetterController::class, 'index']);
            Route::get('/daily', [DailyController::class, 'today']);
            Route::get('/daily/archive', [DailyController::class, 'archive']);
            Route::get('/daily/questions', [DailyController::class, 'questions']);
            Route::get('/coupons', [CouponController::class, 'index']);
            Route::get('/bucket', [BucketController::class, 'index']);
            Route::get('/quiz', [QuizController::class, 'index']);
            Route::get('/board', [BoardController::class, 'index']);
            Route::get('/calendar', [CalendarController::class, 'index']);
            Route::get('/help', [HelpController::class, 'index']);
            Route::get('/cards', [CardController::class, 'index']);

            Route::middleware('throttle:album-actions')->group(function () {
                Route::post('/live', [HomeController::class, 'touch']);
                Route::post('/presence/leave', [HomeController::class, 'leave']);
                Route::post('/hearts', [HomeController::class, 'heart']);
                Route::put('/mood', [HomeController::class, 'mood']);
                Route::put('/countdown', [HomeController::class, 'countdown']);
                Route::post('/markdown', [HomeController::class, 'markdown']);

                Route::post('/albums', [AlbumController::class, 'store']);
                Route::put('/albums/{album}', [AlbumController::class, 'update'])->where('album', '[1-9][0-9]{0,2}|c_[a-f0-9]{12}');
                Route::delete('/albums/{album}', [AlbumController::class, 'destroy'])->where('album', '[1-9][0-9]{0,2}|c_[a-f0-9]{12}');
                Route::put('/albums/{album}/note', [AlbumController::class, 'note'])->where('album', '[1-9][0-9]{0,2}|c_[a-f0-9]{12}');
                Route::put('/photos/{photo}', [AlbumController::class, 'caption']);
                Route::post('/photos/{photo}/move', [AlbumController::class, 'move']);
                Route::delete('/photos/{photo}', [AlbumController::class, 'destroyPhoto']);

                Route::post('/letters', [LetterController::class, 'store']);
                Route::put('/letters/{letter}', [LetterController::class, 'update']);
                Route::delete('/letters/{letter}', [LetterController::class, 'destroy']);
                Route::post('/letters/{letter}/open', [LetterController::class, 'open']);
                Route::post('/letter-prompts', [LetterController::class, 'addPrompt']);
                Route::delete('/letter-prompts/{prompt}', [LetterController::class, 'deletePrompt']);

                Route::post('/daily', [DailyController::class, 'answer']);
                Route::post('/daily/questions', [DailyController::class, 'addQuestion']);
                Route::delete('/daily/questions/{question}', [DailyController::class, 'deleteQuestion']);

                Route::post('/coupons', [CouponController::class, 'store']);
                Route::post('/coupons/{coupon}/scratch', [CouponController::class, 'scratch']);
                Route::post('/coupons/{coupon}/redeem', [CouponController::class, 'redeem']);
                Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy']);

                Route::post('/bucket', [BucketController::class, 'store']);
                Route::post('/bucket/{item}/reopen', [BucketController::class, 'reopen']);
                Route::delete('/bucket/{item}', [BucketController::class, 'destroy']);

                Route::post('/quiz', [QuizController::class, 'store']);
                Route::delete('/quiz/{question}', [QuizController::class, 'destroy']);
                Route::post('/quiz/{question}/answer', [QuizController::class, 'answer']);

                Route::post('/board/questions', [BoardController::class, 'store']);
                Route::delete('/board/questions/{question}', [BoardController::class, 'destroy']);
                Route::post('/board/answer', [BoardController::class, 'answer']);
                Route::post('/board/moves/{move}/accept', [BoardController::class, 'overrule']);
                Route::post('/board/new', [BoardController::class, 'newGame']);

                Route::post('/calendar', [CalendarController::class, 'store']);
                Route::put('/calendar/{event}', [CalendarController::class, 'update'])->where('event', '[a-f0-9]{16}');
                Route::delete('/calendar/{event}', [CalendarController::class, 'destroy'])->where('event', '[a-f0-9]{16}');

                Route::post('/help', [HelpController::class, 'store']);
                Route::put('/help/{item}', [HelpController::class, 'update'])->where('item', '[a-f0-9]{16}');
                Route::delete('/help/{item}', [HelpController::class, 'destroy'])->where('item', '[a-f0-9]{16}');
                Route::post('/help/{item}/take', [HelpController::class, 'take'])->where('item', '[a-f0-9]{16}');
                Route::post('/help/{item}/release', [HelpController::class, 'release'])->where('item', '[a-f0-9]{16}');
                Route::post('/help/{item}/done', [HelpController::class, 'complete'])->where('item', '[a-f0-9]{16}');
                Route::post('/help/{item}/reopen', [HelpController::class, 'reopen'])->where('item', '[a-f0-9]{16}');

                Route::put('/cards/{year}', [CardController::class, 'update'])->where('year', '20[0-9]{2}');
                Route::delete('/cards/{year}', [CardController::class, 'destroy'])->where('year', '20[0-9]{2}');
                Route::delete('/cards/{year}/photo', [CardController::class, 'removePhoto'])->where('year', '20[0-9]{2}');

                Route::put('/account', [AccountController::class, 'update']);
                Route::put('/account/password', [AccountController::class, 'password']);
            });

            Route::middleware('throttle:album-uploads')->group(function () {
                Route::post('/albums/{album}/photos', [AlbumController::class, 'upload'])->where('album', '[1-9][0-9]{0,2}|c_[a-f0-9]{12}');
                Route::post('/bucket/{item}/done', [BucketController::class, 'complete']);
                Route::post('/cards/{year}/photo', [CardController::class, 'photo'])->where('year', '20[0-9]{2}');
            });

            Route::middleware([EnsureOwner::class, 'throttle:album-actions'])->group(function () {
                Route::put('/settings', [AccountController::class, 'settings']);
                Route::get('/users', [AccountController::class, 'users']);
                Route::put('/users/{user}', [AccountController::class, 'updateUser']);

            });
        });

    });

    // Everything else is the private app (client-side routes) or, logged out, the lock page.
    Route::get('/{view?}', [AppController::class, 'show'])->where('view', '(?!api/)[A-Za-z0-9/_-]*')->name('show');
});
