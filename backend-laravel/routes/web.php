<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
});

Route::view('/login', 'login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/terminal', 'terminal')->name('terminal');
Route::view('/monitor', 'monitor')->name('monitor');
Route::view('/registrasi-wajah', 'registrasi_wajah')->name('registrasi-wajah');
Route::view('/siswa', 'siswa')->name('siswa');
Route::view('/guru', 'guru')->name('guru');
Route::view('/kelas', 'kelas')->name('kelas');
Route::view('/laporan', 'laporan')->name('laporan');
