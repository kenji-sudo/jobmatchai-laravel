<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Routes mirror the C# JobMatchAI.Web URLs one for one, so bookmarks, links and the original JavaScript keep working.
*/

// ---------- Public ----------
Route::get('/', [HomeController::class, 'index']);
Route::get('/jobs', [HomeController::class, 'jobs']);
Route::get('/jobs/{id}', [HomeController::class, 'job'])->whereUuid('id');
Route::get('/skills', [HomeController::class, 'skills']);
Route::view('/getting-started', 'home.getting-started');
Route::view('/about', 'home.about');
Route::view('/privacy', 'privacy');
Route::get('/assistant', fn () => redirect(auth()->check() ? '/portal/assistant' : '/login'));
Route::get('/health', fn () => response()->json(['app' => 'JobMatch.Laravel', 'ready' => true, 'geminiConfigured' => filled(config('jobmatch.gemini.api_key'))]));

// ---------- Accounts ----------
Route::middleware('throttle:authentication')->group(function () {
    Route::get('/login', [AccountController::class, 'login'])->name('login');
    Route::post('/login', [AccountController::class, 'authenticate']);
    Route::get('/register', [AccountController::class, 'register']);
    Route::post('/register', [AccountController::class, 'store']);
    Route::post('/registration/code', [AccountController::class, 'registrationCode']);
    Route::get('/forgot-password', [AccountController::class, 'forgotPassword']);
    Route::post('/forgot-password/code', [AccountController::class, 'resetCode']);
    Route::post('/forgot-password', [AccountController::class, 'resetPassword']);
});
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth');

// ---------- Signed in ----------
Route::middleware('role')->group(function () {
    Route::get('/employers', [HomeController::class, 'employers']);
    Route::get('/employers/{id}', [HomeController::class, 'employer'])->whereUuid('id');
});
