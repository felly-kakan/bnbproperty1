<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    use BelongsToProperty;
    protected $fillable = [
        'property_id',
        'room_type_id',
        'room_number',
        'status',
        'description'
    ];
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }
    
    // Check if the room is available for the given date range
    public function isAvailable($checkIn, $checkOut, $ignoreBookingId = null)
    {
        // Check if room is not available due to its own status
        if ($this->status === 'maintenance') {
            return false;
        }

        // Check for overlapping bookings
        $query = $this->bookings()
            ->whereIn('status', ['reserved', 'checked_in'])
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn);

        // Optionally ignore a specific booking (useful when updating a booking)
        if ($ignoreBookingId) {
            $query->where('id', '!=', $ignoreBookingId);
        }

        // If any overlapping booking exists, the room is not available
        return !$query->exists();
    }
}
