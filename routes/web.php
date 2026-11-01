<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'API Backend System',
        'status' => 'online',
    ]);
});
