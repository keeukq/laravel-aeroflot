@extends('layouts.app')

@section('title', 'Регистрация')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <h1 class="mb-4">Регистрация</h1>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Имя</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name"
                           type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Имя пользователя</label>
                    <input class="form-control @error('username') is-invalid @enderror" id="username"
                           type="text" name="username" value="{{ old('username') }}" autocomplete="username"
                           maxlength="32" pattern="[a-z][a-z0-9_\-]{2,31}" aria-describedby="username-hint" required>
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text" id="username-hint">От 3 до 32 символов. Начните со строчной латинской буквы.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Электронная почта</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email"
                           type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Пароль</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password"
                           type="password" name="password" autocomplete="new-password" minlength="8" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Повторите пароль</label>
                    <input class="form-control" id="password_confirmation" type="password"
                           name="password_confirmation" autocomplete="new-password" minlength="8" required>
                </div>

                <button class="btn btn-primary" type="submit">Зарегистрироваться</button>
                <a href="{{ route('login') }}" class="btn btn-link">Уже есть аккаунт</a>
            </form>
        </div>
    </div>
@endsection
