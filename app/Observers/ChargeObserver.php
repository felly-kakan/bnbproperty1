<?php

namespace App\Observers;

use App\Models\Charge;

class ChargeObserver
{
    /**
     * Handle the Charge "created" event.
     */
    public function created(Charge $charge): void
    {
        $charge->booking?->recalculatePaymentStatus();
    }

    /**
     * Handle the Charge "updated" event.
     */
    public function updated(Charge $charge): void
    {
        $charge->booking?->recalculatePaymentStatus();
    }

    /**
     * Handle the Charge "deleted" event.
     */
    public function deleted(Charge $charge): void
    {
        $charge->booking?->recalculatePaymentStatus();
    }

    /**
     * Handle the Charge "restored" event.
     */
    public function restored(Charge $charge): void
    {
            $charge->booking?->recalculatePaymentStatus();
    }

    /**
     * Handle the Charge "force deleted" event.
     */
    public function forceDeleted(Charge $charge): void
    {
        $charge->booking?->recalculatePaymentStatus();
    }
}
