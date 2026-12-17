<?php

use App\Http\Controllers\StorageController;
use Illuminate\Support\Facades\Route;

// Laravel only serves the JSON API (routes/api.php). The website is the Nuxt app in web/;
// anyone opening the API's root is sent there.
Route::get('/', fn () => redirect()->away(config('app.frontend_url')))->name('home');

// Uploaded photos and finished designs. Served by Laravel (not the public/storage symlink) so it works
// wherever the project lives; no session or cookies, so browsers and the Nuxt proxy can cache them.
Route::get('storage/{path}', StorageController::class)->where('path', '.*')->withoutMiddleware('web')->name('storage');
