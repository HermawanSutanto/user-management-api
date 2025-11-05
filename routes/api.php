<?php

use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;


Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/user', [UserController::class, 'getAuthenticatedUser']);

    Route::get('/users', [UserController::class, 'index']); 
    Route::get('/users/{user}', [UserController::class, 'show']); 

    
    Route::post('/users/{user}', [UserController::class, 'update']);
});