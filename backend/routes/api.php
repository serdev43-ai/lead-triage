<?php

use App\Http\Controllers\WebFormController;
use Illuminate\Support\Facades\Route;

// Public endpoints: no session, no cookies.
Route::post('/leads', WebFormController::class)->middleware('throttle:20,1');
