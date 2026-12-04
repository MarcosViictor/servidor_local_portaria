<?php

use App\Http\Controllers\Auth\LoginController;
use App\Livewire\AccessDashboard;
use App\Livewire\ConnectionSettings;
use App\Livewire\GatePanel;
use App\Livewire\GateSchedules;
use App\Livewire\StaffDirectory;
use App\Livewire\UserManagement;
use App\Livewire\VehicleLookup;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', fn () => redirect()->route('portaria'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::get('/portaria', GatePanel::class)->name('portaria');
    Route::get('/dashboard', AccessDashboard::class)->name('dashboard');
    Route::get('/funcionarios', StaffDirectory::class)->name('staff.index');
    Route::get('/veiculos', VehicleLookup::class)->name('vehicles');
    Route::get('/usuarios', UserManagement::class)->middleware('can:manage-users')->name('users');
    Route::get('/configuracoes', ConnectionSettings::class)
        ->middleware('can:manage-settings')->name('settings');
    Route::get('/agendamentos', GateSchedules::class)
        ->middleware('can:manage-settings')->name('schedules');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});
