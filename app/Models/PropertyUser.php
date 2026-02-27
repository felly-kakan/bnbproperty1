<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyUser extends Model
{
    use BelongsToProperty;

    protected $fillable = [
        'property_id',
        'user_id'
    ];
    // public function property(): BelongsTo
    // {
    //     return $this->belongsTo(Property::class);
    // }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
