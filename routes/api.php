<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AuthController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post("/login",[AuthController::class,'loginUser']);
Route::post("register",[AuthController::class,'registeruser']);


Route::get("/orders",[OrderController::class,'OrderIndex']);
Route::post("/orders",[OrderController::class,'OrderStore']);
Route::patch("/orders/{id}/cancel",[OrderController::class,'OrderCancel']);

Route::get("/orders/report",[OrderController::class,'OrderReport']);

