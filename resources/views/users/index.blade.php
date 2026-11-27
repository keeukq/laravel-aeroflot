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
                    @if ($user->is_admin)
                        <span class="badge text-bg-dark">Администратор</span>
                    @endif
                </span>
                <span class="text-body-secondary">Самолётов: {{ $user->planes_count }}</span>
            </a>
        @endforeach
    </div>
@endsection
