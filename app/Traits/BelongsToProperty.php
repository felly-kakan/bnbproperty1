<?php

namespace App\Traits;

use App\Models\Property;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToProperty
{
    protected static function booted(): void
    {
        self::creating(static function ($model): void {
            if (Auth::user() && null === $model->property_id) {
                $model->property_id = filament()->hasTenancy()
                    ? filament()->getTenant()?->id ?? Auth::user()->property_id
                    : Auth::user()->property_id;
            }
        });
    }
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
