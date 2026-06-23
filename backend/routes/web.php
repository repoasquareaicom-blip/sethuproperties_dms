<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'DMS Laravel API is running',
        'health' => url('/api/health')
    ]);
});