<?php

use App\Http\Controllers\AcademicRecordsController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CareerCenterController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\EmployerController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SampleDataController;
use App\Http\Controllers\SkillCatalogController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WorkflowController;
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

// ---------- Alumni ----------
Route::middleware(['role:Alumni', 'throttle:workflow'])->group(function () {
    Route::get('/portal/alumni', [AlumniController::class, 'profile']);
    Route::post('/portal/alumni', [AlumniController::class, 'saveProfile']);
    Route::get('/portal/alumni-resume', [AlumniController::class, 'resume']);
    Route::post('/portal/alumni-resume', [AlumniController::class, 'uploadResume']);
    Route::post('/portal/alumni-resume/import-saved', [AlumniController::class, 'importSaved']);
    Route::get('/portal/employment', [AlumniController::class, 'employment']);
    Route::post('/portal/employment', [AlumniController::class, 'saveEmployment']);
    Route::post('/portal/employment/{id}/remove', [AlumniController::class, 'removeEmployment'])->whereUuid('id');
});

// ---------- Account, photo, portfolio ----------
Route::middleware('role')->group(function () {
    Route::get('/portal/account', [ProfileController::class, 'account']);
    Route::post('/portal/account', [ProfileController::class, 'saveAccount']);
});
Route::middleware('role:Student,Alumni,Employer')->group(function () {
    Route::get('/portal/profile-photo', [ProfileController::class, 'photo']);
    Route::post('/portal/profile-photo', [ProfileController::class, 'savePhoto']);
    Route::get('/portal/profile-photo/image', [ProfileController::class, 'photoImage']);
    Route::post('/portal/profile-photo/remove', [ProfileController::class, 'removePhoto']);
});
Route::middleware('role:Student,Alumni')->group(function () {
    Route::get('/portal/portfolio', [ProfileController::class, 'portfolio']);
    Route::post('/portal/portfolio', [ProfileController::class, 'addPortfolio']);
    Route::post('/portal/portfolio/{id}/delete', [ProfileController::class, 'deletePortfolio'])->whereUuid('id');
});

// ---------- Applications, inbox, Placement Office support ----------
Route::middleware(['role', 'throttle:workflow'])->group(function () {
    Route::get('/portal/applications', [WorkflowController::class, 'applications']);
    Route::post('/portal/applications/{id}/status', [WorkflowController::class, 'status'])->whereUuid('id');
    Route::get('/portal/inbox', [WorkflowController::class, 'inbox']);
    Route::get('/portal/inbox/{id}', [WorkflowController::class, 'thread'])->whereUuid('id');
    Route::post('/portal/inbox/{id}', [WorkflowController::class, 'reply'])->whereUuid('id');
    Route::get('/portal/contact-placement', [WorkflowController::class, 'support']);
    Route::post('/portal/contact-placement', [WorkflowController::class, 'sendSupport']);
});
Route::middleware(['role:Student,Alumni', 'throttle:workflow'])->group(function () {
    Route::post('/portal/applications/{id}', [WorkflowController::class, 'apply'])->whereUuid('id');
    Route::post('/portal/applications/external/{id}/applied', [WorkflowController::class, 'externalApplied'])->whereNumber('id');
});
Route::post('/portal/inbox/{id}/resolve', [WorkflowController::class, 'resolve'])->middleware(['role:Admin,PlacementOfficer', 'throttle:workflow'])->whereUuid('id');

// Employer: company profile and vacancies (C# EmployerController + RoleTools EditJob).
Route::middleware(['role:Employer', 'throttle:workflow'])->group(function () {
    Route::get('/portal/company', [EmployerController::class, 'company']);
    Route::post('/portal/company', [EmployerController::class, 'saveCompany']);
    Route::get('/portal/manage-jobs', [EmployerController::class, 'jobs']);
    Route::post('/portal/manage-jobs', [EmployerController::class, 'addJob']);
    Route::get('/portal/manage-jobs/{id}/edit', [EmployerController::class, 'editJob'])->whereUuid('id');
    Route::post('/portal/manage-jobs/{id}/edit', [EmployerController::class, 'updateJob'])->whereUuid('id');
    Route::post('/portal/manage-jobs/{id}/{action}', [EmployerController::class, 'changeStatus'])->whereUuid('id')->whereIn('action', ['close', 'reopen']);
});

