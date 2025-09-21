<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\AddminMiddleware;
use App\Http\Middleware\LocalizationMiddleware;

Route::middleware([AddminMiddleware::class])->group(function () {
    //products routes
    Route::post('/products/insert', [ProductController::class, 'InsertNewProduct']);
    Route::post('/products/update', [ProductController::class, 'UpdateProduct']);
    Route::delete('/products/delete', [ProductController::class, 'destroy']);
    //category routes
    Route::post('/categories/insert', [CategoryController::class, 'InsertNewCategory']);
    Route::post('/categories/update', [CategoryController::class, 'UpdateCategory']);
    Route::delete('/categories/delete', [CategoryController::class, 'destroy']);
});


Route::middleware([LocalizationMiddleware::class])->group(function () {
    Route::get('/categories/ViewAllCategory', [CategoryController::class, 'ViewAllCategory']);
    Route::get('/products/ViewAllProducts', [ProductController::class, 'ViewAllProducts']);
    Route::get('/categories/show', [CategoryController::class, 'show']);
    Route::get('/products/show', [ProductController::class, 'show']);
});
Route::post('login', [AdminController::class, 'login']);
