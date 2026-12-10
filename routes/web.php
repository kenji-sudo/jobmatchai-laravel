<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalController;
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

Route::middleware('role')->group(function () {
    Route::get('/dashboard', [PortalController::class, 'dashboard']);
    Route::get('/portal/profile', [PortalController::class, 'profile']);
});

Route::middleware(['role:Student', 'throttle:workflow'])->group(function () {
    Route::get('/portal/profile/edit', [PortalController::class, 'editProfile']);
    Route::get('/portal/profile/academic', fn () => redirect('/portal/profile/edit'));
    Route::post('/portal/profile/career', [PortalController::class, 'saveCareerProgram']);
    Route::post('/portal/profile', fn () => redirect('/portal/profile/edit')); // legacy academic form: no registrar fields are collected
    Route::get('/portal/resume', [PortalController::class, 'resume']);
    Route::post('/portal/resume', [PortalController::class, 'uploadResume']);
    Route::post('/portal/resume/import-saved', [PortalController::class, 'importSavedResume']);
    Route::get('/portal/skills', [PortalController::class, 'skills']);
    Route::post('/portal/skills', [PortalController::class, 'addSkill']);
    Route::post('/portal/skills/{id}/edit', [PortalController::class, 'editSkill'])->whereUuid('id');
    Route::post('/portal/skills/{id}/remove', [PortalController::class, 'removeSkill'])->whereUuid('id');
    Route::post('/portal/certifications', [PortalController::class, 'addCertification']);
    Route::post('/portal/certifications/{id}/remove', [PortalController::class, 'removeCertification'])->whereUuid('id');
});

Route::middleware('role:Student,Alumni')->group(function () {
    Route::get('/portal/recommendations', [PortalController::class, 'recommendations']);
    Route::get('/portal/resume/download', [PortalController::class, 'downloadResume']);
    Route::get('/portal/resume/preview', [PortalController::class, 'previewResume']);
});

Route::get('/portal/placements', [PortalController::class, 'placements'])->middleware('role:Student,Employer,Admin,PlacementOfficer');
Route::get('/portal/candidates/{userId}', [PortalController::class, 'candidate'])->middleware('role:Employer')->whereUuid('userId');
