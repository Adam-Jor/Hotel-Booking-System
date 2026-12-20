<?php

namespace App\Http\Controllers\Front;

use App\Models\Booking;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Auth;

class TransactionController
{
    public function index(InvoiceService $invoices)
    {
        $paidBookings = Booking::with('room.hotel', 'room.roomType', 'payments')
            ->where('id_user', Auth::id())
            ->whereIn('status', ['paid', 'completed'])
            ->get();

        // Backfill stored receipts for every paid booking so the history is complete.
        foreach ($paidBookings as $booking) {
            $invoices->ensureFor($booking);
        }

        $transactions = Invoice::with('booking.room.hotel', 'booking.room.roomType', 'payment')
            ->whereHas('booking', fn ($query) => $query->where('id_user', Auth::id()))
            ->latest('id')
            ->get();

        return view('front.transactions', compact('transactions'));
    }

    public function receipt(Invoice $invoice, InvoiceService $invoices)
    {
        abort_unless(
            $invoice->booking?->id_user === Auth::id() || Auth::user()->isAdmin(),
            403,
            'This receipt does not belong to your account.'
        );

        return $invoices->download($invoice);
    }
}
