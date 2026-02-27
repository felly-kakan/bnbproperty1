<?php

namespace App\Models;

use App\Observers\PaymentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy (PaymentObserver::class)]
class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'payment_method_id',
        'amount',
        'payment_type',
        'payment_date'
    ];
    public function booking():BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
    public function paymentMethod():BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
