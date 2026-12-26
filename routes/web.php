<?php

use Illuminate\Support\Facades\Route;

/*
| The Vue SPA owns every non-API path (/login, /student/*, /teacher/*, /admin/*,
| /legal/*). Laravel serves a single shell view that loads the Vite build.
*/
Route::view('/{any?}', 'app')
    ->where('any', '(?!api/|api$|sanctum/|up$|storage/).*')
    ->name('spa');
