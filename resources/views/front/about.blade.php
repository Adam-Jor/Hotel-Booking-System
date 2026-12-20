@extends('layouts.front')

@section('title', 'About — NusaStay')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1240px] px-4 py-10 sm:px-6 sm:py-14">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">About NusaStay</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">Stay smarter across Indonesia</h1>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                NusaStay is a hotel booking system built for travellers exploring Indonesia — clear prices, real room availability, and a booking flow that keeps you informed from search to check-out.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-[1240px] px-4 py-10 sm:px-6 sm:py-12">
        <div class="grid gap-8 lg:grid-cols-[1.2fr_1fr]">
            <div>
                <h2 class="text-xl font-bold sm:text-2xl">Why we built it</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted">
                    Booking a hotel should not mean guessing whether a room is actually free or what you will pay at the front desk. NusaStay shows only rooms that are genuinely available for your dates, with the full price broken down before you commit.
                </p>
                <p class="mt-3 text-sm leading-relaxed text-muted">
                    Every booking is held for 60 minutes while you complete payment, and each status change is tracked on your booking timeline. Need a receipt? Download the invoice PDF once your payment is verified.
                </p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="map-pin" class="h-4 w-4" /></div>
                    <div>
                        <p class="text-sm font-bold">Across Indonesia</p>
                        <p class="mt-0.5 text-sm text-muted">From Bali to Jakarta, Yogyakarta and beyond.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-card border border-line bg-white p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="clock" class="h-4 w-4" /></div>
                    <div>
                        <p class="text-sm font-bold">60-minute room hold</p>
                        <p class="mt-0.5 text-sm text-muted">Your room stays reserved while you pay.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-3">
            <div class="rounded-card border border-line bg-white p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="shield" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Verified stays</p>
                <p class="mt-1 text-sm leading-relaxed text-muted">Hotels and rooms are managed by admins, with reviews moderated before they appear.</p>
            </div>
            <div class="rounded-card border border-line bg-white p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="check" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Transparent prices</p>
                <p class="mt-1 text-sm leading-relaxed text-muted">See the full cost per night and total before sending a booking request.</p>
            </div>
            <div class="rounded-card border border-line bg-white p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="message-circle" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">WhatsApp updates</p>
                <p class="mt-1 text-sm leading-relaxed text-muted">Get notified when your booking is received, paid, or ready for check-in.</p>
            </div>
        </div>

        <div class="mt-10 rounded-card bg-brand-900 p-6 text-white sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold">Ready to book?</h2>
                    <p class="mt-1 text-sm text-white/75">Browse verified hotels across Indonesia and lock your room in minutes.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('hotels.index') }}" wire:navigate class="btn-primary shrink-0 bg-white text-brand-700 hover:bg-white/90">Find a hotel</a>
                    <a href="{{ route('contact') }}" wire:navigate class="inline-flex shrink-0 items-center justify-center rounded-control border border-white/30 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-white/10">Contact us</a>
                </div>
            </div>
        </div>
    </section>
@endsection
