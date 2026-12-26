<?php

use App\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

// Public help guides for parents and teachers.
Route::get('/guide/{audience}', [GuideController::class, 'show'])
    ->whereIn('audience', GuideController::GUIDES)
    ->name('guide');
Route::redirect('/guide', '/guide/parent');

/*
| The Vue SPA owns every other non-API path (/login, /student/*, /teacher/*,
| /admin/*, /legal/*). Laravel serves a single shell view that loads the Vite build.
*/
Route::view('/{any?}', 'app')
    ->where('any', '(?!api/|api$|sanctum/|up$|storage/|guide/|guide$).*')
    ->name('spa');
