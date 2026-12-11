<?php

namespace App\Http\Controllers;

use App\Models\Plane;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlaneController extends Controller
{
    private const TAIL_NUMBER_IN_USE = 'Этот бортовой номер уже используется активным самолётом.';

    private const NAME_CHARACTERS = '[\p{L}\p{M} .,ʼ’\x27\-]';

    private const NAME = '(?:\p{Lu}\. *)*[\p{Lu}\p{Lt}\p{Lo}][\p{Ll}\p{Lo}\p{M}]+(?:[ \-ʼ’\x27][\p{L}\p{M}]+)*';

    private const NAMES_PATTERN = self::NAME . '(?:, *' . self::NAME . ')*';

    private const CABIN_CLASSES = ['C' => 'Бизнес', 'W' => 'Комфорт', 'Y' => 'Эконом'];

    private const SEAT_COUNT_PATTERN = '[1-9][0-9]{0,2}';

    private const CABIN_VARIANT = self::SEAT_COUNT_PATTERN . '[CWY](?: *\+ *' . self::SEAT_COUNT_PATTERN . '[CWY]){0,2}';

    public function index(Request $request)
    {
        return $this->byUser($request, $request->user());
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->withCount(['planes' => function ($query) use ($request) {
                if ($request->user()->is_admin) {
                    $query->withTrashed();
                }
            }])
            ->withExists(['friends as is_friend' => fn ($query) => $query->whereKey($request->user()->id)])
            ->orderBy('username')
            ->get();

        return view('users.index', compact('users'));
    }

    public function feed(Request $request)
    {
        $friendIds = $request->user()->friends()->select('users.id');
        $planes = Plane::query()
            ->whereIn('user_id', $friendIds)
            ->with('user')
            ->latest('created_at')
            ->orderByDesc('id')
            ->get();

        return view('planes.feed', compact('planes'));
    }

    public function byUser(Request $request, User $user)
    {
        $planes = $user->planes()
            ->withTrashed($request->user()->is_admin)
            ->orderBy('id')
            ->get();

        return view('planes.index', ['planes' => $planes, 'owner' => $user]);
    }

    public function create()
    {
        Gate::authorize('create', Plane::class);

        return view('planes.create', $this->formData(new Plane()));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Plane::class);
        $data = $this->withMeasurementUnits($this->validatedData($request));
        $data['image'] = $this->saveImage($request->file('image'));

        try {
            $request->user()->planes()->create($data);
        } catch (UniqueConstraintViolationException) {
            throw $this->tailNumberConflict($data['image']);
        }

        return redirect()->route('planes.index')->with('status', 'Самолёт добавлен.');
    }

    public function show(Request $request, Plane $plane)
    {
        Gate::authorize('view', $plane);
        $plane->loadMissing(['user', 'comments.user']);
        $friendIds = $request->user()->friends()->pluck('users.id')->flip();

        if ($request->ajax()) {
            return view('planes._show', compact('plane', 'friendIds'));
        }

        return view('planes.show', compact('plane', 'friendIds'));
    }

    public function edit(Plane $plane)
    {
        Gate::authorize('update', $plane);

        return view('planes.edit', $this->formData($plane));
    }

    public function update(Request $request, Plane $plane): RedirectResponse
    {
        Gate::authorize('update', $plane);
        $data = $this->validatedData($request, $plane);
        $oldImage = $plane->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->saveImage($request->file('image'));
        } else {
            unset($data['image']);
        }

        try {
            $plane->update($this->withMeasurementUnits($data, $plane));
        } catch (UniqueConstraintViolationException) {
            throw $this->tailNumberConflict($data['image'] ?? null);
        }

        if (isset($data['image'])) {
            $this->deleteUnusedImage($oldImage);
        }

        return $this->redirectToOwner($plane, 'Изменения сохранены.');
    }

    public function destroy(Plane $plane): RedirectResponse
    {
        Gate::authorize('delete', $plane);
        $plane->delete();

        return $this->redirectToOwner($plane, 'Самолёт перемещён в удалённые.');
    }

    public function restore(Plane $plane): RedirectResponse
    {
        Gate::authorize('restore', $plane);
        try {
            $plane->restore();
        } catch (UniqueConstraintViolationException) {
            return $this->redirectToOwner(
                $plane,
                'Самолёт не восстановлен. Бортовой номер ' . $plane->tail_number . ' уже используется активным самолётом.',
                'error',
            );
        }

        return $this->redirectToOwner($plane, 'Самолёт восстановлен.');
    }

    public function forceDelete(Plane $plane): RedirectResponse
    {
        Gate::authorize('forceDelete', $plane);
        $plane->forceDelete();
        $this->deleteUnusedImage($plane->image);

        return $this->redirectToOwner($plane, 'Самолёт удалён окончательно.');
    }

    private function redirectToOwner(Plane $plane, string $message, string $flashKey = 'status'): RedirectResponse
    {
        return ($plane->user
            ? redirect()->route('users.planes', $plane->user->username)
            : redirect()->route('planes.index'))->with($flashKey, $message);
    }

    // ---------- Вспомогательные методы ----------

    private function formData(Plane $plane): array
    {
        return [
            'plane' => $plane,
            ...$this->options($plane),
            'measurements' => config('planes.measurements'),
            'earliestCommissionedAt' => config('planes.earliest_commissioned_at'),
            'attributes' => $this->attributes(),
            'imageLimit' => $this->imageLimit(),
            'nameCharacters' => self::NAME_CHARACTERS,
            'namesPattern' => self::NAMES_PATTERN,
            'cabinClasses' => self::CABIN_CLASSES,
            'cabinVariants' => $this->cabinVariants($plane->cabin),
            'seatCountPattern' => self::SEAT_COUNT_PATTERN,
        ];
    }

    private function options(?Plane $plane): array
    {
        $models = config('planes.models');
        $choices = config('planes.choices');

        if (filled($plane?->brand) && filled($plane?->model)) {
            $models[$plane->brand] = array_values(array_unique([
                ...($models[$plane->brand] ?? []),
                $plane->model,
            ]));
        }

        if ($plane) {
            foreach ($choices as $field => $values) {
                if ($plane->$field !== null && $plane->$field !== '' && !in_array($plane->$field, $values, true)) {
                    $choices[$field][] = $plane->$field;
                }
            }
        }

        return compact('models', 'choices');
    }

    private function cabinVariants(?string $cabin): array
    {
        $variants = [];
        $layout = preg_replace('/ \([A-Za-z0-9-]+\)\z/', '', $cabin ?? '');

        $storedVariants = explode(' или ', $layout);
        if (count($storedVariants) > 2) {
            return [];
        }

        foreach ($storedVariants as $variant) {
            if (!preg_match('/\A' . self::CABIN_VARIANT . '\z/', $variant)) {
                return [];
            }

            preg_match_all('/(' . self::SEAT_COUNT_PATTERN . ')([CWY])/', $variant, $seats, PREG_SET_ORDER);
            $counts = array_column($seats, 1, 2);
            if (count($counts) !== count($seats)) {
                return [];
            }

            $variants[] = array_replace(array_fill_keys(array_keys(self::CABIN_CLASSES), null), $counts);
        }

        return $variants;
    }

    private function cabinSeatRules(): array
    {
        $classes = implode(',', array_keys(self::CABIN_CLASSES));
        $rules = [
            'cabin_seats' => ['required', 'array:0,1'],
            'cabin_seats.0' => ['required', 'array:' . $classes],
            'cabin_seats.1' => ['sometimes', 'array:' . $classes],
        ];

        foreach ([0, 1] as $variant) {
            foreach (array_keys(self::CABIN_CLASSES) as $class) {
                $rules["cabin_seats.$variant.$class"] = ['nullable', 'regex:/\A' . self::SEAT_COUNT_PATTERN . '\z/'];
            }
        }

        $rules['cabin_seats.0.Y'][] = 'required_without_all:cabin_seats.0.C,cabin_seats.0.W';

        return $rules;
    }

    private function formatCabin(array $variants, ?string $previous): string
    {
        $counts = [];
        $formatted = [];
        foreach ([$variants[0], $variants[1] ?? []] as $variant) {
            $variant = array_map(
                fn ($seats) => $seats === null ? null : (string) $seats,
                array_replace(array_fill_keys(array_keys(self::CABIN_CLASSES), null), $variant),
            );
            $parts = [];
            foreach ($variant as $class => $seats) {
                if ($seats !== null) {
                    $parts[] = $seats . $class;
                }
            }

            if ($parts !== []) {
                $counts[] = $variant;
                $formatted[] = implode(' + ', $parts);
            }
        }

        return $previous !== null && $counts === $this->cabinVariants($previous)
            ? $previous
            : implode(' или ', $formatted);
    }

    private function normalize(Request $request): void
    {
        $tail = $request->input('tail_number');

        if (is_string($tail)) {
            $request->merge(['tail_number' => strtoupper(trim($tail))]);
        }
    }

    private function rules(?Plane $plane = null): array
    {
        return [
            'tail_number' => [
                'required',
                'string',
                'regex:/\A[A-Z0-9]{1,2}-[A-Z0-9]{3,5}\z/',
                Rule::unique('planes', 'tail_number')->withoutTrashed()->ignore($plane?->id),
            ],
            'cruise_speed' => ['required', 'integer', 'regex:/\A[0-9]+\z/', 'between:100,1500'],
            'commissioned_at' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . config('planes.earliest_commissioned_at'),
                'before_or_equal:today',
            ],
            'cabin' => [
                'required',
                'string',
                'max:100',
                'regex:/\A' . self::CABIN_VARIANT . '(?: или ' . self::CABIN_VARIANT . ')?\z/',
            ],
            'names' => ['required', 'string', 'max:255', 'regex:/\A' . self::NAMES_PATTERN . '\z/u'],
            'image' => [filled($plane?->image) ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->imageLimit()],
        ];
    }

    private function validatedData(Request $request, ?Plane $plane = null): array
    {
        $this->normalize($request);
        ['models' => $models, 'choices' => $choices] = $this->options($plane);
        $brand = $request->input('brand');

        $rules = $this->rules($plane);
        $rules['brand'] = ['required', 'string', Rule::in(array_keys($models))];
        $rules['model'] = ['required', 'string', Rule::in(is_string($brand) ? ($models[$brand] ?? []) : [])];

        foreach ($choices as $field => $values) {
            $rules[$field] = ['required', 'string', Rule::in($values)];
        }

        if ($request->exists('cabin_seats')) {
            unset($rules['cabin']);
            $rules += $this->cabinSeatRules();
        } elseif ($plane?->cabin !== null && $request->input('cabin') === $plane->cabin) {
            $rules['cabin'] = ['required', 'string', 'max:255'];
        }

        foreach (config('planes.measurements') as $field => $limits) {
            $rules[$field] = ['bail', 'required', 'string', function ($attribute, $value, $fail) use ($limits, $plane) {
                $previousValue = $value === $plane?->$attribute;
                if ($previousValue && str_ends_with($value, ' ' . $limits['unit'])) {
                    $value = substr($value, 0, -strlen(' ' . $limits['unit']));
                    $value = str_replace(' ', '', $value);
                }

                if (!preg_match('/\A[0-9]{1,5}(?:[,.][0-9]{1,2})?\z/', $value)) {
                    if (!$previousValue) {
                        $fail('Введите число без единиц измерения, до двух знаков после запятой.');
                    }

                    return;
                }

                $number = (float) str_replace(',', '.', $value);
                if ($number < $limits['min'] || $number > $limits['max']) {
                    $fail("Введите значение от {$limits['min']} до {$limits['max']} {$limits['unit']}.");
                }
            }];
        }

        $data = $request->validate($rules, $this->messages(), $this->attributes());

        if (isset($data['cabin_seats'])) {
            $data['cabin'] = $this->formatCabin($data['cabin_seats'], $plane?->cabin);
            unset($data['cabin_seats']);
        }

        return $data;
    }

    private function imageLimit(): int
    {
        return min(5120, intdiv(UploadedFile::getMaxFilesize(), 1024));
    }

    private function withMeasurementUnits(array $data, ?Plane $plane = null): array
    {
        foreach (config('planes.measurements') as $field => $limits) {
            if (isset($data[$field]) && $data[$field] !== $plane?->$field) {
                $data[$field] = str_replace('.', ',', $data[$field]) . ' ' . $limits['unit'];
            }
        }

        return $data;
    }

    // Сообщения об ошибках по-русски (:attribute подставит название поля)
    private function messages(): array
    {
        return [
            'required' => 'Поле «:attribute» обязательно для заполнения.',
            'string' => 'Поле «:attribute» должно быть текстом.',
            'integer' => 'Поле «:attribute» должно быть целым числом.',
            'date_format' => 'Поле «:attribute» должно быть датой.',
            'after_or_equal' => 'Дата ввода в эксплуатацию должна быть не раньше :date.',
            'before_or_equal' => 'Дата в поле «:attribute» не может быть в будущем.',
            'tail_number.unique' => self::TAIL_NUMBER_IN_USE,
            'tail_number.regex' => 'Бортовой номер должен выглядеть как RA-73134.',
            'cruise_speed.regex' => 'Введите скорость цифрами.',
            'names.regex' => 'Укажите имена с заглавной буквы и разделите их запятыми. Например, Ю. Гагарин, Д. Лихачёв.',
            'cabin_seats.array' => 'Проверьте состав вариантов компоновки.',
            'cabin_seats.*.array' => 'Проверьте список классов в варианте компоновки.',
            'cabin_seats.0.Y.required_without_all' => 'Укажите количество мест хотя бы в одном классе.',
            'cabin_seats.*.*.regex' => 'Введите целое число от 1 до 999.',
            'cabin.regex' => 'Укажите число мест и код класса, например 12C + 144Y.',
            'in' => 'Выберите значение для поля «:attribute» из списка.',
            'model.in' => 'Выберите модель указанной марки.',
            'image' => 'Файл должен быть картинкой.',
            'mimes' => 'Допустимые форматы картинки: jpg, png, webp.',
            'max.string' => 'Поле «:attribute» не длиннее :max символов.',
            'max.file' => 'Размер фото не должен превышать :max КБ.',
            'uploaded' => 'Не удалось загрузить фото. Проверьте размер файла.',
            'between.numeric' => 'Поле «:attribute» должно быть от :min до :max.',
        ];
    }

    // Человеческие названия полей для сообщений
    private function attributes(): array
    {
        return [
            'brand' => 'Марка',
            'model' => 'Модель',
            'tail_number' => 'Бортовой номер',
            'cruise_speed' => 'Крейсерская скорость',
            'commissioned_at' => 'Дата ввода в эксплуатацию',
            'category' => 'Категория',
            'length' => 'Длина',
            'wingspan' => 'Размах крыла',
            'cabin' => 'Компоновка салона',
            'mtow' => 'Макс. взлётная масса',
            'engine' => 'Двигатели',
            'altitude' => 'Макс. высота полёта',
            'flight_range' => 'Макс. дальность',
            'names' => 'Имена самолётов',
            'image' => 'Фото',
        ];
    }

    // Сохраняем фото в storage/app/public/planes, уменьшая его до 800 px по ширине.
    // Для этого используется встроенная в PHP библиотека GD.
    private function saveImage(UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());
        $extension = $file->extension();

        if (function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring($contents);

            if ($image !== false) {
                if (imagesx($image) > 800) {
                    // imagescale сама считает высоту, сохраняя пропорции
                    $image = imagescale($image, 800);
                }

                // Сохраняем прозрачность и записываем результат как PNG
                imagealphablending($image, false);
                imagesavealpha($image, true);

                ob_start();
                imagepng($image);
                $contents = ob_get_clean();
                $extension = 'png';
            }
        }

        $path = 'planes/' . Str::random(20) . '.' . $extension;
        Storage::disk('public')->put($path, $contents);

        return $path;
    }

    private function tailNumberConflict(?string $newImage): ValidationException
    {
        $this->deleteUnusedImage($newImage);

        return ValidationException::withMessages(['tail_number' => self::TAIL_NUMBER_IN_USE]);
    }

    private function deleteUnusedImage(?string $path): void
    {
        if ($path && !Plane::withTrashed()->where('image', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }
}
