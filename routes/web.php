<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// guest
Route::get('/guest', [GuestController::class, 'index'])
    ->name('guest');

// Routes Pertemuan 5: Form Pertanyaan, Respon & Redirect with Flash Data
Route::get('/question', [QuestionController::class, 'create'])
    ->name('question.create');
Route::get('/home', [QuestionController::class, 'create'])
    ->name('home');
Route::post('/question/store', [QuestionController::class, 'store'])
    ->name('question.store');
Route::get('/question/respon', [QuestionController::class, 'respon'])
    ->name('question.respon');

// auth
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
Route::redirect('/auth', '/login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::get('/auth/redirect-google', [AuthController::class, 'redirectToGoogle'])->name('redirect.google');
Route::get('/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');

// admin
Route::middleware(['checkislogin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('auth.logout');
    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::middleware(['checkrole:Admin,Staff'])->group(function () {
        Route::resource('items', ItemController::class);
        Route::resource('categories', CategoryController::class);
    });

    Route::middleware(['checkrole:Admin'])->group(function () {
        Route::resource('user', UserController::class);
    });
});
