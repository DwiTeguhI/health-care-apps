<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Route::prefix('pages')->middleware(['auth'])->group(function () {
    Volt::route('/dashboard', 'pages.dashboard')
        ->name('dashboard');

    Volt::route('/profile', 'pages.profile')
        ->name('profile');

    Volt::route('/departments', 'pages.department-manager')
        ->name('departments');

    Volt::route('/services', 'pages.services-manager')
        ->name('services');

    Volt::route('/inventory', 'pages.inventory-manager')
        ->name('inventory');

    Volt::route('/schedules', 'pages.schedules-manager')
        ->name('schedules');

    Volt::route('/appointments', 'pages.appointments-manager')
        ->name('appointments');

    Volt::route('/emr', 'pages.emr-manager')
        ->name('emr');

    Volt::route('/landing', 'pages.landing-manager')
        ->name('landing');

    Volt::route('/employees', 'pages.employee-manager')
        ->name('employees');

    Volt::route('/patients', 'pages.patient-manager')
        ->name('patients');

    Volt::route('/reports', 'pages.reports-manager')
        ->name('reports');

    Route::get('/export/emr/{record}', [\App\Http\Controllers\ExportController::class, 'exportEMR'])
        ->name('export.emr');
    Route::get('/export/invoice/{transaction}', [\App\Http\Controllers\ExportController::class, 'exportInvoice'])
        ->name('export.invoice');
    Route::get('/export/report/{type}', [\App\Http\Controllers\ExportController::class, 'exportReport'])
        ->name('export.report');
});

// Route::view('dashboard', 'dashboard')
//     ->middleware(['auth', 'verified'])
//     ->name('dashboard');

// Route::view('profile', 'profile')
//     ->middleware(['auth'])
//     ->name('profile');

require __DIR__.'/auth.php';
