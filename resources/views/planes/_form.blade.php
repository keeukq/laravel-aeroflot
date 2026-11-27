@push('styles')
    <style>
        .plane-form .form-control::placeholder {
            color: #6e737b;
            opacity: 1;
        }
    </style>
@endpush

@php
    $value = function ($name, $default = null) use ($plane) {
        $input = old($name, $default ?? $plane->$name);
        return is_scalar($input) ? (string) $input : '';
    };

    $hasImage = filled($plane->image);
    $selectedBrand = $value('brand');
    $selectedModel = $value('model');
    $selectedBrandModels = $models[$selectedBrand] ?? [];

    $dateHint = 'Укажите дату с ' . \Illuminate\Support\Carbon::parse($earliestCommissionedAt)->format('d.m.Y') . ' по сегодняшний день. Backspace очищает поле целиком.';
    $inputs = [
        'tail_number' => ['text', 'RA-73134', 'Введите бортовой номер, например RA-73134. Используйте латинские буквы и цифры.'],
        'cruise_speed' => ['text', '830', 'Введите целое число от 100 до 1500.'],
        'commissioned_at' => ['date', '', $dateHint],
        'names' => ['text', 'Ю. Гагарин, Д. Лихачёв', 'Начинайте имена с заглавной буквы и разделяйте их запятыми. До 255 символов.'],
    ];
@endphp

