<?php

namespace App\Models;

use App\Observers\ChargeObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy (ChargeObserver::class)]
class Charge extends Model
{
    protected $fillable = [
        'booking_id',
        'room_id',
        'item_name',
        'quantity',
        'price_per_item',
        'amount',
        'description',
        'type'
    ];
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Automatically set room_id based on the booking's room_id when creating a charge record
    // protected static function booted()
    // {
    //     static::creating(function ($charge) {
    //         if ($charge->booking) {
    //             $charge->room_id = $charge->booking->room_id;
    //         }
    //     });
    // }
}
