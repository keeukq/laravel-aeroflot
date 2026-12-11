<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class Plane extends Model
{
    // SoftDeletes: delete() не стирает строку, а ставит дату в deleted_at
    use SoftDeletes;

    // Какие поля можно заполнять массово (Plane::create([...]))
    protected $fillable = [
        'brand', 'model', 'tail_number', 'cruise_speed', 'image',
        'category', 'length', 'wingspan', 'cabin', 'mtow',
        'engine', 'altitude', 'flight_range', 'names', 'commissioned_at',
    ];

    // Преобразование типов: из базы приходит строка, а мы получаем объект Carbon (дату)
    protected $casts = [
        'commissioned_at' => 'date',
        'cruise_speed' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PlaneComment::class)->oldest()->orderBy('id');
    }

    protected static function booted(): void
    {
        static::creating(function (Plane $plane): void {
            if (self::checksUserPermissions()) {
                Gate::authorize('create', Plane::class);
                abort_unless($plane->user_id === Auth::id(), 403);
            }
        });

        static::updating(function (Plane $plane): void {
            if (self::checksUserPermissions()) {
                abort_if($plane->isDirty('user_id'), 403);
                Gate::authorize($plane->isDirty('deleted_at') ? 'restore' : 'update', $plane);
            }
        });

        static::deleting(function (Plane $plane): void {
            if (self::checksUserPermissions()) {
                Gate::authorize($plane->isForceDeleting() ? 'forceDelete' : 'delete', $plane);
            }
        });

        static::restoring(function (Plane $plane): void {
            if (self::checksUserPermissions()) {
                Gate::authorize('restore', $plane);
            }
        });
    }

    private static function checksUserPermissions(): bool
    {
        // Artisan выполняет миграции и заполнение без HTTP-пользователя.
        return Auth::check() || !app()->runningInConsole();
    }

    // МУТАТОР (срабатывает при записи): бортовой номер всегда в верхнем регистре
    protected function tailNumber(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtoupper(trim($value)),
        );
    }

    // АКСЕССОР (срабатывает при чтении): $plane->commissioned_at_formatted
    // вернёт дату в виде 25.12.2018
    protected function commissionedAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->commissioned_at?->format('d.m.Y'),
        );
    }

    // АКСЕССОР: $plane->image_url — готовая ссылка на картинку для <img src="...">
    // Файлы лежат в storage/app/public, а через ярлык public/storage они видны из браузера.
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->image
                ? asset('storage/' . $this->image)
                : asset('images/aeroflot.png'), // если фото нет — показываем логотип
        );
    }
}
