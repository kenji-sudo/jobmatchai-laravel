<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/token', [ApiController::class, 'token']);
Route::get('/jobs', [ApiController::class, 'jobs']);
Route::get('/jobs/{job}', [ApiController::class, 'job']);

Route::middleware(['auth:sanctum', 'active', 'verified'])->group(function () {
    Route::delete('/auth/token', [ApiController::class, 'revoke']);
    Route::get('/me', [ApiController::class, 'me']);
    Route::get('/me/recommendations', [ApiController::class, 'recommendations'])->middleware('role:job_seeker');
});
