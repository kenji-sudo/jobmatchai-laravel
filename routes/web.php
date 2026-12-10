<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Employer\EmployerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Seeker\ApplicationController;
use App\Http\Controllers\Seeker\ResumeController;
use App\Http\Controllers\Seeker\SeekerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/jobs', [HomeController::class, 'jobs'])->name('jobs.index');
Route::get('/jobs/{job}', [HomeController::class, 'show'])->name('jobs.show');
Route::view('/privacy', 'privacy')->name('privacy');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
});

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');

    // Job seeker portal (graduating students and alumni)
    Route::middleware('role:job_seeker')->prefix('seeker')->name('seeker.')->group(function () {
        Route::get('/', [SeekerController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [SeekerController::class, 'editProfile'])->name('profile');
        Route::put('/profile', [SeekerController::class, 'updateProfile']);
        Route::get('/recommendations', [SeekerController::class, 'recommendations'])->name('recommendations');
        Route::get('/match/{job}', [SeekerController::class, 'match'])->name('match');

        Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
        Route::post('/resumes', [ResumeController::class, 'store'])->middleware('throttle:10,1')->name('resumes.store');
        Route::get('/resumes/{resume}', [ResumeController::class, 'show'])->name('resumes.show');
        Route::get('/resumes/{resume}/download', [ResumeController::class, 'download'])->name('resumes.download');
        Route::post('/resumes/{resume}/primary', [ResumeController::class, 'makePrimary'])->name('resumes.primary');
        Route::delete('/resumes/{resume}', [ResumeController::class, 'destroy'])->name('resumes.destroy');

        Route::get('/portfolio', [SeekerController::class, 'portfolio'])->name('portfolio');
        Route::post('/portfolio', [SeekerController::class, 'savePortfolio'])->name('portfolio.store');
        Route::put('/portfolio/{item}', [SeekerController::class, 'savePortfolio'])->name('portfolio.update');
        Route::delete('/portfolio/{item}', [SeekerController::class, 'deletePortfolio'])->name('portfolio.destroy');

        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::post('/jobs/{job}/apply', [ApplicationController::class, 'store'])->name('applications.store');
        Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('applications.withdraw');
        Route::post('/applications/{application}/unmask/approve', [ApplicationController::class, 'approveUnmask'])->name('applications.unmask.approve');
        Route::post('/applications/{application}/unmask/decline', [ApplicationController::class, 'declineUnmask'])->name('applications.unmask.decline');
    });

    // Employer portal
    Route::middleware('role:employer')->prefix('employer')->name('employer.')->group(function () {
        Route::get('/company', [EmployerController::class, 'company'])->name('company');
        Route::put('/company', [EmployerController::class, 'saveCompany']);
        Route::get('/', [EmployerController::class, 'dashboard'])->middleware('company')->name('dashboard');
    });

    // Vacancy management: the owning employer or the Career Center (admin) encoding on its behalf
    Route::middleware(['role:employer,admin', 'company'])->prefix('employer')->name('employer.')->group(function () {
        Route::get('/jobs/create', [EmployerController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [EmployerController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{job}/edit', [EmployerController::class, 'edit'])->name('jobs.edit');
        Route::put('/jobs/{job}', [EmployerController::class, 'update'])->name('jobs.update');
        Route::post('/jobs/{job}/toggle', [EmployerController::class, 'toggle'])->name('jobs.toggle');
        Route::post('/skills/suggest', [EmployerController::class, 'suggestSkills'])->name('skills.suggest');
        Route::get('/jobs/{job}/applicants', [EmployerController::class, 'applicants'])->name('applicants');
        Route::get('/applications/{application}', [EmployerController::class, 'applicant'])->name('applicant');
        Route::post('/applications/{application}/shortlist', [EmployerController::class, 'shortlist'])->name('shortlist');
        Route::post('/applications/{application}/interview', [EmployerController::class, 'requestInterview'])->name('interview');
        Route::get('/applications/{application}/resume', [EmployerController::class, 'downloadResume'])->name('resume');
    });

    // Administrator portal
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
        Route::get('/companies', [AdminController::class, 'companies'])->name('companies');
        Route::post('/companies', [AdminController::class, 'storeCompany'])->name('companies.store');
        Route::get('/vacancies', [AdminController::class, 'vacancies'])->name('vacancies');
        Route::post('/jobs/{job}/approve', [AdminController::class, 'approveJob'])->name('jobs.approve');
        Route::post('/jobs/{job}/reject', [AdminController::class, 'rejectJob'])->name('jobs.reject');
        Route::get('/skills', [AdminController::class, 'skills'])->name('skills');
        Route::post('/skills', [AdminController::class, 'saveSkill'])->name('skills.store');
        Route::put('/skills/{skill}', [AdminController::class, 'saveSkill'])->name('skills.update');
        Route::delete('/skills/{skill}', [AdminController::class, 'deleteSkill'])->name('skills.destroy');
    });
});
