<?php

use App\Http\Controllers\PlaneCommentController;
use App\Http\Controllers\PlaneController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/planes');

Route::middleware('auth')->group(function () {
    Route::get('/users', [PlaneController::class, 'users'])->name('users.index');
    Route::get('/users/{user:username}/planes', [PlaneController::class, 'byUser'])->name('users.planes');
    Route::get('/users/id/{user}/planes', function (User $user) {
        return redirect()->route('users.planes', $user->username);
    })->whereNumber('user')->name('users.planes.by-id');

    Route::patch('/planes/{plane}/restore', [PlaneController::class, 'restore'])
        ->withTrashed()->name('planes.restore');
    Route::delete('/planes/{plane}/force', [PlaneController::class, 'forceDelete'])
        ->withTrashed()->name('planes.force-delete');
    Route::post('/planes/{plane}/comments', [PlaneCommentController::class, 'store'])->name('planes.comments.store');
    Route::resource('planes', PlaneController::class)->withTrashed(['show']);
});

require __DIR__ . '/auth.php';
