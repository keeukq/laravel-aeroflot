@extends('layouts.app')

@section('content')
    <h1 class="mb-2">{{ $owner->is(auth()->user()) ? 'Мои самолёты' : 'Самолёты пользователя ' . $owner->name }}</h1>
    <p class="text-body-secondary mb-4">{{ '@' . $owner->username }}</p>

    {{-- СЕТКА: сколько карточек в ряд на каждом breakpoint (xxxl — наш, от 1800px) --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-3 row-cols-xxl-4 row-cols-xxxl-5 g-4">
        @forelse ($planes as $plane)
            <div class="col">
                {{-- data-url и data-title читает JS, когда нужно открыть окно с подробностями --}}
                <div class="card h-100 plane-card"
                     data-url="{{ route('planes.show', $plane) }}"
                     data-title="{{ $plane->brand }} {{ $plane->model }}">
                    <img src="{{ $plane->image_url }}" class="card-img-top img-fluid"
                         alt="{{ $plane->brand }} {{ $plane->model }}">
                    <div class="card-body">
                        <h5 class="card-title">{{ $plane->model }}</h5>
                        @if ($plane->trashed())
                            <span class="badge text-bg-secondary mb-2">Удалён</span>
                        @endif
                        <h6 class="card-subtitle mb-2 text-body-secondary">{{ $plane->brand }}</h6>
                        <p class="card-text">
                            Бортовой номер: {{ $plane->tail_number }}<br>
                            Крейсерская скорость: {{ $plane->cruise_speed }} км/ч
                        </p>
                    </div>
                    @if (Gate::any(['update', 'delete', 'restore', 'forceDelete'], $plane))
                        <div class="card-footer d-flex flex-wrap gap-2">
                            @can('update', $plane)
                                <a href="{{ route('planes.edit', $plane) }}" class="btn btn-sm btn-dark">Изменить</a>
                            @endcan
                            @can('delete', $plane)
                                <form method="POST" action="{{ route('planes.destroy', $plane) }}"
                                      class="delete-form" data-name="{{ $plane->brand }} {{ $plane->model }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                                </form>
                            @endcan
                            @can('restore', $plane)
                                <form method="POST" action="{{ route('planes.restore', $plane) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-success">Восстановить</button>
                                </form>
                            @endcan
                            @can('forceDelete', $plane)
                                <form method="POST" action="{{ route('planes.force-delete', $plane) }}"
                                      class="delete-form" data-name="{{ $plane->brand }} {{ $plane->model }} без возможности восстановления">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Удалить навсегда</button>
                                </form>
                            @endcan
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p>Самолётов пока нет.</p>
        @endforelse
    </div>

    {{-- МОДАЛЬНОЕ ОКНО (одно; содержимое подгружает JS с адреса planes/{id}) --}}
    <div class="modal fade" id="planeModal" tabindex="-1" aria-labelledby="planeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="planeModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body"></div>
                <div class="modal-footer justify-content-between">
                    <small class="text-body-secondary">Переключение: клавиши ← и →</small>
                    <span id="planeCounter" class="badge text-bg-secondary"></span>
                </div>
            </div>
        </div>
    </div>
@endsection
