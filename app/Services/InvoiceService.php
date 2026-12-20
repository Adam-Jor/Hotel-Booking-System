<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    private const DISK = 'local';

    /**
     * Persist an invoice for a booking once, together with a stored PDF copy,
     * so the receipt becomes an immutable transaction record.
     */
    public function ensureFor(Booking $booking): Invoice
    {
        $booking->loadMissing('user', 'room.hotel', 'room.roomType', 'payments');

        $payment = $booking->payments->sortByDesc('id')->first();

        $invoice = Invoice::withArchived()->firstOrCreate(
            ['id_booking' => $booking->id],
            [
                'invoice_number' => $this->number(),
                'id_payment' => $payment?->id,
                'amount' => $booking->total_price,
                'payment_method' => $payment?->payment_method,
                'paid_at' => $payment?->payment_date ?? now(),
            ]
        );

        if (! $invoice->file_path || ! Storage::disk(self::DISK)->exists($invoice->file_path)) {
            $this->storePdf($invoice, $booking);
        }

        return $invoice;
    }

    public function download(Invoice $invoice)
    {
        if (! $invoice->file_path || ! Storage::disk(self::DISK)->exists($invoice->file_path)) {
            $this->storePdf($invoice, $invoice->booking);
        }

        return Storage::disk(self::DISK)->download(
            $invoice->fresh()->file_path,
            'invoice-'.$invoice->invoice_number.'.pdf'
        );
    }

    private function storePdf(Invoice $invoice, Booking $booking): void
    {
        $booking->loadMissing('user', 'room.hotel', 'room.roomType', 'payments');

        $pdf = Pdf::loadView('bookings.invoice', [
            'booking' => $booking,
            'invoice' => $invoice,
        ])->setPaper('a4')->output();

        $path = 'invoices/'.$invoice->invoice_number.'.pdf';
        Storage::disk(self::DISK)->put($path, $pdf);

        $invoice->update(['file_path' => $path]);
    }

    private function number(): string
    {
        return 'INV-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}
