<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use Archivable;

    protected $table = 'tbl_invoices';

    protected $fillable = [
        'invoice_number', 'id_booking', 'id_payment', 'amount',
        'payment_method', 'paid_at', 'file_path', 'archived',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'archived' => 'boolean',
        'amount' => 'decimal:0',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'id_booking');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'id_payment');
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'bank_transfer' => 'Bank Transfer',
            'ewallet_sim' => 'E-Wallet',
            'cash' => 'Cash',
            default => (string) $this->payment_method,
        };
    }
}
