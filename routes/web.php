<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Serve the Vue.js frontend
Route::get('/', function () {
    return redirect('/frontend');
});

Route::get('/frontend', function () {
    return file_get_contents(public_path('frontend/index.html'));
});

// Catch-all route for SPA (Single Page Application)
Route::get('/frontend/{any}', function () {
    return file_get_contents(public_path('frontend/index.html'));
})->where('any', '.*');

// API Documentation route
Route::get('/api/docs', function () {
    return response()->json([
        'message' => 'HRMS API Documentation',
        'version' => '1.0.0',
        'endpoints' => url('/api/v1/docs')
    ]);
});

