<?php

use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('editor.index');
    })->name('dashboard');

    Route::get('/validation', function () {
        return redirect()->route('editor.index');
    })->name('validation.index');
    Route::post('/validation', [App\Http\Controllers\ValidationController::class, 'validateJson'])->name('validation.check');

    Route::get('/editor', [App\Http\Controllers\EditorController::class, 'index'])->name('editor.index');
    Route::post('/editor/validate', [App\Http\Controllers\EditorController::class, 'validateAndLoad'])->name('editor.validate');
    Route::post('/editor/consistency', [App\Http\Controllers\EditorController::class, 'checkConsistency'])->name('editor.consistency');
    Route::post('/editor/generate', [App\Http\Controllers\EditorController::class, 'generate'])->name('editor.generate');
    Route::post('/editor/create-resource', [App\Http\Controllers\EditorController::class, 'createResource'])->name('editor.create_resource');
    Route::get('/editor/profile/{id}/permissions', [App\Http\Controllers\EditorController::class, 'getProfilePermissions'])->name('editor.profile_permissions');
    Route::post('/editor/fix-database', [App\Http\Controllers\EditorController::class, 'generateInactivateQueries'])->name('editor.fix_database');
    Route::post('/editor/delete-wms', [App\Http\Controllers\EditorController::class, 'generateDeleteWmsQueries'])->name('editor.delete_wms');
});
