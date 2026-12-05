<?php

use App\Http\Controllers\Api\StageController;
use Illuminate\Support\Facades\Route;

Route::get('/stages', StageController::class)->name('api.stages');
