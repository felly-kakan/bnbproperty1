<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToProperty;

    protected $fillable = [
        'property_id',
        'full_name',
        'email',
        'phone',
        'id_copy_path'
    ];
    public function bookings():HasMany
    {
        return $this->hasMany(Booking::class);
    }
    // public function getIdCopyUrlAttribute(): ?string
    // {
    //     if ($this->id_copy_path) {
    //         return asset('storage/' . $this->id_copy_path);
    //     }
    //     return null;
    // }
    
}
