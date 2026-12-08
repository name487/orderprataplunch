<?php

use App\Http\Controllers\LegacyApiController;
use App\Http\Controllers\StaffPageController;
use App\Support\LegacyStaff;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Public pages
Route::view('/', 'index')->name('home');
Route::view('/menu', 'menu')->name('menu');
Route::view('/login', 'login')->name('login');
Route::view('/login-{role}', 'staff-login')
    ->whereIn('role', LegacyStaff::ROLES)
    ->name('staff.login');

// Staff pages: dashboard, waiter, kitchen, bar and the admin screens
Route::get('/{page}', StaffPageController::class)
    ->whereIn('page', array_keys(LegacyStaff::PAGES))
    ->name('staff');

// JSON API used by the page scripts. It blocks cross-site requests with its own X-PLH header.
Route::post('/api', LegacyApiController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('api');

// Old addresses such as menu.php?t=... (printed table QR codes, bookmarks) keep working.
Route::get('/{page}.php', function (string $page) {
    $path = $page === 'index' ? '/' : '/'.$page;
    $query = request()->getQueryString();

    return redirect($path.($query ? '?'.$query : ''), 301);
})->where('page', 'index|menu|login|login-('.implode('|', LegacyStaff::ROLES).')|'.implode('|', array_keys(LegacyStaff::PAGES)));


Route::get('/clear-cache', function () {
    Artisan::call('cache:clear');
    return 'Application cache has been cleared';
});

Route::get('/route-cache', function () {
    Artisan::call('route:cache');
    return 'Routes cache has been cleared';
});

Route::get('/config-cache', function () {
    Artisan::call('config:cache');
    return 'Config cache has been cleared';
});

Route::get('/view-clear', function () {
    Artisan::call('view:clear');
    return 'View cache has been cleared';
});

Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return 'Storage link has been created successfully!';
});