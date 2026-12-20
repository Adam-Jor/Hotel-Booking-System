@extends('layouts.front')

@section('title', 'Transactions — NusaStay')

@section('content')
    @php
        $badge = fn ($status) => match ($status) {
            'paid' => 'bg-emerald-50 text-emerald-700',
            'completed' => 'bg-brand-50 text-brand-700',
            default => 'bg-surface text-muted',
        };
    @endphp

    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1100px] px-4 py-5 sm:px-6">
            <h1 class="text-xl font-bold sm:text-2xl">Transactions</h1>
            <p class="mt-1 text-sm text-muted">Saved receipts for every completed payment. Download any invoice again at any time.</p>
        </div>
    </div>

    <div class="mx-auto max-w-[1100px] px-4 py-6 sm:px-6">
        @if ($transactions->isEmpty())
            <div class="rounded-card border border-line bg-white p-10 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface text-muted"><x-icon name="credit-card" class="h-5 w-5" /></div>
                <p class="mt-4 text-base font-bold">No transactions yet</p>
                <p class="mt-1 text-sm text-muted">Once a payment is verified, the receipt will appear here automatically.</p>
                <a href="{{ route('hotels.index') }}" wire:navigate class="btn-primary mt-5">Find a hotel</a>
            </div>
        @else
            @php($total = $transactions->sum(fn ($t) => (float) $t->amount))
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-muted">{{ $transactions->count() }} {{ $transactions->count() === 1 ? 'transaction' : 'transactions' }}</p>
                <p class="text-sm text-muted">Total paid <span class="font-bold text-ink">Rp {{ number_format($total, 0, ',', '.') }}</span></p>
            </div>

            <div class="space-y-3">
                @foreach ($transactions as $transaction)
                    @php($booking = $transaction->booking)
                    <div class="rounded-card border border-line bg-white p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">{{ $transaction->invoice_number }}</p>
                                    <span class="badge {{ $badge($booking?->status) }}">{{ $booking?->status_label ?? 'Paid' }}</span>
                                </div>
                                <p class="mt-1 font-bold">{{ $booking?->room?->hotel?->name ?? 'Hotel' }}</p>
                                <p class="text-sm text-muted">
                                    {{ $booking?->room?->hotel?->city }}
                                    @if ($booking?->room?->roomType)
                                        · {{ $booking->room->roomType->name }} · Room {{ $booking->room->room_number }}
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    Booking {{ $booking?->booking_code }} · {{ $transaction->method_label }}
                                    @if ($transaction->paid_at)
                                        · {{ $transaction->paid_at->translatedFormat('j M Y, H:i') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-3 sm:flex-col sm:items-end">
                                <p class="text-base font-extrabold text-accent">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</p>
                                <a href="{{ route('transactions.receipt', $transaction) }}" class="btn-ghost border border-line px-3 py-2 text-xs">
                                    <x-icon name="download" class="h-3.5 w-3.5" /> Receipt
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
