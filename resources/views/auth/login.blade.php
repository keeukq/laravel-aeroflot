@extends('layouts.app')

@section('title', 'Вход')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <h1 class="mb-4">Вход</h1>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Электронная почта</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email"
                           type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Пароль</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password"
                           type="password" name="password" autocomplete="current-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" id="remember" type="checkbox" name="remember" @checked(old('remember'))>
                    <label class="form-check-label" for="remember">Запомнить меня</label>
                </div>

                <button class="btn btn-primary" type="submit">Войти</button>
                <a href="{{ route('register') }}" class="btn btn-link">Создать аккаунт</a>
            </form>
        </div>
    </div>
@endsection
