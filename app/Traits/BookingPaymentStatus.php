<?php

namespace App\Traits;

trait BookingPaymentStatus
{
    // This trait can be used to calculate and update the payment status of a booking based on the total amount paid and the amount due.
    public function recalculatePaymentStatus()
    {

        $totalCharges = $this->charges()->sum('amount');
        $totalBookingAmount = $this->room_total + $totalCharges;
        $totalPaid = $this->payments()->sum('amount');

        if ($totalPaid <= 0) {
            $status = 'unpaid';
        } elseif ($totalPaid < $totalBookingAmount) {
            $status = 'partially_paid';
        } else {
            $status = 'paid';
        }

        $this->update(['payment_status' => $status]);
    }
    
}
