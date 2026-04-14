<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\Imports;
Route::get('/admin/imports', [Imports::class, 'index'])->name('admin.imports.index')->middleware('auth');
Route::post('/admin/imports/students/upload', [\App\Http\Controllers\Admin\Imports::class, 'upload'])
  ->name('admin.imports.students.upload')->middleware('auth');

use App\Http\Controllers\Admin\Results;
Route::get('/admin/elections/{election}/results', [Results::class, 'show'])
    ->name('admin.elections.results')->middleware('auth');
Route::post('/admin/elections/{election}/results/print', [Results::class, 'print'])
    ->name('admin.elections.results.print')->middleware('auth');

use App\Http\Controllers\User\UserDashboardController;
Route::get('/user/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard')->middleware('auth:voter');
Route::post('/user/vote', [UserDashboardController::class, 'store'])->name('user.vote.store')->middleware('auth:voter');
Route::get('/user/vote/summary', [UserDashboardController::class, 'summary'])->name('user.vote.summary')->middleware('auth:voter');
Route::post('/user/vote/verify-fingerprint', [UserDashboardController::class, 'verifyFingerprintBeforeVote'])
    ->middleware('auth:voter')
    ->name('user.vote.verify-fingerprint');

 
use App\Http\Controllers\Auth\FingerprintLoginController;
Route::get('/fingerprint/login', [FingerprintLoginController::class, 'show'])->name('fingerprint.login');
Route::post('/fingerprint/login', [FingerprintLoginController::class, 'store'])->name('fingerprint.login.store');
Route::post('/fingerprint/scan-verify', [FingerprintLoginController::class, 'ajaxScanVerify'])->name('fingerprint.scan.verify');

use App\Http\Controllers\Auth\FingerprintRegisterController;

Route::get('/fingerprint/register', [FingerprintRegisterController::class, 'show'])
  ->name('fingerprint.register');

Route::post('/fingerprint/register', [FingerprintRegisterController::class, 'store'])
  ->name('fingerprint.register.store');
Route::post('/fingerprint/scan-enroll', [FingerprintRegisterController::class, 'ajaxScanEnroll'])->name('fingerprint.scan.enroll');

Route::post('/fingerprint/delete', [FingerprintRegisterController::class, 'deleteFingerprint'])
  ->name('fingerprint.delete');

Route::post('/fingerprint/logout', [FingerprintLoginController::class, 'logoutvoter'])
    ->name('fingerprint.logout');

use App\Http\Controllers\Admin\CandidatesController;
Route::get('/admin/candidates', [CandidatesController::class, 'index'])->name('admin.candidates.index')->middleware('auth');
Route::post('/admin/candidates/partylist', [CandidatesController::class, 'storeParty'])->name('admin.candidates.storeParty')->middleware('auth');
Route::post('/admin/candidates', [CandidatesController::class, 'store'])->name('admin.candidates.store')->middleware('auth');


use App\Http\Controllers\Admin\ElectionController;

Route::put('/admin/elections/{election}', [ElectionController::class, 'update'])->name('admin.elections.update')->middleware('auth');
Route::get('/elections/recovery-phrase', [ElectionController::class, 'recoveryPhrase'])->name('admin.elections.recovery-phrase');
Route::post('/admin/elections', [ElectionController::class, 'store'])->name('admin.elections.store')->middleware('auth');
Route::get('/admin/elections', [ElectionController::class, 'index'])->name('admin.elections.index')->middleware('auth');
Route::delete('/admin/elections/{election}', [ElectionController::class, 'destroy'])
    ->name('admin.elections.destroy')->middleware('auth');


use App\Http\Controllers\Admin\SchoolYearController;
Route::post('/admin/school-years', [SchoolYearController::class, 'store'])->name('admin.school-years.store')->middleware('auth');    

use App\Http\Controllers\Admin\DashboardController;

Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard')->middleware('auth');

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\InputPasswordResetController;

Route::get('/input-password/reset', [InputPasswordResetController::class, 'show'])
    ->name('input_password.reset');

Route::post('/input-password/reset', [InputPasswordResetController::class, 'store'])
    ->name('input_password.reset.store');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

Route::get('/', function () {
    return view('welcome');
})->name('welcome');