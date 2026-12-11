<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Токен нужен Laravel для защиты форм; JS тоже может его использовать --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Аэрофлот — Самолётный парк') · ЛР №5</title>
    {{-- Файлы, которые собрал Laravel Mix (лежат в public/) --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>

{{-- ШАПКА: компонент Navbar --}}
<nav class="navbar navbar-dark site-navbar">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('planes.index') }}">
            <img src="{{ asset('images/aeroflot.png') }}" alt="Логотип Аэрофлот" class="site-logo">
            Аэрофлот
        </a>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @auth
                <span class="text-white">{{ '@' . auth()->user()->username }}</span>
                <a class="btn btn-sm btn-outline-light" href="{{ route('planes.index') }}">Мои самолёты</a>
                <a class="btn btn-sm btn-outline-light" href="{{ route('planes.feed') }}">Лента друзей</a>
                <a class="btn btn-sm btn-outline-light" href="{{ route('users.index') }}">Пользователи</a>
                @can('create', \App\Models\Plane::class)
                    <a class="btn btn-sm btn-primary" href="{{ route('planes.create') }}">Добавить</a>
                @endcan
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-light" type="submit">Выйти</button>
                </form>
            @else
                <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Войти</a>
                <a class="btn btn-sm btn-primary" href="{{ route('register') }}">Регистрация</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container my-4">
    @foreach (['status' => 'success', 'error' => 'danger'] as $key => $variant)
        @if (session($key))
            <div class="alert alert-{{ $variant }} alert-dismissible fade show" role="alert">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
            </div>
        @endif
    @endforeach

    {{-- Сюда каждая страница вставляет своё содержимое --}}
    @yield('content')
</main>

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
