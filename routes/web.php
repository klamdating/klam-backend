<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Request;

Route::get('/cache-clear', function () {
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('cache:clear');
    Artisan::call('optimize:clear');
    return '<h1>Cleared!</h1>';
});

Route::get('/linkstorage', fn() => Artisan::call('storage:link'));

Route::get('/liveStream', function () {
    $userAgent = Request::header('User-Agent');

    if (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
        return response()->view('redirect-script', ['url' => 'https://apps.apple.com/us/app/agapi-mou/id6741750040']);
    }

    if (preg_match('/Android/i', $userAgent)) {
        return response()->view('redirect-script', ['url' => 'https://play.google.com/store/apps/details?id=com.agapimauapp&hl=en']);
    }

    return "Welcome";
});

Route::get('/generate-captcha', function () {
    $captcha = Str::random(6);
    Session::put('captcha', [
        'code' => $captcha,
        'expires_at' => now()->addMinutes(2),
        'attempts' => 0,
    ]);

    return response()->json(['captcha' => $captcha]);
});

Route::get('/referralCode', function () {
    $userAgent = Request::header('User-Agent');

    if (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
        return response()->view('redirect-script', ['url' => 'https://apps.apple.com/us/app/agapi-mou/id6741750040']);
    }

    if (preg_match('/Android/i', $userAgent)) {
        return response()->view('redirect-script', ['url' => 'https://play.google.com/store/apps/details?id=com.agapimauapp&hl=en']);
    }

    return "Welcome";
});

Route::get('/apple-app-site-association', function () {
    $filePath = public_path('apple-app-site-association');

    if (!file_exists($filePath)) {
        abort(404, 'File not found.');
    }

    return response()->download($filePath, 'apple-app-site-association', [
        'Content-Type' => 'application/json',
    ]);
});

Route::get('/send-test-email', function () {
    try {
        $email = 'bhoopendra.jogi@octalsoftware.com';

        Mail::raw('Hi, this is a test email!', function ($message) use ($email) {
            $message->to($email)->subject('Test Email');
        });

        return 'Test email sent successfully!';
    } catch (\Exception $e) {
        Log::error('Error sending test email: ' . $e->getMessage());
        return response()->json(['error' => 'Failed to send email: ' . $e->getMessage()], 500);
    }
});

Route::get('/api-pages/{type}', [frontend\apiPagesController::class, 'index']);
Route::get('/', [frontend\HomeController::class, 'index']);
Route::get('/subExpiryNotification', [frontend\HomeController::class, 'subExpiryNotification']);
Route::get('/setSubscriptionExpire', [frontend\HomeController::class, 'setSubscriptionExpire']);
Route::get('/removeDislike', [frontend\HomeController::class, 'removeDislike']);
Route::get('/pages/{type}', [frontend\PagesController::class, 'index']);
Route::post('/contact-us', [frontend\HomeController::class, 'contactUs'])->name('contactUs');

Route::get('/everyDay', [CronController::class, 'everyDay'])->name('everyDay');

Route::prefix('admin')->group(function () {
    Route::middleware(['App\Http\Middleware\GuestAdmin'])->namespace('admin')->group(function () {
        Route::get('/', 'AdminLoginController@showLoginForm')->name('login');
        Route::get('/login', 'AdminLoginController@showLoginForm')->name('login');
        Route::post('/admin-login', 'AdminLoginController@adminLogin')->name('admin-login');
        Route::get('/forgot-password', 'AdminLoginController@forgetPassword')->name('forgotpassword');
        Route::post('/send-password', 'AdminLoginController@sendPassword')->name('sendPassword');
        Route::get('/reset-new-password/{validate_string}', 'AdminLoginController@resetPassword')->name('resetPassword');
        Route::post('/reset-new-password', 'AdminLoginController@saveResetPassword')->name('saveResetPassword');
    });

    Route::middleware(['App\Http\Middleware\AuthAdmin'])->namespace('admin')->group(function () {
        Route::get('/dashboard', 'DashboardController@index')->name('admin.dashboard');
        Route::get('/logout-admin', 'UserController@logout')->name('admin.logout');
        Route::get('/edit-profile', 'UserController@showEditProfile')->name('edit-profile');
        Route::post('/update-profile', 'UserController@UpdateProfile')->name('update-profile');
        Route::get('/change-password', 'UserController@changePassword')->name('change-password');
        Route::post('/update-password', 'UserController@updatePassword')->name('update-password');

        Route::resource('/country-list', CountryController::class)->except(['show'])->middleware('App\Http\Middleware\checkPermission:COUNTRY_LIST');
        Route::resource('/nationality-list', NationalityController::class)->except(['show'])->middleware('App\Http\Middleware\checkPermission:NATIONALITY_LIST');
        Route::resource('/standout-list', StandoutController::class)->except(['show'])->middleware('App\Http\Middleware\checkPermission:STANDOUT_FEATURE_LIST');
        Route::resource('/gift-manager-list', GiftManagerController::class)->except(['show'])->middleware('App\Http\Middleware\checkPermission:GIFT_MANAGEMENT_LIST');
    });
});
