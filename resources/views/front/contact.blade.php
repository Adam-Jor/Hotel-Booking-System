@extends('layouts.front')

@section('title', 'Contact — NusaStay')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1240px] px-4 py-10 sm:px-6 sm:py-14">
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">Contact</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">We are here to help</h1>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted sm:text-base">
                Questions about a booking, payment or an upcoming stay? Reach the NusaStay team through any channel below.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-[1240px] px-4 py-10 sm:px-6 sm:py-12">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="mailto:hello@nusastay.test" class="rounded-card border border-line bg-white p-5 transition-colors hover:border-brand-300">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="message-circle" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Email</p>
                <p class="mt-1 text-sm text-muted">hello@nusastay.test</p>
            </a>
            <a href="tel:+622150001234" class="rounded-card border border-line bg-white p-5 transition-colors hover:border-brand-300">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="user" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Phone</p>
                <p class="mt-1 text-sm text-muted">+62 21 5000 1234</p>
            </a>
            <div class="rounded-card border border-line bg-white p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="map-pin" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Office</p>
                <p class="mt-1 text-sm text-muted">Jakarta, Indonesia</p>
            </div>
            <div class="rounded-card border border-line bg-white p-5">
                <div class="flex h-9 w-9 items-center justify-center rounded-control bg-brand-50 text-brand-600"><x-icon name="clock" class="h-4 w-4" /></div>
                <p class="mt-3 text-sm font-bold">Support hours</p>
                <p class="mt-1 text-sm text-muted">Mon–Sun, 08:00–22:00 WIB</p>
            </div>
        </div>

        <div class="mt-10 grid gap-8 lg:grid-cols-[1fr_1.2fr]">
            <div>
                <h2 class="text-xl font-bold sm:text-2xl">Frequently asked</h2>
                <p class="mt-1 text-sm text-muted">Quick answers to the questions guests ask most.</p>
                <div class="mt-4 flex items-center gap-3 rounded-card border border-line bg-white p-4">
                    <x-icon name="shield" class="h-5 w-5 shrink-0 text-brand-600" />
                    <p class="text-sm text-muted">Payments are verified manually. Upload proof from <a href="{{ route('my-bookings') }}" wire:navigate class="font-semibold text-brand-600 hover:text-brand-700">My bookings</a>.</p>
                </div>
            </div>

            <div class="divide-y divide-line rounded-card border border-line bg-white">
                <details class="group p-5">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-bold list-none">
                        How long does payment verification take?
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted" />
                    </summary>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Usually within one hour during support hours. You get a WhatsApp notification once the payment is approved.</p>
                </details>
                <details class="group p-5">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-bold list-none">
                        Can I cancel a booking?
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted" />
                    </summary>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Yes. Pending and paid bookings can be cancelled from My bookings. The room is released immediately and the status is recorded on your invoice.</p>
                </details>
                <details class="group p-5">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-bold list-none">
                        Where do I find my invoice?
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted" />
                    </summary>
                    <p class="mt-2 text-sm leading-relaxed text-muted">After your payment is verified, open My bookings and download the PDF invoice from the booking card.</p>
                </details>
                <details class="group p-5">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 text-sm font-bold list-none">
                        Which payment methods are supported?
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-muted" />
                    </summary>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Bank transfer with proof upload, plus simulated e-wallet and cash payment at the front desk.</p>
                </details>
            </div>
        </div>

        <div class="mt-10">
            <livewire:front.contact-form />
        </div>

        <div class="mt-10 rounded-card bg-brand-900 p-6 text-white sm:p-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold">Ready to book?</h2>
                    <p class="mt-1 text-sm text-white/75">Browse verified hotels across Indonesia and lock your room in minutes.</p>
                </div>
                <a href="{{ route('hotels.index') }}" wire:navigate class="btn-primary shrink-0 bg-white text-brand-700 hover:bg-white/90">Find a hotel</a>
            </div>
        </div>
    </section>
@endsection
