<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

//@Routes pour l'authentification et la gestion des sessions
Route::post('/login', [UserController::class, 'authenticateUser']);
Route::post('/change-temporary-password', [UserController::class, 'changeTemporaryPassword']);
//@Routes pour la gestion des utilisateurs
Route::middleware(['auth:sanctum', 'isAdmin'])->group(function(){
    Route::get('/list-users', [UserController::class, 'listUsers']);
    Route::get('/get-user/{id}', [UserController::class, 'getUser']);
    Route::post('/create-user',[UserController::class,'createUser']);
    Route::put('update-user/{id}', [UserController::class, 'updateUser']);
    Route::put('toggle-user-status/{id}', [UserController::class, 'toggleUserStatus']);
    Route::delete('delete-user/{id}', [UserController::class, 'deleteUser']);
});


//@Routes protégées
Route::middleware('auth:sanctum')->group(function(){
    Route::post('/logout', [UserController::class, 'logoutUser']);
    Route::get('/profile', [UserController::class, 'getProfileUser']);
    Route::post('/change-password', [UserController::class, 'changePassword']);
    Route::put('/update-profile', [UserController::class, 'changeProfile']);
});
