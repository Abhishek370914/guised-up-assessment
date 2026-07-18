<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\InteractionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->post('/posts', [PostController::class, 'store']);
Route::middleware('auth:sanctum')->get('/feed', [FeedController::class, 'index']);
Route::middleware('auth:sanctum')->get('/search', [SearchController::class, 'search']);
Route::middleware('auth:sanctum')->post('/interactions', [InteractionController::class, 'store']);