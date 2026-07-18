<?php

use App\Http\Controllers\Api\Admin\ActivityLogController;
use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\BookingRequestController as AdminBookingController;
use App\Http\Controllers\Api\Admin\CouponController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\FaqController;
use App\Http\Controllers\Api\Admin\GalleryController;
use App\Http\Controllers\Api\Admin\LabTestController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\MenuItemController;
use App\Http\Controllers\Api\Admin\PartnerController;
use App\Http\Controllers\Api\Admin\SectionController;
use App\Http\Controllers\Api\Admin\SettingController;
use App\Http\Controllers\Api\Admin\SocialLinkController;
use App\Http\Controllers\Api\Admin\SpecialtyController;
use App\Http\Controllers\Api\Admin\SubscriberController;
use App\Http\Controllers\Api\Admin\TestCategoryController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WorkingHourController;
use App\Http\Controllers\Api\BookingRequestController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\PublicContentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC API — consumed by the React site. No auth.
|--------------------------------------------------------------------------
| Reads are cached and throttled generously; writes are throttled hard
| because they're the only unauthenticated write surface we expose.
*/

Route::prefix('v1')->group(function () {

    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/site',          [PublicContentController::class, 'bootstrap']);
        Route::get('/pages/{page}',  [PublicContentController::class, 'page']);
        Route::get('/tests',         [PublicContentController::class, 'tests']);
        Route::get('/tests/{slug}',  [PublicContentController::class, 'test']);
        Route::get('/categories',    [PublicContentController::class, 'categories']);
        Route::get('/specialties',   [PublicContentController::class, 'specialties']);
        Route::get('/gallery',       [PublicContentController::class, 'gallery']);
        Route::get('/partners',      [PublicContentController::class, 'partners']);
        Route::get('/faqs',          [PublicContentController::class, 'faqs']);
        Route::get('/coupons',       [PublicContentController::class, 'coupons']);
        Route::get('/working-hours', [PublicContentController::class, 'workingHours']);
    });

    // 6 submissions per minute per IP — enough for a real person, useless for a bot.
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/bookings',               [BookingRequestController::class, 'store']);
        Route::post('/newsletter',             [NewsletterController::class, 'subscribe']);
        Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe']);
    });
});


