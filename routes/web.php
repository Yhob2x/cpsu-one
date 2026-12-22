<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeQrController;
use App\Http\Controllers\FaceIdController;
use App\Http\Controllers\FaceLoginController;
use App\Http\Controllers\GoogleLoginController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SsoReportController;
use App\Http\Controllers\SystemDirectoryController;
use App\Http\Controllers\TeamsChatController;
use App\Support\SsoSigner;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

// Not Route::redirect(): it drops the subfolder (is.cpsu.edu.ph/cpsu-one) from the target.
Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

// Public by design: systems fetch this to check one-click links. It verifies links, it cannot make them.
Route::get('sso/public-key.pem', function () {
    $pem = SsoSigner::publicKeyPem();
    abort_if($pem === null, 404);

    return response($pem, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=600']);
})->name('sso.public-key');

// Systems report why they refused a one-click link; only reports matching a link CPSU ONE issued are kept.
Route::post('sso/report', SsoReportController::class)
    ->withoutMiddleware([ValidateCsrfToken::class]) // server-to-server, no browser session
    ->middleware('throttle:60,1')
    ->name('sso.report');

Route::middleware('guest')->controller(GoogleLoginController::class)->group(function () {
    Route::get('auth/google/redirect', 'redirect')->name('google.redirect');
    Route::get('auth/google/callback', 'callback')->name('google.callback');
});

// Sign-in by face (login page camera): one frame per request, about one a second. Limits: 'face-login' limiter.
Route::post('auth/face', FaceLoginController::class)->middleware(['guest', 'throttle:face-login'])->name('face.login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('systems', [SystemDirectoryController::class, 'index'])->name('systems.index');
    Route::get('systems/{system}/view', [SystemDirectoryController::class, 'view'])->name('systems.view');
    Route::get('systems/{system}/launch', [SystemDirectoryController::class, 'launch'])->name('systems.launch');
    Route::get('systems/{system}/preview', [SystemDirectoryController::class, 'preview'])->name('systems.preview');
    Route::post('systems/{system}/favorite', [SystemDirectoryController::class, 'toggleFavorite'])->name('systems.favorite');

    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

    Route::get('help', HelpController::class)->name('help');
    Route::get('my/qr', EmployeeQrController::class)->name('my.qr');
    Route::get('scan', ScanController::class)->name('scan');

    // FaceID: the signed-in employee's own face (FaceIdController); FaceID itself is only called from the server.
    Route::controller(FaceIdController::class)->prefix('face')->name('face.')->group(function () {
        Route::get('status', 'status')->middleware('throttle:30,1')->name('status');
        // Registration checks a frame about once a second automatically, so allow some headroom over 60.
        Route::post('quality-check', 'qualityCheck')->middleware('throttle:120,1')->name('quality');
        Route::post('enroll', 'enroll')->middleware('throttle:10,1')->name('enroll');
        Route::post('verify', 'verify')->middleware('throttle:60,1')->name('verify');
        Route::delete('/', 'destroy')->middleware('throttle:10,1')->name('destroy');
    });

    // Notifications (Web Push) on this browser or phone: turned on/off from the Updates page.
    Route::controller(PushSubscriptionController::class)->prefix('push/subscriptions')->name('push.')->middleware('throttle:20,1')->group(function () {
        Route::post('/', 'store')->name('subscribe');
        Route::delete('/', 'destroy')->name('unsubscribe');
    });

    // Messages: the employee's Microsoft Teams chats (Microsoft Graph, delegated).
    Route::controller(TeamsChatController::class)->prefix('chat')->name('chat.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('feed', 'feed')->middleware('throttle:60,1')->name('feed');
        Route::get('photo/{person}', 'photo')->middleware('throttle:300,1')->name('photo');
        Route::get('image', 'image')->middleware('throttle:300,1')->name('image');
        Route::get('people', 'people')->middleware('throttle:60,1')->name('people');
        Route::post('start', 'start')->middleware('throttle:30,1')->name('start');
        Route::post('{chat}/messages', 'send')->middleware('throttle:30,1')->name('send');
        Route::post('{chat}/action', 'action')->middleware('throttle:60,1')->name('action');
        Route::patch('{chat}/messages/{message}', 'editMessage')->middleware('throttle:30,1')->name('edit');
        Route::delete('{chat}/messages/{message}', 'deleteMessage')->middleware('throttle:30,1')->name('delete');
        Route::get('connect', 'redirect')->name('connect');
        Route::get('connect/callback', 'callback')->name('callback');
        Route::delete('connect', 'disconnect')->name('disconnect');
    });

    // Administration: each group is authorized server-side by permission slug.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('can:users.manage')->group(function () {
            Route::post('users/find', [Admin\UserController::class, 'find'])->name('users.find');
            Route::resource('users', Admin\UserController::class)->only(['index', 'edit', 'update']);
        });

        Route::middleware('can:systems.manage')->group(function () {
            Route::resource('systems', Admin\SystemController::class)->except(['show', 'destroy']);
            Route::post('systems/{system}/access', [Admin\SystemController::class, 'grantAccess'])->name('systems.access.store');
            Route::post('systems/{system}/sso-secret', [Admin\SystemController::class, 'generateSsoSecret'])->name('systems.sso-secret');
            Route::delete('systems/{system}/sso-secret', [Admin\SystemController::class, 'removeSsoSecret'])->name('systems.sso-secret.remove');
            Route::delete('systems/{system}/access/{user}', [Admin\SystemController::class, 'revokeAccess'])->name('systems.access.destroy');
        });

        Route::middleware('can:announcements.manage')->group(function () {
            Route::resource('announcements', Admin\AnnouncementController::class)->except(['show']);
            // The dashboard's calendar of activities; whoever manages announcements manages it too.
            Route::post('calendar/import', [Admin\CalendarEventController::class, 'import'])->name('calendar.import');
            Route::resource('calendar', Admin\CalendarEventController::class)->except(['show']);
        });

        Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])
            ->middleware('can:audit.view')
            ->name('audit.index');
    });
});

require __DIR__.'/settings.php';
