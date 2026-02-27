<?php

namespace App\Filament\Resources\Bookings\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Bookings\BookingResource;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;
    public function getTitle(): string
    {
        $property = Filament::getTenant();
        $checkOutTime = $property->check_out_time;
        return $checkOutTime ? 'Create Booking (Check-out time: ' . $checkOutTime . ')' : 'Create Booking';
    }
    // after creating booking save record to payment table if amount is paidis not zero
    protected function afterCreate(): void
    {
        $booking = $this->record;
        // get form data
        $state = $this->form->getState(); // <-- all form data

        $roomAmount = $booking->room_total;
        $paymentMethodId = $state['payment_method_id']; // <-- get payment method from form state
        $firstPayment = floatval($state['first_payment'] ?? 0); // <-- get amount paid from form state

        if ($firstPayment > 0 && $paymentMethodId) {
            $booking->payments()->create([
                'booking_id' => $booking->id,
                'payment_method_id' => $paymentMethodId, // Use the actual payment method from form state
                'amount' => $firstPayment,
                'payment_type' => 'deposit',
                'payment_date' => now(),
            ]);
        }
    }
}
