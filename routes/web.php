<?php

use App\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

// Public help guides for parents and teachers.
Route::get('/guide/{audience}', [GuideController::class, 'show'])
    ->whereIn('audience', GuideController::GUIDES)
    ->name('guide');
Route::redirect('/guide', '/guide/parent');
// Any other spelling (/guides/…, /Guide/Parents, /guide/teachers) → canonical URL.
Route::get('/{prefix}/{audience?}', [GuideController::class, 'alias'])
    ->where('prefix', '[Gg][Uu][Ii][Dd][Ee][Ss]?')
    ->where('audience', '[A-Za-z]+/?');

/*
| The Vue SPA owns every other non-API path (/login, /student/*, /teacher/*,
| /admin/*, /legal/*). Laravel serves a single shell view that loads the Vite build.
*/
Route::view('/{any?}', 'app')
    ->where('any', '(?!api/|api$|sanctum/|up$|storage/|(?i:guides?)(/|$)).*')
    ->name('spa');
