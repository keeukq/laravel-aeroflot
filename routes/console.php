<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:list', function () {
    $users = User::query()->orderBy('id')->get(['id', 'name', 'username', 'is_admin']);

    $this->table(['ID', 'Имя', 'Ник', 'Роль'], $users->map(fn (User $user) => [
        $user->id,
        $user->name,
        $user->username,
        $user->is_admin ? 'Администратор' : 'Пользователь',
    ])->all());
})->purpose('Показать всех пользователей и их роли');
