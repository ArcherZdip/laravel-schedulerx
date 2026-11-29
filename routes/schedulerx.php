<?php

use Illuminate\Support\Facades\Route;
use Archerzdip\Schedulerx\Http\Controllers\DispatchController;

Route::post('/', DispatchController::class)->name('schedulerx.dispatch');