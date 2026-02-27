<?php

namespace App\Observers;

use Carbon\Carbon;
use App\Models\Booking;

class BookingObserver
{
    /**
     * Handle the Booking "created" event.
     */
    public function created(Booking $booking): void
    {
        $room = $booking->room;
        if ($room) {
            if ($booking->status === 'checked_in') {
                $room->update([
                    'status' => 'occupied'
                ]);
            } elseif ($booking->status === 'reserved') {
                $room->update([
                    'status' => 'reserved'
                ]);
            }
        }
            if (
                $booking->isDirty([
                    'room_total',
                    'discount_amount',
                    'deposit_amount',
                    'base_amount'
                ])
            ) {
                $booking->recalculatePaymentStatus();
            }
    }

    /**
     * Handle the Booking "updated" event.
     */
    public function updated(Booking $booking): void
    {
        if (
            $booking->isDirty([
                'room_total',
                'discount_amount',
                'deposit_amount',
                'base_amount'
            ])
        ) {
            $booking->recalculatePaymentStatus();
        }
        if ($booking->isDirty('status')) {
            // Handle status changes if needed
            if ($booking->status === 'checked_in') {
                $booking->room->update([
                    'status' => 'occupied'
                ]);
            } elseif ($booking->status === 'checked_out') {
                $booking->room->update([
                    'status' => 'available'
                ]);
            } elseif ($booking->status === 'cancelled') {
                $booking->room->update([
                    'status' => 'available'
                ]);
            } elseif ($booking->status === 'reserved') {
                $booking->room->update([
                    'status' => 'reserved'
                ]);
            }
        }
    }

    /**
     * Handle the Booking "deleted" event.
     */
    public function deleted(Booking $booking): void
    {
        if (
            $booking->isDirty([
                'room_total',
                'discount_amount',
                'deposit_amount',
                'base_amount'
            ])
        ) {
            $booking->recalculatePaymentStatus();
        }
        $room = $booking->room;
        if ($room) {
            $room->update([
                'status' => 'available'
            ]);
        }
    }

    /**
     * Handle the Booking "restored" event.
     */
    public function restored(Booking $booking): void
    {
        //
    }

    /**
     * Handle the Booking "force deleted" event.
     */
    public function forceDeleted(Booking $booking): void
    {
        //
    }
}