// Placement Office and administrators (C# staff pages).
Route::middleware(['role:Admin,PlacementOfficer', 'throttle:workflow'])->group(function () {
    Route::get('/staff', [StaffController::class, 'index']);
    Route::post('/staff/employers/{id}/verify', [StaffController::class, 'verify'])->whereUuid('id');
    Route::post('/staff/jobs/{id}/approve', [StaffController::class, 'approve'])->whereUuid('id');
    Route::get('/staff/reports', [StaffController::class, 'reports']);
    Route::get('/staff/reports.csv', [StaffController::class, 'reportsCsv']);
    Route::get('/staff/activity', [StaffController::class, 'activity']);
    Route::get('/staff/operations', [StaffController::class, 'operations']);
    Route::post('/staff/operations/screen', [StaffController::class, 'screen'])->middleware('throttle:chat');
    Route::get('/staff/encode', [CareerCenterController::class, 'index']);
    Route::post('/staff/encode/company', [CareerCenterController::class, 'addCompany']);
    Route::post('/staff/encode/job', [CareerCenterController::class, 'addJob']);
    Route::get('/staff/skills', [SkillCatalogController::class, 'index']);
    Route::post('/staff/skills', [SkillCatalogController::class, 'add']);
    Route::post('/staff/skills/starter', [SkillCatalogController::class, 'starter']);
    Route::post('/staff/skills/{id}/edit', [SkillCatalogController::class, 'edit'])->whereUuid('id');
    Route::post('/staff/skills/{id}/remove', [SkillCatalogController::class, 'remove'])->whereUuid('id');
    Route::get('/staff/academic-records', [AcademicRecordsController::class, 'index']);
    Route::post('/staff/academic-records', [AcademicRecordsController::class, 'upload']);
    Route::get('/staff/academic-records/template.csv', [AcademicRecordsController::class, 'template']);
    Route::get('/staff/sample-data', [SampleDataController::class, 'index']);
    Route::post('/staff/sample-data/remove', [SampleDataController::class, 'remove']);
});
Route::middleware(['role:Admin', 'throttle:workflow'])->group(function () {
    Route::get('/staff/users', [StaffController::class, 'users']);
    Route::post('/staff/users/{id}/state', [StaffController::class, 'userState'])->whereUuid('id');
    Route::get('/staff/alumni', [StaffController::class, 'alumni']);
});

// Feed: verified employers and the Placement Office post; everyone signed in reacts (C# FeedController).
Route::middleware(['role', 'throttle:workflow'])->group(function () {
    Route::get('/feed', [FeedController::class, 'index']);
    Route::post('/feed', [FeedController::class, 'publish']);
    Route::post('/feed/{id}/delete', [FeedController::class, 'delete'])->whereUuid('id');
    Route::post('/feed/{id}/like', [FeedController::class, 'like'])->whereUuid('id');
    Route::post('/feed/{id}/comments', [FeedController::class, 'comment'])->whereUuid('id');
    Route::post('/feed/comments/{id}/delete', [FeedController::class, 'deleteComment'])->whereUuid('id');
    Route::post('/feed/{id}/report', [FeedController::class, 'report'])->whereUuid('id');
    Route::post('/feed/follow/{employerId}', [FeedController::class, 'follow'])->whereUuid('employerId');
});
Route::middleware(['role:Admin,PlacementOfficer', 'throttle:workflow'])->group(function () {
    Route::get('/staff/feed', [FeedController::class, 'reports']);
    Route::post('/staff/feed/{id}/hide', [FeedController::class, 'hide'])->whereUuid('id');
    Route::post('/staff/feed/reports/{id}/dismiss', [FeedController::class, 'dismiss'])->whereUuid('id');
});

// Jay-Jay assistant (Gemini, server-side key, 10 messages/min per account).
Route::middleware(['role'])->group(function () {
    Route::get('/portal/assistant', [AssistantController::class, 'index']);
    Route::get('/portal/assistant/state', [AssistantController::class, 'state']);
    Route::post('/portal/assistant', [AssistantController::class, 'send'])->middleware('throttle:chat');
    Route::delete('/portal/assistant', [AssistantController::class, 'clear']);
    Route::post('/portal/assistant/clear', [AssistantController::class, 'clear']);
});
