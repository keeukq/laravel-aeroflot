<div class="col-md-6">
    <p class="form-label mb-1">Компоновка салона *</p>
    <p class="form-text mt-0 mb-2" id="cabin-hint">
        Укажите от 1 до 999 мест хотя бы в одном классе. Если класса нет, оставьте его поле пустым.
    </p>
    @if ($cabinVariants === [] && filled($plane->cabin))
        <p class="form-text">Сохранённая компоновка: {{ $plane->cabin }}. Укажите количество мест по классам.</p>
    @endif
    @error('cabin_seats')
        <div class="text-danger" role="alert">{{ $message }}</div>
    @enderror

    @foreach ([0, 1] as $variant)
        @if ($variant === 1)
            <details class="mt-2" id="alternate-cabin"
                     @if (array_filter((array) old('cabin_seats.1', $cabinVariants[1] ?? [])) || $errors->has('cabin_seats.1') || $errors->has('cabin_seats.1.*')) open @endif>
                <summary class="form-label">Второй вариант компоновки</summary>
        @endif
        <fieldset class="row g-2" @if ($variant === 0) id="primary-cabin" @endif
                  aria-describedby="cabin-hint"
                  aria-label="{{ $variant === 0 ? 'Основная компоновка салона' : 'Второй вариант компоновки салона' }}">
            @error("cabin_seats.$variant")
                <div class="col-12 text-danger">{{ $message }}</div>
            @enderror
            @foreach ($cabinClasses as $class => $label)
                @php
                    $field = "cabin_seats.$variant.$class";
                    $id = "cabin-$variant-$class";
                    $seats = old($field, $cabinVariants[$variant][$class] ?? '');
                @endphp
                <div class="col-4">
                    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
                    <input type="text" inputmode="numeric" maxlength="3" id="{{ $id }}"
                           name="cabin_seats[{{ $variant }}][{{ $class }}]"
                           value="{{ is_scalar($seats) ? $seats : '' }}"
                           pattern="{{ $seatCountPattern }}" data-entry-pattern="{{ $seatCountPattern }}"
                           class="form-control @error($field) is-invalid @enderror"
                           aria-describedby="cabin-hint {{ $id }}-error">
                    <div class="invalid-feedback" id="{{ $id }}-error">
                        @error($field)
                            {{ $message }}
                        @else
                            {{ $variant === 0 && $class === 'Y' ? 'Заполните хотя бы один класс числом от 1 до 999.' : 'Введите число от 1 до 999.' }}
                        @enderror
                    </div>
                </div>
            @endforeach
        </fieldset>
        @if ($variant === 1)
            </details>
        @endif
    @endforeach
</div>
