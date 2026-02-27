<?php

namespace App\Models;

use App\Observers\BookingObserver;
use App\Traits\BelongsToProperty;
use App\Traits\BookingPaymentStatus;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy (BookingObserver::class)]
class Booking extends Model
{
    use BelongsToProperty;
    use BookingPaymentStatus;

    protected $fillable = [
        'property_id',
        'customer_id',
        'room_type_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'number_of_nights',
        'price_per_night',
        'base_amount',
        'discount_type',
        'discount_value',
        'discount_amount',
        'deposit_type',
        'deposit_value',
        'deposit_amount',
        'room_total',
        'payment_status',
        'status'
    ];
    protected $casts = [
        'check_in_date' => 'datetime',
        'check_out_date' => 'datetime',
    ];
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    public function room()
    {
        return $this->belongsTo(Room::class);
    }
    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    public function charges()
    {
        return $this->hasMany(Charge::class);
    }
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    // use eloquentatribute to calculate amount due and amount paid
    public function getAmountPaidAttribute()
    {
        return $this->payments()->sum('amount');
    }
    public function getAmountDueAttribute()
    {
        // get total charges amount for this booking(Total due = room total + charges/damages - total payments)
        $totalCharges = $this->charges()->sum('amount');
        $totalBookingAmount = $this->room_total + $totalCharges;
        return max(0, $totalBookingAmount - $this->amount_paid);   
    }
}
