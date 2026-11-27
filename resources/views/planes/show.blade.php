@extends('layouts.app')

@section('title', $plane->brand . ' ' . $plane->model)

@section('content')
    <h1 class="mb-4">{{ $plane->brand }} {{ $plane->model }}</h1>

    <div class="card">
        <div class="card-body">
            @include('planes._show')
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <a href="{{ $plane->user ? route('users.planes', $plane->user->username) : route('planes.index') }}" class="btn btn-outline-secondary">Назад к списку</a>
        @can('update', $plane)
            <a href="{{ route('planes.edit', $plane) }}" class="btn btn-primary">Изменить</a>
        @endcan
    </div>
@endsection
