<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    // Generate invoice record if not exists
    public function generateInvoiceForBooking(Booking $booking): Invoice
    {
        $invoice = $booking->invoice;
        if (!$invoice) {
            $invoice = Invoice::create([
                'property_id' => $booking->property_id,
                'booking_id' => $booking->id,
                'issued_at' => now(),
            ]);
        }
        return $invoice;
    }
    // Generate and store PDF invoice
    public function generateInvoicePDF(Invoice $invoice): string
    {
        $booking = $invoice->booking;
        $data = [
            'invoice' => $invoice,
            'booking' => $booking,
            'charges' => $booking->charges,
            'amount_paid' => $booking->amount_paid,
            'amount_due' => $booking->amount_due,
            'payments' => $booking->payments,
            'customer' => $booking->customer,
        ];

        // $pdf = Pdf::loadView('pdf.invoice', $data);
        $fileName = $invoice->invoice_number . '.pdf';
        $path = 'invoices/property_'.$booking->property_id.'/'.$fileName;
        // $pdfContent = $pdf->output();
        // Storage::disk('public')->put($path, $pdfContent);

        // Update invoice record with path
        $invoice->update(['invoice_path' => $path]);

        return $path;
    }
}