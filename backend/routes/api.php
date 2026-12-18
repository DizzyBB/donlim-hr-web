<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RecruitmentApiController;
use App\Http\Controllers\Api\ResourceController;
use Illuminate\Support\Facades\Route;

$registerApiRoutes = function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => config('app.name') . ' Data Bank API',
        'version' => 'v1',
        'timestamp' => now('Asia/Jakarta')->toIso8601String(),
    ]));

    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/resources', [ResourceController::class, 'catalog']);

        // Dedicated BFF endpoints for public recruitment portal
        Route::get('/recruitment/lamaran-status', [RecruitmentApiController::class, 'lamaranStatus']);
        Route::get('/recruitment/candidate-overview', [RecruitmentApiController::class, 'candidateOverview']);
        Route::post('/recruitment/kandidat/register', [RecruitmentApiController::class, 'registerCandidate']);
        Route::post('/recruitment/kandidat/register/request-otp', [RecruitmentApiController::class, 'requestCandidateOtp']);
        Route::post('/recruitment/kandidat/register/verify-otp', [RecruitmentApiController::class, 'verifyCandidateOtp']);
        Route::post('/recruitment/kandidat/google-auth', [RecruitmentApiController::class, 'googleAuthCandidate']);
        Route::post('/recruitment/kandidat/google-auth/verify-otp', [RecruitmentApiController::class, 'verifyGoogleOtp']);
        Route::post('/recruitment/kandidat/google-auth/resend-otp', [RecruitmentApiController::class, 'resendGoogleOtp']);
        Route::get('/recruitment/kandidat/session-check/{id}', [RecruitmentApiController::class, 'checkCandidateSession']);
        Route::post('/recruitment/kandidat/login', [RecruitmentApiController::class, 'loginCandidate']);
        Route::match(['post', 'patch'], '/recruitment/kandidat/{id}', [RecruitmentApiController::class, 'updateCandidateProfile']);
        Route::post('/recruitment/psikotes/submit', [RecruitmentApiController::class, 'submitPsikotes']);

        $resourcePattern = implode('|', array_keys(ResourceController::RESOURCES));

        Route::get('/{resource}', [ResourceController::class, 'index'])
            ->where('resource', $resourcePattern);
        Route::post('/{resource}', [ResourceController::class, 'store'])
            ->where('resource', $resourcePattern);
        Route::get('/{resource}/{id}', [ResourceController::class, 'show'])
            ->where('resource', $resourcePattern);
        Route::match(['put', 'patch'], '/{resource}/{id}', [ResourceController::class, 'update'])
            ->where('resource', $resourcePattern);
        Route::delete('/{resource}/{id}', [ResourceController::class, 'destroy'])
            ->where('resource', $resourcePattern);
    });
};

// Mendukung prefix /api/v1/... maupun langsung /api/...
Route::prefix('v1')->group($registerApiRoutes);
$registerApiRoutes();
