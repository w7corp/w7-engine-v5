<?php

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], 'message/{platform}', static function (): Response {
    return response('', 501);
})->whereNumber('platform')->name('message');
