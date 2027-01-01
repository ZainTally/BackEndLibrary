<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordManagement;
use App\Http\Controllers\ReportsController;

use Illuminate\Support\Facades\Route;

Route::post('register' , [AuthController::class , 'register']);
Route::post('register/verify' , [AuthController::class , 'verfiyRegisteration']);
Route::post('login' , [AuthController::class , 'login']);
Route::post('logout' , [AuthController::class , 'logout'])->middleware('auth:sanctum');



Route::get('books' , [BookController::class , 'index'])->middleware('auth:sanctum');
Route::post('books',[BookController::class, 'store'])->middleware('auth:sanctum');
Route::get('books/search',[BookController::class, 'searchBooks'])->middleware('auth:sanctum');
Route::get('books/{book}',[BookController::class, 'show'])->middleware('auth:sanctum');
Route::put('books/{book}/edit',[BookController::class, 'update'])->middleware('auth:sanctum');



Route::post('orders',[OrderController::class, 'store'])->middleware('auth:sanctum');
Route::get('orders',[OrderController::class, 'index'])->middleware('auth:sanctum');
Route::get('orders/{order}',[OrderController::class, 'show'])->middleware('auth:sanctum');
Route::post('orders/{order}/payment',[OrderController::class, 'payment'])->middleware('auth:sanctum');
Route::get('orders/{order}/image',[OrderController::class, 'showPayment'])->middleware('auth:sanctum');
Route::put('orders/{order}/paid',[OrderController::class, 'paid'])->middleware('auth:sanctum');
/*
Route::post('orders/{order}/send',[OrderController::class, 'send'])->middleware('auth:sanctum');
Route::post('orders/{order}/deliver',[OrderController::class, 'deliver'])->middleware('auth:sanctum');
Route::post('orders/{order}/reject',[OrderController::class, 'reject'])->middleware('auth:sanctum');
*/
Route::post('orders/{order}/updateStatus',[OrderController::class, 'updateStatus'])->middleware('auth:sanctum');




Route::get('favorites' , [BookController::class , 'getFavorites'])->middleware('auth:sanctum');
Route::post('favorites' , [BookController::class , 'addFavorite'])->middleware('auth:sanctum');



Route::get('reports/orders' , [ReportsController::class , 'OrdersReport'])->middleware('auth:sanctum');
Route::get('reports/users' , [ReportsController::class , 'TopUsersReport'])->middleware('auth:sanctum');
Route::get('reports/global' , [ReportsController::class, 'globalReport'])->middleware('auth:sanctum');




Route::post('forgetPassword' , [PasswordManagement::class , 'sendOTPCode']);
Route::post('forgetPassword/sendCode' , [PasswordManagement::class , 'verifyOTPCode']);
Route::post('resetPassword' , [PasswordManagement::class , 'resetPassword']);


Route::get('categories' , [BookController::class , 'getCategories'])->middleware('auth:sanctum');