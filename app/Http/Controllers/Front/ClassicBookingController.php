<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\RoomNotAvailableException;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Hotel;
use App\Models\Room;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ClassicBookingController
{
    public function hotels(Request $request)
    {
        $city = trim((string) $request->query('city', ''));
        [$checkIn, $checkOut, $nights] = $this->dateRange($request);
        $guests = max(1, min(6, (int) $request->query('guests', 2)));
        $sort = (string) $request->query('sort', 'recommended');
        $minPrice = $request->filled('min_price') ? (int) $request->query('min_price') : null;
        $maxPrice = $request->filled('max_price') ? (int) $request->query('max_price') : null;
        $star = $request->filled('star') ? (int) $request->query('star') : null;
        $facility = $request->filled('facility') ? (int) $request->query('facility') : null;

        $conflict = function ($q) use ($checkIn, $checkOut) {
            $q->where('archived', 0)
                ->where('check_in_date', '<', $checkOut)
                ->where('check_out_date', '>', $checkIn)
                ->where(function ($q) {
                    $q->where('status', 'paid')
                        ->orWhere(fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', now()));
                });
        };

        $roomFilter = function ($q) use ($conflict) {
            $q->where('archived', 0)
                ->where('status', 'available')
                ->whereDoesntHave('bookings', $conflict);
        };

        $query = Hotel::query()
            ->active()
            ->with('facilities')
            ->withMin(['rooms' => $roomFilter], 'price')
            ->withAvg('reviews', 'rating')
            ->withCount(['reviews'])
            ->whereHas('rooms', $roomFilter)
            ->when($city !== '', fn ($q) => $q->where(function ($q) use ($city) {
                $q->where('city', 'like', "%{$city}%")
                    ->orWhere('name', 'like', "%{$city}%");
            }))
            ->when($star, fn ($q) => $q->where('star_rating', '>=', $star))
            ->when($facility, fn ($q) => $q->whereHas('facilities', fn ($q) => $q->where('tbl_facilities.id', $facility)))
            ->when($minPrice, fn ($q) => $q->whereHas('rooms', fn ($r) => $roomFilter($r)->where('price', '>=', $minPrice)))
            ->when($maxPrice, fn ($q) => $q->whereHas('rooms', fn ($r) => $roomFilter($r)->where('price', '<=', $maxPrice)));

        $query = match ($sort) {
            'price_asc' => $query->orderBy('rooms_min_price'),
            'price_desc' => $query->orderByDesc('rooms_min_price'),
            'rating' => $query->orderByDesc('reviews_avg_rating'),
            default => $query->orderByDesc('star_rating')->orderByDesc('reviews_count'),
        };

        return view('front.classic.hotels', [
            'hotels' => $query->paginate(12)->withQueryString(),
            'cities' => Hotel::active()->distinct()->orderBy('city')->pluck('city'),
            'facilities' => Facility::where('archived', 0)->orderBy('name')->get(),
            'city' => $city,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => $guests,
            'sort' => $sort,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'star' => $star,
            'facility' => $facility,
            'nights' => $nights,
        ]);
    }

    public function show(Request $request, Hotel $hotel, AvailabilityService $availability)
    {
        abort_unless($hotel->status === 1 && ! $hotel->archived, 404);

        $hotel->load([
            'images',
            'facilities',
            'reviews' => fn ($q) => $q->latest()->limit(6),
            'reviews.user',
        ]);

        [$checkIn, $checkOut, $nights] = $this->dateRange($request);
        $guests = max(1, min(6, (int) $request->query('guests', 2)));
        $monthParam = (string) $request->query('month', Carbon::parse($checkIn)->format('Y-m'));
        $monthStart = preg_match('/^\d{4}-\d{2}$/', $monthParam)
            ? Carbon::parse($monthParam.'-01')->startOfMonth()
            : Carbon::parse($checkIn)->startOfMonth();
        if ($monthStart->isBefore(Carbon::today()->startOfMonth())) {
            $monthStart = Carbon::today()->startOfMonth();
        }

        $rooms = $availability->availableRoomsQuery($hotel->id, $checkIn, $checkOut)
            ->with('roomType')
            ->orderBy('price')
            ->get();

        $rating = round((float) ($hotel->reviews->avg('rating') ?: 0), 1);

        return view('front.classic.hotel-detail', [
            'hotel' => $hotel,
            'rating' => $rating,
            'rooms' => $rooms,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => $guests,
            'nights' => $nights,
            'calendar' => $this->monthAvailability($hotel->id, $monthStart),
        ]);
    }

    public function checkout(Request $request)
    {
        $room = Room::with('hotel', 'roomType')
            ->where('archived', 0)
            ->findOrFail($request->query('room_id'));

        [$checkIn, $checkOut, $nights] = $this->dateRange($request);
        $guests = max(1, min($room->roomType->capacity, (int) $request->query('guests', 2)));

        $booking = null;
        $payment = null;
        $step = 1;

        if ($request->filled('booking_id')) {
            $booking = Booking::with('payments')->findOrFail($request->query('booking_id'));
            abort_unless($booking->id_user === auth()->id(), 403);
            $payment = $booking->payments->sortByDesc('id')->first();
            $checkIn = $booking->check_in_date->toDateString();
            $checkOut = $booking->check_out_date->toDateString();
            $nights = $booking->total_nights;
            $guests = $booking->guest_count;
            $step = 4;
        }

        return view('front.classic.checkout', $this->checkoutState($room, [
            'step' => $step,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => $guests,
            'customer_name' => auth()->user()->name,
            'phone' => auth()->user()->phone ?? '',
            'notes' => '',
            'payment_method' => 'bank_transfer',
            'booking' => $booking,
            'payment' => $payment,
        ]));
    }

    public function checkoutPost(Request $request, BookingService $bookings, PaymentService $payments)
    {
        $room = Room::with('hotel', 'roomType')
            ->where('archived', 0)
            ->findOrFail($request->input('room_id'));

        $action = (string) $request->input('action', 'next_1');
        $state = [
            'check_in' => (string) $request->input('check_in', Carbon::today()->toDateString()),
            'check_out' => (string) $request->input('check_out', Carbon::tomorrow()->toDateString()),
            'guests' => (int) $request->input('guests', 2),
            'customer_name' => (string) $request->input('customer_name', auth()->user()->name),
            'phone' => (string) $request->input('phone', auth()->user()->phone ?? ''),
            'notes' => (string) $request->input('notes', ''),
            'payment_method' => (string) $request->input('payment_method', 'bank_transfer'),
            'booking' => null,
            'payment' => null,
        ];

        if ($action === 'back_2') {
            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 1] + $state));
        }

        if ($action === 'back_3') {
            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 2] + $state));
        }

        if ($action === 'next_1') {
            $validator = validator($state, [
                'check_in' => ['required', 'date', 'after_or_equal:today'],
                'check_out' => ['required', 'date', 'after:check_in'],
                'guests' => ['required', 'integer', 'min:1', 'max:'.$room->roomType->capacity],
            ]);
            if ($validator->fails() || $this->nights($state['check_in'], $state['check_out']) > (int) config('booking.max_nights', 30)) {
                if (! $validator->fails()) {
                    $validator->errors()->add('check_out', 'Maximum stay is 30 nights.');
                }

                return view('front.classic.checkout', $this->checkoutState($room, ['step' => 1] + $state))
                    ->withErrors($validator);
            }

            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 2] + $state));
        }

        if ($action === 'next_2') {
            $validator = validator($state, [
                'customer_name' => ['required', 'string', 'max:120'],
                'phone' => ['required', 'string', 'regex:/^62[0-9]{8,13}$/'],
                'notes' => ['nullable', 'string', 'max:500'],
            ], ['phone.regex' => 'Use WhatsApp format starting with 62.']);
            if ($validator->fails()) {
                return view('front.classic.checkout', $this->checkoutState($room, ['step' => 2] + $state))
                    ->withErrors($validator);
            }

            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 3] + $state));
        }

        $validator = validator($state, [
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$room->roomType->capacity],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^62[0-9]{8,13}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:bank_transfer,ewallet_sim'],
        ]);

        if ($validator->fails() || $this->nights($state['check_in'], $state['check_out']) > (int) config('booking.max_nights', 30)) {
            if (! $validator->fails()) {
                $validator->errors()->add('check_out', 'Maximum stay is 30 nights.');
            }

            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 3] + $state))
                ->withErrors($validator);
        }

        try {
            $booking = $bookings->createPending([
                'id_room' => $room->id,
                'check_in' => $state['check_in'],
                'check_out' => $state['check_out'],
                'guest_count' => $state['guests'],
                'customer_name' => $state['customer_name'],
                'notes' => $state['notes'] ?: null,
            ], auth()->user(), $state['payment_method']);

            if ($state['payment_method'] === 'ewallet_sim') {
                $payments->payWithEwallet($booking->payments->first());
            }

            return redirect()->route('classic.checkout', [
                'room_id' => $room->id,
                'booking_id' => $booking->id,
            ]);
        } catch (RoomNotAvailableException) {
            return view('front.classic.checkout', $this->checkoutState($room, ['step' => 3] + $state))
                ->withErrors(['booking' => 'Room was just booked. Choose another room at this hotel.']);
        }
    }

    private function dateRange(Request $request): array
    {
        $checkIn = (string) $request->query('check_in', Carbon::today()->toDateString());
        $checkOut = (string) $request->query('check_out', Carbon::tomorrow()->toDateString());

        try {
            $in = Carbon::parse($checkIn);
        } catch (\Throwable) {
            $in = Carbon::today();
        }
        try {
            $out = Carbon::parse($checkOut);
        } catch (\Throwable) {
            $out = $in->copy()->addDay();
        }

        if ($out->lte($in)) {
            $out = $in->copy()->addDay();
        }

        return [$in->toDateString(), $out->toDateString(), max(1, (int) $in->diffInDays($out))];
    }

    private function nights(string $checkIn, string $checkOut): int
    {
        return max(1, (int) Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));
    }

    private function checkoutState(Room $room, array $state): array
    {
        $nights = $this->nights($state['check_in'], $state['check_out']);
        $tax = (float) config('booking.tax_percent', 0);

        return $state + [
            'room' => $room,
            'nights' => $nights,
            'total' => (float) $room->price * $nights * (1 + $tax / 100),
        ];
    }

    private function monthAvailability(int $hotelId, Carbon $start): array
    {
        $end = $start->copy()->endOfMonth();
        $capacity = Room::where('id_hotel', $hotelId)->where('status', 'available')->count();

        $bookings = Booking::whereHas('room', fn ($q) => $q->withoutGlobalScope('archived')->where('id_hotel', $hotelId))
            ->where('check_in_date', '<', $end->copy()->addDay())
            ->where('check_out_date', '>', $start)
            ->where(function ($q) {
                $q->where('status', 'paid')
                    ->orWhere(fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', now()));
            })
            ->get(['check_in_date', 'check_out_date']);

        $days = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $date = $day->toDateString();
            $taken = $bookings->filter(fn (Booking $b) => $b->check_in_date->toDateString() <= $date
                && $b->check_out_date->toDateString() > $date)->count();
            $days[$date] = max(0, $capacity - $taken);
        }

        return ['start' => $start, 'days' => $days, 'capacity' => $capacity];
    }
}