/*
|--------------------------------------------------------------------------
| ADMIN API — JWT protected.
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {

    // ---- Auth (public) ----
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

        Route::middleware('jwt.auth')->group(function () {
            Route::get('/me',        [AuthController::class, 'me']);
            Route::post('/refresh',  [AuthController::class, 'refresh']);
            Route::post('/logout',   [AuthController::class, 'logout']);
            Route::put('/profile',   [AuthController::class, 'updateProfile']);
            Route::put('/password',  [AuthController::class, 'changePassword']);
        });
    });

    // ---- Everything below requires a valid, active-account token ----
    Route::middleware('jwt.auth')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/activity',  [ActivityLogController::class, 'index']);

        // ---- Booking requests ----
        Route::prefix('bookings')->group(function () {
            Route::get('/',                 [AdminBookingController::class, 'index']);
            Route::get('/export',           [AdminBookingController::class, 'export']);
            Route::post('/bulk',            [AdminBookingController::class, 'bulk']);
            Route::get('/{id}',             [AdminBookingController::class, 'show'])->whereNumber('id');
            Route::patch('/{id}/status',    [AdminBookingController::class, 'updateStatus'])->whereNumber('id');
            Route::put('/{id}/notes',       [AdminBookingController::class, 'updateNotes'])->whereNumber('id');
            Route::post('/{id}/restore',    [AdminBookingController::class, 'restore'])->whereNumber('id');
            Route::delete('/{id}',          [AdminBookingController::class, 'destroy'])
                ->whereNumber('id')->middleware('role:super_admin,admin');
        });

        // ---- Media library ----
        Route::prefix('media')->group(function () {
            Route::get('/',                 [MediaController::class, 'index']);
            Route::post('/',                [MediaController::class, 'store']);
            Route::get('/{id}',             [MediaController::class, 'show'])->whereNumber('id');
            Route::get('/{id}/usage',       [MediaController::class, 'usage'])->whereNumber('id');
            Route::post('/{id}/replace',    [MediaController::class, 'replace'])->whereNumber('id');
            Route::put('/{id}',             [MediaController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}',          [MediaController::class, 'destroy'])
                ->whereNumber('id')->middleware('role:super_admin,admin');
        });

        // ---- Page sections (the CMS spine) ----
        Route::prefix('sections')->group(function () {
            Route::get('/',                     [SectionController::class, 'index']);
            Route::get('/{id}',                 [SectionController::class, 'show'])->whereNumber('id');
            Route::put('/{id}',                 [SectionController::class, 'update'])->whereNumber('id');
            Route::patch('/{id}/toggle',        [SectionController::class, 'toggle'])->whereNumber('id');
            Route::post('/{id}/items',          [SectionController::class, 'storeItem'])->whereNumber('id');
            Route::post('/{id}/items/reorder',  [SectionController::class, 'reorderItems'])->whereNumber('id');
        });

        Route::prefix('section-items')->group(function () {
            Route::put('/{id}',          [SectionController::class, 'updateItem'])->whereNumber('id');
            Route::patch('/{id}/toggle', [SectionController::class, 'toggleItem'])->whereNumber('id');
            Route::delete('/{id}',       [SectionController::class, 'destroyItem'])->whereNumber('id');
        });

        // ---- Standard CRUD resources ----
        // Every one of these gets: index (search/filter/sort/paginate), show,
        // store, update, destroy, restore, force-destroy, toggle, reorder.
        $crud = [
            'categories'  => TestCategoryController::class,
            'tests'       => LabTestController::class,
            'specialties' => SpecialtyController::class,
            'gallery'     => GalleryController::class,
            'partners'    => PartnerController::class,
            'faqs'        => FaqController::class,
            'coupons'     => CouponController::class,
        ];

        foreach ($crud as $uri => $controller) {
            Route::prefix($uri)->group(function () use ($controller) {
                Route::get('/',                [$controller, 'index']);
                Route::post('/',               [$controller, 'store']);
                Route::post('/reorder',        [$controller, 'reorder']);
                Route::get('/{id}',            [$controller, 'show'])->whereNumber('id');
                Route::match(['put', 'patch'], '/{id}', [$controller, 'update'])->whereNumber('id');
                Route::patch('/{id}/toggle',   [$controller, 'toggle'])->whereNumber('id');
                Route::post('/{id}/restore',   [$controller, 'restore'])->whereNumber('id');

                // Destructive actions are admin+ only — editors can't wipe content.
                Route::middleware('role:super_admin,admin')->group(function () use ($controller) {
                    Route::delete('/{id}',       [$controller, 'destroy'])->whereNumber('id');
                    Route::delete('/{id}/force', [$controller, 'forceDestroy'])->whereNumber('id');
                });
            });
        }

        // Resource-specific extras
        Route::patch('/tests/{id}/toggle-popular', [LabTestController::class, 'togglePopular'])->whereNumber('id');
        Route::post('/tests/bulk',                 [LabTestController::class, 'bulk']);
        Route::post('/gallery/bulk-upload',        [GalleryController::class, 'bulkUpload']);

        // ---- Working hours (fixed 7 rows) ----
        Route::get('/working-hours',       [WorkingHourController::class, 'index']);
        Route::put('/working-hours',       [WorkingHourController::class, 'bulkUpdate']);
        Route::put('/working-hours/{id}',  [WorkingHourController::class, 'update'])->whereNumber('id');

        // ---- Navigation & socials ----
        Route::prefix('menu-items')->group(function () {
            Route::get('/',              [MenuItemController::class, 'index']);
            Route::post('/',             [MenuItemController::class, 'store']);
            Route::post('/reorder',      [MenuItemController::class, 'reorder']);
            Route::put('/{id}',          [MenuItemController::class, 'update'])->whereNumber('id');
            Route::patch('/{id}/toggle', [MenuItemController::class, 'toggle'])->whereNumber('id');
            Route::delete('/{id}',       [MenuItemController::class, 'destroy'])->whereNumber('id');
        });

        Route::prefix('social-links')->group(function () {
            Route::get('/',              [SocialLinkController::class, 'index']);
            Route::post('/',             [SocialLinkController::class, 'store']);
            Route::post('/reorder',      [SocialLinkController::class, 'reorder']);
            Route::put('/{id}',          [SocialLinkController::class, 'update'])->whereNumber('id');
            Route::patch('/{id}/toggle', [SocialLinkController::class, 'toggle'])->whereNumber('id');
            Route::delete('/{id}',       [SocialLinkController::class, 'destroy'])->whereNumber('id');
        });

        // ---- Newsletter subscribers ----
        Route::prefix('subscribers')->group(function () {
            Route::get('/',              [SubscriberController::class, 'index']);
            Route::get('/export',        [SubscriberController::class, 'export']);
            Route::patch('/{id}/toggle', [SubscriberController::class, 'toggle'])->whereNumber('id');
            Route::delete('/{id}',       [SubscriberController::class, 'destroy'])->whereNumber('id');
        });

        // ---- Global settings — admin+ only. ----
        Route::middleware('role:super_admin,admin')->group(function () {
            Route::get('/settings', [SettingController::class, 'index']);
            Route::put('/settings', [SettingController::class, 'update']);
        });

        // ---- User management — super admin only. ----
        Route::middleware('role:super_admin')->prefix('users')->group(function () {
            Route::get('/',              [UserController::class, 'index']);
            Route::post('/',             [UserController::class, 'store']);
            Route::put('/{id}',          [UserController::class, 'update'])->whereNumber('id');
            Route::patch('/{id}/toggle', [UserController::class, 'toggle'])->whereNumber('id');
            Route::delete('/{id}',       [UserController::class, 'destroy'])->whereNumber('id');
        });
    });
});
