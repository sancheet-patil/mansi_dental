<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', 'AuthController@showLogin')->name('login');
    Route::post('/login', 'AuthController@login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', 'AuthController@logout')->name('logout');

    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', 'DashboardController@dashboard')->name('dashboard');

    Route::prefix('doctor')->group(function () {
        Route::get('/list', 'DoctorController@index')->name('doctor.list');
        Route::post('/save', 'DoctorController@save')->name('doctor.save');
        Route::post('/update', 'DoctorController@update')->name('doctor.update');
        Route::post('/delete', 'DoctorController@delete')->name('doctor.delete');
        Route::post('/invoice', 'DoctorController@invoice')->name('doctor.invoice');
    });

    Route::prefix('patient')->group(function () {
        Route::get('/list', 'PatientController@index')->name('patient.list');
        Route::get('/add_patient', 'PatientController@addView')->name('patient.addView');
        Route::post('/save', 'PatientController@save')->name('patient.save');
        Route::post('/update', 'PatientController@update')->name('patient.update');
        Route::post('/delete', 'PatientController@delete')->name('patient.delete');
        Route::get('/qrcode/{id}', 'PatientController@qrcode')->name('patient.qrcode');
    });

    Route::prefix('work_item')->group(function () {
        Route::get('/list', 'WorkController@index')->name('work_item.list');
        Route::post('/save', 'WorkController@save')->name('work_item.save');
        Route::post('/update', 'WorkController@update')->name('work_item.update');
        Route::post('/delete', 'WorkController@delete')->name('work_item.delete');
    });

    Route::prefix('tooth_shade')->group(function () {
        Route::get('/list', 'ShadeController@index')->name('tooth_shade.list');
        Route::post('/save', 'ShadeController@save')->name('tooth_shade.save');
        Route::post('/update', 'ShadeController@update')->name('tooth_shade.update');
        Route::post('/delete', 'ShadeController@delete')->name('tooth_shade.delete');
    });
});
