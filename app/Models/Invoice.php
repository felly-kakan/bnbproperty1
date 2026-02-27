<?php

namespace App\Models;

use App\Traits\BelongsToProperty;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToProperty;
    protected $fillable = [
        'property_id',
        'booking_id',
        'invoice_number',
        'invoice_path',
        'issued_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
    ];
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
    // autogenerate invoice number(e.g. INV-20240901-0001) when creating an invoice
    protected static function booted()
    {
        static::creating(function ($invoice) {
            $datePart = now()->format('Ymd');
            $lastInvoice = Invoice::latest()->first();
            $lastInvoiceNumber = $lastInvoice ? (int) substr($lastInvoice->invoice_number, -4) : 0;
            $newInvoiceNumber = $lastInvoiceNumber + 1;
            $invoice->invoice_number = 'INV-' . $datePart . '-' . str_pad($newInvoiceNumber, 4, '0', STR_PAD_LEFT);
        });
    }
}
