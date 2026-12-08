<?php

namespace App\Livewire\Front;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use Livewire\Component;

class RoomAvailability extends Component
{
    public int $hotelId;
    public string $check_in = '';
    public string $check_out = '';
    public int $guests = 2;
    public string $month = '';

    public function mount(int $hotelId): void
    {
        $this->hotelId = $hotelId;
        $this->check_in = (string) request('check_in', Carbon::today()->toDateString());
        $this->check_out = (string) request('check_out', Carbon::tomorrow()->toDateString());
        $this->guests = (int) request('guests', 2);
        $this->month = Carbon::parse($this->check_in)->format('Y-m');
    }

    public function updated($property): void
    {
        if (in_array($property, ['check_in', 'check_out'], true)) {
            if (Carbon::parse($this->check_out)->lte(Carbon::parse($this->check_in))) {
                $this->check_out = Carbon::parse($this->check_in)->addDay()->toDateString();
            }
        }

        if ($property === 'check_in' && $this->check_in) {
            $this->month = Carbon::parse($this->check_in)->format('Y-m');
        }
    }

    public function changeMonth(int $delta): void
    {
        $target = Carbon::parse($this->month.'-01')->addMonthsNoOverflow($delta);

        if ($target->isBefore(Carbon::today()->startOfMonth())) {
            return;
        }

        $this->month = $target->format('Y-m');
    }

    public function pickDay(string $date): void
    {
        if (Carbon::parse($date)->isBefore(Carbon::today())) {
            return;
        }

        $this->check_in = $date;
        $this->check_out = Carbon::parse($date)->addDay()->toDateString();
    }

    /**
     * Free-room count per day for the displayed month.
     *
     * @return array{start: Carbon, days: array<string, int>, capacity: int}
     */
    public function monthAvailability(int $hotelId): array
    {
        $start = Carbon::parse($this->month.'-01')->startOfMonth();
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
            $taken = $bookings->filter(fn (Booking $booking) => $booking->check_in_date->toDateString() <= $date
                && $booking->check_out_date->toDateString() > $date)->count();

            $days[$date] = max(0, $capacity - $taken);
        }

        return ['start' => $start, 'days' => $days, 'capacity' => $capacity];
    }

    public function render(AvailabilityService $availability)
    {
        $hotel = Hotel::findOrFail($this->hotelId);
        $nights = max(1, Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out)));

        $rooms = $availability->availableRoomsQuery($hotel->id, $this->check_in, $this->check_out)
            ->with('roomType')
            ->orderBy('price')
            ->get();

        return view('livewire.front.room-availability', [
            'rooms' => $rooms,
            'nights' => $nights,
            'hotel' => $hotel,
            'calendar' => $this->monthAvailability($hotel->id),
        ]);
    }
}
