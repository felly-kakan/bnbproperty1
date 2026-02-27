<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    use BelongsToProperty;

    protected $fillable = [
        'property_id',
        'name',
        'price_per_night',
        'max_occupancy',
        'description',
        'is_active'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
    ];
    public function bookings():HasMany
    {
        return $this->hasMany(Booking::class);
    }
    public function seasonalPricings():HasMany
    {
        return $this->hasMany(SeasonalPricing::class);
    }
    public function rooms():HasMany
    {
        return $this->hasMany(Room::class);
    }
    
}