<form method="POST"
      action="{{ $plane->exists ? route('planes.update', $plane) : route('planes.store') }}"
      enctype="multipart/form-data" class="plane-form needs-validation" novalidate>
    @csrf
    @if ($plane->exists)
        @method('PUT')
    @endif

    <p class="form-text">Заполните все поля.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="brand" class="form-label">Марка *</label>
            <select id="brand" name="brand" required aria-describedby="brand-hint brand-error"
                    class="form-select @error('brand') is-invalid @enderror">
                <option value="" disabled @selected(!array_key_exists($selectedBrand, $models))>Выберите марку</option>
                @foreach ($models as $brand => $brandModels)
                    <option value="{{ $brand }}" @selected($selectedBrand === (string) $brand)>{{ $brand }}</option>
                @endforeach
            </select>
            <div id="brand-error" class="invalid-feedback">@error('brand'){{ $message }}@else Выберите марку.@enderror</div>
            <div id="brand-hint" class="form-text">От марки зависит список моделей.</div>
        </div>

        <div class="col-md-6">
            <label for="model" class="form-label">Модель *</label>
            <select id="model" name="model" required aria-describedby="model-hint model-error"
                    class="form-select @error('model') is-invalid @enderror">
                <option value="" disabled @selected(!in_array($selectedModel, $selectedBrandModels, true))>Выберите модель</option>
                @foreach ($models as $brand => $brandModels)
                    @foreach ($brandModels as $model)
                        <option value="{{ $model }}" data-brand="{{ $brand }}"
                                @selected($selectedBrand === (string) $brand && $selectedModel === $model)>{{ $model }}</option>
                    @endforeach
                @endforeach
            </select>
            <div id="model-error" class="invalid-feedback">@error('model'){{ $message }}@else Выберите модель.@enderror</div>
            <div id="model-hint" class="form-text">Сначала выберите марку, затем модель из списка.</div>
        </div>

        @foreach ($inputs as $name => [$type, $example, $hint])
            <div class="col-md-6">
                <label for="{{ $name }}" class="form-label">
                    {{ $attributes[$name] }}{{ $name === 'cruise_speed' ? ', км/ч' : '' }} *
                </label>
                <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" required placeholder="{{ $example }}"
                       class="form-control @error($name) is-invalid @enderror"
                       aria-describedby="{{ $name }}-hint {{ $name }}-error"
                       value="{{ $value($name, $name === 'commissioned_at' ? ($plane->commissioned_at?->format('Y-m-d') ?? '') : null) }}"
                       @switch($name)
                           @case('tail_number') maxlength="8" pattern="[A-Za-z0-9]{1,2}-[A-Za-z0-9]{3,5}" @break
                           @case('cruise_speed')
                               inputmode="numeric" maxlength="4" pattern="[0-9]{1,4}"
                               data-entry-pattern="[1-9][0-9]{0,3}" data-min="100" data-max="1500"
                               @break
                           @case('commissioned_at')
                               min="{{ $earliestCommissionedAt }}" max="{{ now()->toDateString() }}" aria-keyshortcuts="Backspace"
                               @break
                           @case('names') maxlength="255" pattern="{{ $namesPattern }}"
                               data-entry-pattern="{{ $nameCharacters }}+" @break
                       @endswitch>
                <div id="{{ $name }}-error" class="invalid-feedback">@error($name){{ $message }}@else {{ $name === 'cruise_speed' ? 'Введите целое число от 100 до 1500.' : 'Проверьте значение.' }}@enderror</div>
                <div id="{{ $name }}-hint" class="form-text">{{ $hint }}</div>
            </div>
            @if ($name === 'commissioned_at')
                @include('planes._cabin')
            @endif
        @endforeach

        @foreach ($choices as $name => $options)
            <div class="col-md-6">
                <label for="{{ $name }}" class="form-label">{{ $attributes[$name] }} *</label>
                <select id="{{ $name }}" name="{{ $name }}" required aria-describedby="{{ $name }}-hint {{ $name }}-error"
                        class="form-select @error($name) is-invalid @enderror">
                    <option value="">{{ $name === 'category' ? 'Выберите категорию' : 'Выберите двигатели' }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option }}" @selected($value($name) === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <div id="{{ $name }}-error" class="invalid-feedback">@error($name){{ $message }}@else Выберите вариант из списка.@enderror</div>
                <div id="{{ $name }}-hint" class="form-text">
                    {{ $name === 'category' ? 'Выберите категорию самолёта по назначению и дальности.' : 'Выберите тип и количество двигателей.' }}
                </div>
            </div>
        @endforeach

        @foreach ($measurements as $name => ['unit' => $unit, 'min' => $min, 'max' => $max, 'example' => $example])
            @php
                $saved = $plane->$name ?? '';
                if (preg_match('/\A([0-9 ]+(?:[,.][0-9]{1,2})?) ' . preg_quote($unit, '/') . '\z/u', $saved, $matches)) {
                    $saved = str_replace(' ', '', $matches[1]);
                }
                $legacyValue = $saved !== '' && !preg_match('/\A[0-9]{1,5}(?:[,.][0-9]{1,2})?\z/', $saved)
                    ? $plane->$name
                    : null;
            @endphp
            <div class="col-md-6">
                <label for="{{ $name }}" class="form-label">{{ $attributes[$name] }}, {{ $unit }} *</label>
                <input type="text" inputmode="decimal" id="{{ $name }}" name="{{ $name }}" required placeholder="{{ $example }}"
                       class="form-control @error($name) is-invalid @enderror"
                       aria-describedby="{{ $name }}-hint {{ $name }}-error" value="{{ $value($name, $legacyValue ?? $saved) }}"
                       data-entry-pattern="[1-9][0-9]{0,4}([,.][0-9]{0,2})?" data-min="{{ $min }}" data-max="{{ $max }}"
                       @if ($legacyValue !== null)
                           data-legacy-value="{{ $legacyValue }}"
                       @else
                           maxlength="8" pattern="[0-9]{1,5}([,.][0-9]{1,2})?"
                       @endif>
                <div id="{{ $name }}-error" class="invalid-feedback">@error($name){{ $message }}@else Введите число от {{ $min }} до {{ $max }} {{ $unit }}.@enderror</div>
                <div id="{{ $name }}-hint" class="form-text">От {{ $min }} до {{ $max }}. Введите только число, до двух знаков после запятой.</div>
            </div>
        @endforeach

        <div class="col-md-6">
            <label for="image" class="form-label">Фото{{ $hasImage ? '' : ' *' }}</label>
            <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp"
                   @unless ($hasImage) required @endunless
                   class="form-control @error('image') is-invalid @enderror" aria-describedby="image-hint image-error">
            <div id="image-error" class="invalid-feedback">@error('image'){{ $message }}@else Выберите фото.@enderror</div>
            <div id="image-hint" class="form-text">
                JPG, PNG или WebP, до {{ $imageLimit % 1024 === 0 ? ($imageLimit / 1024) . ' МБ' : $imageLimit . ' КБ' }}. @if ($hasImage) Текущее фото можно заменить. @endif
            </div>
        </div>

        @if ($hasImage)
            <div class="col-12">
                <img src="{{ $plane->image_url }}" alt="Текущее фото" class="img-thumbnail" style="max-height: 160px">
            </div>
        @endif
    </div>

    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $plane->exists ? 'Сохранить' : 'Добавить' }}</button>
        <a href="{{ $plane->user ? route('users.planes', $plane->user->username) : route('planes.index') }}" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<script>
    (() => {
        const brand = document.getElementById('brand');
        const model = document.getElementById('model');
        const [placeholder, ...options] = model.options;
        let availableModels = [];

        function validateModel() {
            const selected = availableModels.includes(model.selectedOptions[0]);
            model.setCustomValidity(selected ? '' : 'Выберите модель.');
            if (selected) model.classList.remove('is-invalid');
        }

        function filterModels() {
            const selected = model.selectedOptions[0];
            availableModels = options.filter(option => brand.value !== '' && option.dataset.brand === brand.value);
            model.replaceChildren(placeholder, ...availableModels);
            const next = availableModels.includes(selected) ? selected : placeholder;
            next.selected = true;

            brand.setCustomValidity(availableModels.length ? '' : 'Выберите марку.');
            if (availableModels.length) brand.classList.remove('is-invalid');
            validateModel();
        }

        brand.addEventListener('change', filterModels);
        model.addEventListener('change', validateModel);
        filterModels();

        const date = document.getElementById('commissioned_at');
        date.addEventListener('keydown', event => {
            if (event.key !== 'Backspace' || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

            event.preventDefault();
            // У незавершённой даты value уже пустое, но в редакторе видны введённые цифры.
            if (date.value === '') date.value = date.min;
            date.value = '';
            date.dispatchEvent(new Event('input', {bubbles: true}));
        });

        for (const input of brand.form.querySelectorAll('[data-entry-pattern]')) {
            const entryPattern = new RegExp(`^(?:${input.dataset.entryPattern})$`, 'u');
            const range = input.dataset.min === undefined ? null : {
                min: Number(input.dataset.min),
                max: Number(input.dataset.max),
            };
            let previous = input.value;

            const canEnter = value => value === '' || entryPattern.test(value);
            const withInsertion = text =>
                input.value.slice(0, input.selectionStart) + text + input.value.slice(input.selectionEnd);

            function validateRange() {
                if (!range) return;

                const value = input.value;
                const number = Number(value.replace(',', '.'));
                const isOutsideRange = value !== '' && value !== input.dataset.legacyValue &&
                    (!canEnter(value) || number < range.min || number > range.max);
                input.setCustomValidity(isOutsideRange ? `Введите число от ${range.min} до ${range.max}.` : '');
                return isOutsideRange;
            }

            function acceptInput(event) {
                if (event.isComposing) return;

                // Для автозаполнения и других вставок, которые нельзя отменить в beforeinput.
                if (!event.inputType?.startsWith('delete') && !canEnter(input.value)) {
                    input.value = previous;
                }
                previous = input.value;
                input.classList.toggle('is-invalid', Boolean(validateRange()));
            }

            input.addEventListener('beforeinput', event => {
                if (!event.isComposing && event.inputType.startsWith('insert') && event.data !== null &&
                    !canEnter(withInsertion(event.data))) {
                    event.preventDefault();
                }
            });
            input.addEventListener('paste', event => {
                const text = event.clipboardData?.getData('text/plain');
                if (text !== undefined && !canEnter(withInsertion(text))) {
                    event.preventDefault();
                }
            });
            input.addEventListener('input', acceptInput);
            input.addEventListener('compositionend', acceptInput);
            if (validateRange()) input.classList.add('is-invalid');
        }

        const primaryCabin = document.getElementById('primary-cabin');
        const seats = [...primaryCabin.querySelectorAll('input')];
        const economy = document.getElementById('cabin-0-Y');

        function validateCabin() {
            economy.setCustomValidity(seats.some(input => input.value !== '')
                ? ''
                : 'Укажите количество мест хотя бы в одном классе.');
        }

        primaryCabin.addEventListener('input', validateCabin);
        validateCabin();

        const alternateCabin = document.getElementById('alternate-cabin');
        alternateCabin.addEventListener('invalid', () => { alternateCabin.open = true; }, true);
    })();
</script>
