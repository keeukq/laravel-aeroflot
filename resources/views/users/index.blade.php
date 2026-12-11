@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')
    <h1 class="mb-4">Пользователи</h1>

    <div class="list-group">
        @foreach ($users as $user)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('users.planes', $user->username) }}" class="fw-semibold">{{ $user->name }}</a>
                    <span class="text-body-secondary">{{ '@' . $user->username }}</span>
                    <span class="badge {{ $user->is_admin ? 'text-bg-dark' : 'text-bg-light' }}">
                        {{ $user->is_admin ? 'Администратор' : 'Пользователь' }}
                    </span>
                    <div class="text-body-secondary small">Самолётов: {{ $user->planes_count }}</div>
                </div>

                @unless ($user->is(auth()->user()))
                    <form method="POST" action="{{ route($user->is_friend ? 'friends.destroy' : 'friends.store', $user->username) }}">
                        @csrf
                        @method($user->is_friend ? 'DELETE' : 'PUT')
                        <button type="submit" class="btn btn-sm {{ $user->is_friend ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                            {{ $user->is_friend ? 'Удалить из друзей' : 'Добавить в друзья' }}
                        </button>
                    </form>
                @endunless
            </div>
        @endforeach
    </div>
@endsection
