@extends('layouts.front')

@section('title', 'Checkout (Classic Blade) — NusaStay')

@section('content')
    @php($steps = [1 => 'Summary', 2 => 'Guest details', 3 => 'Payment', 4 => 'Pay & confirm'])

    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1240px] px-4 py-4 sm:px-6">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
                <span>/</span>
                <a href="{{ route('classic.hotels.show', $room->hotel->slug) }}" class="hover:text-ink">{{ $room->hotel->name }}</a>
                <span>/</span>
                <span class="font-semibold text-ink">Checkout (Classic MPA)</span>
            </nav>
        </div>
    </div>

    <div class="mx-auto max-w-[1100px] px-4 py-6 sm:px-6">
        <h1 class="text-xl font-bold sm:text-2xl">Complete your booking</h1>
        <p class="mt-1 text-sm text-muted">Three short steps with traditional server-side form submission.</p>

        <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0">
                <ol class="mb-5 flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @foreach ($steps as $number => $label)
                        <li class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $step >= $number ? 'bg-brand-500 text-white' : 'bg-surface text-muted' }}">
                                @if ($step > $number)
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                @else
                                    {{ $number }}
                                @endif
                            </span>
                            <span class="{{ $step >= $number ? 'text-ink' : 'text-muted' }}">{{ $label }}</span>
                            @unless ($loop->last)
                                <span class="mx-1 hidden h-px w-6 bg-line sm:block"></span>
                            @endunless
                        </li>
                    @endforeach
                </ol>

                @error('booking')
                    <div class="mb-4 rounded-card border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                @enderror

                <div class="rounded-card border border-line bg-white p-5">
                    @if ($step === 1)
                        <form method="POST" action="{{ route('classic.checkout.post') }}">
                            @csrf
                            <input type="hidden" name="room_id" value="{{ $room->id }}">
                            <input type="hidden" name="action" value="next_1">
                            <input type="hidden" name="customer_name" value="{{ $customer_name }}">
                            <input type="hidden" name="phone" value="{{ $phone }}">
                            <input type="hidden" name="notes" value="{{ $notes }}">
                            <input type="hidden" name="payment_method" value="{{ $payment_method }}">

                            <h2 class="text-base font-bold">Your stay</h2>
                            <p class="mt-1 text-sm text-muted">{{ $room->hotel->name }} · {{ $room->roomType->name }}</p>

                            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                                <div>
                                    <p class="label">Check-in</p>
                                    <input name="check_in" value="{{ $check_in }}" type="date" min="{{ now()->toDateString() }}" class="field">
                                    @error('check_in') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <p class="label">Check-out</p>
                                    <input name="check_out" value="{{ $check_out }}" type="date" min="{{ now()->addDay()->toDateString() }}" class="field">
                                    @error('check_out') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <p class="label">Guests</p>
                                    <select name="guests" class="field">
                                        @for ($i = 1; $i <= $room->roomType->capacity; $i++)
                                            <option value="{{ $i }}" @selected($guests === $i)>{{ $i }} {{ $i === 1 ? 'guest' : 'guests' }}</option>
                                        @endfor
                                    </select>
                                    @error('guests') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="mt-4 flex items-center gap-3 rounded-control bg-surface px-4 py-3 text-sm">
                                <x-icon name="clock" class="h-4 w-4 text-brand-600" />
                                {{ $nights }} {{ $nights === 1 ? 'night' : 'nights' }} · Rp {{ number_format((float) $room->price, 0, ',', '.') }} per night
                            </div>

                            <div class="mt-5 flex justify-end">
                                <button type="submit" class="btn-primary">Continue to guest details</button>
                            </div>
                        </form>
                    @elseif ($step === 2)
                        <form method="POST" action="{{ route('classic.checkout.post') }}">
                            @csrf
                            <input type="hidden" name="room_id" value="{{ $room->id }}">
                            <input type="hidden" name="check_in" value="{{ $check_in }}">
                            <input type="hidden" name="check_out" value="{{ $check_out }}">
                            <input type="hidden" name="guests" value="{{ $guests }}">
                            <input type="hidden" name="payment_method" value="{{ $payment_method }}">

                            <h2 class="text-base font-bold">Guest details</h2>
                            <p class="mt-1 text-sm text-muted">We use these details for the booking and WhatsApp updates.</p>

                            <div class="mt-5 space-y-4">
                                <div>
                                    <label class="label">Guest name <span class="text-accent">*</span></label>
                                    <input name="customer_name" value="{{ $customer_name }}" type="text" placeholder="Name on the booking" class="field">
                                    @error('customer_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label">WhatsApp number <span class="text-accent">*</span></label>
                                    <input name="phone" value="{{ $phone }}" type="text" placeholder="6281234567890" class="field">
                                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label">Special requests</label>
                                    <textarea name="notes" rows="3" placeholder="Late check-in, high floor, extra pillow…" class="field">{{ $notes }}</textarea>
                                    @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="mt-5 flex justify-between">
                                <button type="submit" name="action" value="back_2" class="btn-ghost border border-line">Back</button>
                                <button type="submit" name="action" value="next_2" class="btn-primary">Continue to payment</button>
                            </div>
                        </form>
                    @elseif ($step === 3)
                        <form method="POST" action="{{ route('classic.checkout.post') }}">
                            @csrf
                            <input type="hidden" name="room_id" value="{{ $room->id }}">
                            <input type="hidden" name="check_in" value="{{ $check_in }}">
                            <input type="hidden" name="check_out" value="{{ $check_out }}">
                            <input type="hidden" name="guests" value="{{ $guests }}">
                            <input type="hidden" name="customer_name" value="{{ $customer_name }}">
                            <input type="hidden" name="phone" value="{{ $phone }}">
                            <input type="hidden" name="notes" value="{{ $notes }}">

                            <h2 class="text-base font-bold">Payment method</h2>
                            <p class="mt-1 text-sm text-muted">Both methods are simulated. No real money moves.</p>

                            <div class="mt-5 space-y-3">
                                <label class="flex cursor-pointer items-start gap-3 rounded-card border p-4 {{ $payment_method === 'bank_transfer' ? 'border-brand-500 bg-brand-50/50' : 'border-line' }}">
                                    <input type="radio" name="payment_method" value="bank_transfer" @checked($payment_method === 'bank_transfer') class="mt-0.5 border-line text-brand-500 focus:ring-brand-500">
                                    <span>
                                        <span class="block text-sm font-bold">Bank transfer</span>
                                        <span class="mt-0.5 block text-xs text-muted">Get a virtual account number, upload your proof, and wait for verification.</span>
                                    </span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-card border p-4 {{ $payment_method === 'ewallet_sim' ? 'border-brand-500 bg-brand-50/50' : 'border-line' }}">
                                    <input type="radio" name="payment_method" value="ewallet_sim" @checked($payment_method === 'ewallet_sim') class="mt-0.5 border-line text-brand-500 focus:ring-brand-500">
                                    <span>
                                        <span class="block text-sm font-bold">E-wallet (instant)</span>
                                        <span class="mt-0.5 block text-xs text-muted">Simulated QR payment. Confirmed automatically in a moment.</span>
                                    </span>
                                </label>
                            </div>
                            @error('payment_method') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-5 flex justify-between">
                                <button type="submit" name="action" value="back_3" class="btn-ghost border border-line">Back</button>
                                <button type="submit" name="action" value="pay" class="btn-primary">Pay Rp {{ number_format($total, 0, ',', '.') }}</button>
                            </div>
                        </form>
                    @elseif ($step === 4 && $booking)
                        @if ($booking->status === 'paid')
                            <div class="rounded-card bg-emerald-50 p-5 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-600 text-white"><x-icon name="check" class="h-6 w-6" /></div>
                                <h2 class="mt-3 text-lg font-bold text-emerald-900">Booking confirmed</h2>
                                <p class="mt-1 text-sm text-emerald-800">Payment received. Your booking code is <span class="font-bold">{{ $booking->booking_code }}</span>.</p>
                                <div class="mt-4 flex flex-wrap justify-center gap-2">
                                    <a href="{{ route('bookings.invoice', $booking) }}" class="btn-primary">Download invoice</a>
                                    <a href="{{ route('my-bookings') }}" class="btn-secondary">My bookings</a>
                                </div>
                            </div>
                        @else
                            <div>
                                <h2 class="text-base font-bold">Booking {{ $booking->booking_code }}</h2>
                                <p class="mt-0.5 text-sm text-muted">Waiting for payment (held for 60 minutes). Reference: {{ $payment?->reference_code }}.</p>
                                <a href="{{ route('my-bookings') }}" class="btn-primary mt-4 inline-flex">Go to My bookings</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <aside>
                <div class="sticky top-4 rounded-card border border-line bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">Booking summary</p>
                    <img src="{{ $room->image }}" alt="{{ $room->hotel->name }}" class="mt-3 h-28 w-full rounded-control object-cover">
                    <div class="mt-3">
                        <p class="text-sm font-bold">{{ $room->hotel->name }}</p>
                        <p class="text-xs text-muted">{{ $room->hotel->city }} · {{ $room->roomType->name }}</p>
                    </div>
                    <dl class="mt-4 space-y-2 border-t border-line pt-3 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">Check-in</dt><dd class="font-semibold">{{ \Illuminate\Support\Carbon::parse($check_in)->translatedFormat('j M Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Check-out</dt><dd class="font-semibold">{{ \Illuminate\Support\Carbon::parse($check_out)->translatedFormat('j M Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Nights</dt><dd class="font-semibold">{{ $nights }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Guests</dt><dd class="font-semibold">{{ $guests }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Room price</dt><dd class="font-semibold">Rp {{ number_format((float) $room->price, 0, ',', '.') }}</dd></div>
                    </dl>
                    <div class="mt-4 flex items-center justify-between border-t border-line pt-3">
                        <span class="text-sm font-semibold">Total</span>
                        <span class="text-lg font-extrabold text-accent">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
