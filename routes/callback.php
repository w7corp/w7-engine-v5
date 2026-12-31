<?php

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], 'message/{callbackPlatform}', static function (): Response {
    return response('', 501);
})->where('callbackPlatform', '[a-zA-Z0-9]{10,12}')->name('message');
