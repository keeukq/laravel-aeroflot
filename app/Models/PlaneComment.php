<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaneComment extends Model
{
    protected $fillable = ['body'];

    public function plane(): BelongsTo
    {
        return $this->belongsTo(Plane::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
