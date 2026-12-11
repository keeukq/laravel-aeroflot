@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
    <h1 class="mb-4">Пользователи</h1>

    <div class="list-group">
        @foreach ($users as $user)
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2"
               href="{{ route('users.planes', $user->username) }}">
                <span>
                    {{ $user->name }}
                    <span class="text-body-secondary">{{ '@' . $user->username }}</span>
                    <span class="badge {{ $user->is_admin ? 'text-bg-dark' : 'text-bg-light' }}">
                        {{ $user->is_admin ? 'Администратор' : 'Пользователь' }}
                    </span>
                </span>
                <span class="text-body-secondary">Самолётов: {{ $user->planes_count }}</span>
            </a>
        @endforeach
    </div>
@endsection
