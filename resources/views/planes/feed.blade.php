@extends('layouts.app')

@section('title', 'Лента друзей')

@section('content')
    <h1 class="mb-4">Лента друзей</h1>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @forelse ($planes as $plane)
            <div class="col">
                <article class="card h-100">
                    <img src="{{ $plane->image_url }}" class="card-img-top bg-white"
                         alt="{{ $plane->brand }} {{ $plane->model }}">
                    <div class="card-body">
                        <h2 class="h5 card-title">
                            <a href="{{ route('planes.show', $plane) }}">{{ $plane->brand }} {{ $plane->model }}</a>
                        </h2>
                        <p class="mb-1">{{ $plane->tail_number }}</p>
                        <a href="{{ route('users.planes', $plane->user->username) }}">
                            {{ $plane->user->name }} {{ '@' . $plane->user->username }}
                        </a>
                        <time class="d-block text-body-secondary small mt-1" datetime="{{ $plane->created_at->toIso8601String() }}">
                            {{ $plane->created_at->format('d.m.Y H:i') }}
                        </time>
                    </div>
                </article>
            </div>
        @empty
            <div class="col">
                <p>В ленте пока нет самолётов друзей.</p>
                <a class="btn btn-outline-primary" href="{{ route('users.index') }}">Открыть пользователей</a>
            </div>
        @endforelse
    </div>
@endsection
