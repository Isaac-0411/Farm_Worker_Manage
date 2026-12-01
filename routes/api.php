<?php

use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\WorkerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/workers', [WorkerController::class, 'index'])->name('workers.index');
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
});
