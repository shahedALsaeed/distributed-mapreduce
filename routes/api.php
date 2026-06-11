<?php

use App\Http\Controllers\MapReduceController;
use Illuminate\Support\Facades\Route;

// مسار السيرفر الرئيسي (Master) لاستقبال النص ومعالجته
Route::post('/process-text', [MapReduceController::class, 'masterProcess']);

// مسار السيرفرات الفرعية (Workers) لتنفيذ عملية الـ Map على جزء من النص
Route::post('/map-worker', [MapReduceController::class, 'workerMap']);