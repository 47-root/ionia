<?php

use App\Http\Controllers\BalanceController;
use App\Http\Controllers\CoingeckoController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\BlockchainController;
use App\Http\Controllers\SwapController;



Route::post('/create', [AuthController::class, 'create']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/users', [AuthController::class, 'getUsers']);

//protected routes test
Route::middleware('auth:api')->get('/me', [AuthController::class, 'me']);
Route::middleware('auth:api')->post('/logout', [AuthController::class, 'logout']);
Route::middleware('auth:api')->post('/wallet/create', [WalletController::class, 'create']);
Route::middleware('auth:api')->get('/wallet/list', [WalletController::class, 'list']);


Route::get('/tokens', [UserController::class, 'tokens']);

Route::middleware(['auth:api'])->group(function () {
    Route::delete('/wallet/delete/{wallet_id}',[WalletController::class, 'delete'])->whereUuid('{wallet_id}');
    Route::post('/wallet/import', [WalletController::class, 'import']);
    Route::get('/blockchain/list', [BlockchainController::class, 'list']);
    Route::post('/blockchain/testurl/{name}', [BlockchainController::class, 'testurl']);
    Route::post('balance/test',[BalanceController::class,'getBalance']);
    Route::get('/gecko/test',[CoingeckoController::class,'ping']);
    Route::post('/tokens/list',[CoingeckoController::class,'listTokens']);
    Route::post('/swap/eth',[SwapController::class,'swapETH']);
    Route::get('/nodejs/test',[SwapController::class,'ping']);
    Route::post('/schedule/create',[ScheduleController::class, 'create']);
    Route::get('/schedule/list',[ScheduleController::class, 'list']);
    Route::get('/schedule/get/{schedule_id}',[ScheduleController::class, 'get'])->whereUuid('scheudle_id');
    Route::get('/wallet/balance/{wallet}/{chain}',[BalanceController::class, 'wallet_balance_update']);
});