<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/{publicId}', function (string $publicId) {
    return view('checkout', ['publicId' => $publicId]);
})->whereUuid('publicId')->name('checkout.show');
