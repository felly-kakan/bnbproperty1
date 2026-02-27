<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonalPricing extends Model
{
    use BelongsToProperty;
    protected $fillable = [
        'property_id',
        'room_type_id',
        'start_date',
        'end_date',
        'price_per_night',
        'season_name'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
