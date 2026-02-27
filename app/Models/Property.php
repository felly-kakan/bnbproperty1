<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Property extends Model
{
    //
    protected $fillable = [
        'name',
        'slug',
        'type',
        'address',
        'description',
        'check_out_time',
        'is_active'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
    ];
    public function users():BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_users')->withTimestamps();
    }
    public function roomTypes():HasMany
    {
        return $this->hasMany(RoomType::class);
    }
    public function paymentMethods():HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }
    public function customers():HasMany
    {
        return $this->hasMany(Customer::class);
    }
    public function rooms():HasMany
    {
        return $this->hasMany(Room::class);
    }
    public function bookings():HasMany
    {
        return $this->hasMany(Booking::class);
    }

}
