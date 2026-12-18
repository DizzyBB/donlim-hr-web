<?php

use App\Http\Controllers\CandidatePortalController;
use App\Http\Controllers\RecruitmentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Portal Kandidat (autentikasi via Backend HR API + session)
Route::prefix('kandidat')->name('kandidat.')->group(function () {
    Route::get('/masuk', [CandidatePortalController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [CandidatePortalController::class, 'login'])->name('login.submit');
    Route::get('/daftar', [CandidatePortalController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [CandidatePortalController::class, 'register'])->name('register.submit');
    Route::post('/daftar/verify-otp', [CandidatePortalController::class, 'verifyOtp'])->name('register.verify-otp');
    Route::post('/daftar/resend-otp', [CandidatePortalController::class, 'resendOtp'])->name('register.resend-otp');
    Route::post('/daftar/batal-otp', [CandidatePortalController::class, 'cancelOtp'])->name('register.cancel-otp');
    Route::post('/daftar/google-verify-otp', [CandidatePortalController::class, 'verifyGoogleOtp'])->name('register.google-verify-otp');
    Route::post('/daftar/google-resend-otp', [CandidatePortalController::class, 'resendGoogleOtp'])->name('register.google-resend-otp');
    Route::post('/daftar/google-complete', [CandidatePortalController::class, 'completeGoogleRegister'])->name('register.google-complete');
    Route::get('/auth/google', [CandidatePortalController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [CandidatePortalController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/', [CandidatePortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/lamaran', [CandidatePortalController::class, 'lamaran'])->name('lamaran');
    Route::get('/lowongan', [CandidatePortalController::class, 'lowongan'])->name('lowongan');
    Route::get('/pemberkasan', [CandidatePortalController::class, 'pemberkasan'])->name('pemberkasan');
    Route::get('/psikotes', [CandidatePortalController::class, 'psikotes'])->name('psikotes');
    Route::get('/profil', [CandidatePortalController::class, 'profil'])->name('profil');
    Route::post('/lamar', [CandidatePortalController::class, 'submitLamaran'])->name('lamar.submit');
    Route::post('/pemberkasan', [CandidatePortalController::class, 'submitPemberkasan'])->name('pemberkasan.submit');
    Route::post('/profil', [CandidatePortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/keluar', [CandidatePortalController::class, 'logout'])->name('logout');
});

Route::get('/karier', [RecruitmentController::class, 'karier'])->name('karier');
Route::get('/karier/lamar', [RecruitmentController::class, 'lamar'])->name('karier.lamar');
Route::post('/karier/lamar', [RecruitmentController::class, 'submitLamaran'])->name('karier.lamar.submit');
Route::get('/psikotes', [RecruitmentController::class, 'psikotes'])->name('psikotes');
Route::post('/psikotes/start', [RecruitmentController::class, 'startPsikotes'])->name('psikotes.start');
Route::post('/psikotes/cancel', [RecruitmentController::class, 'cancelPsikotes'])->name('psikotes.cancel');
Route::post('/psikotes/submit', [RecruitmentController::class, 'submitPsikotes'])->name('psikotes.submit');
Route::get('/magang', [RecruitmentController::class, 'magang'])->name('magang');
Route::get('/kemitraan-kampus', [RecruitmentController::class, 'kemitraanKampus'])->name('kemitraan-kampus');
Route::post('/kemitraan-kampus/proposal', [RecruitmentController::class, 'submitProposalKemitraan'])->name('kemitraan-kampus.proposal.submit');
Route::post('/kontak', [RecruitmentController::class, 'submitKontak'])->name('kontak.submit');
Route::get('/kontak/status', [RecruitmentController::class, 'cekStatusKontak'])->name('kontak.status');
Route::inertia('/proses-rekrutmen', 'recruitment/proses-rekrutmen')->name('proses-rekrutmen');
Route::get('/berita', [RecruitmentController::class, 'berita'])->name('berita');
Route::get('/berita/{slug}', [RecruitmentController::class, 'beritaDetail'])->name('berita.detail');
Route::get('/status-lamaran', [RecruitmentController::class, 'statusLamaran'])->name('status-lamaran');
Route::redirect('/pemberkasan-mcu', '/kandidat/profil')->name('pemberkasan-mcu');
Route::redirect('/login-assessment', '/psikotes')->name('login-assessment');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
