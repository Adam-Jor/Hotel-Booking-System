<?php

namespace App\Livewire\Admin;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use App\Livewire\Concerns\AuthorizesAdmin;
use Livewire\Component;

class QuickBookingForm extends Component
{
    use AuthorizesAdmin;

    public string $customer_name = '';
    public ?int $hotel_id = null;
    public ?int $room_id = null;
    public string $check_in = '';
    public string $check_out = '';

    public function mount(): void
    {
        $this->check_in = Carbon::today()->toDateString();
        $this->check_out = Carbon::tomorrow()->toDateString();
    }

    public function save(BookingService $bookings)
    {
        $this->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'hotel_id' => ['required', 'exists:tbl_hotels,id'],
            'room_id' => ['required', 'exists:tbl_rooms,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        $room = Room::where('id_hotel', $this->hotel_id)->findOrFail($this->room_id);
        $nights = Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out));

        $user = User::firstOrCreate(
            ['email' => 'walkin@nusastay.local'],
            [
                'name' => 'Walk-in guest',
                'username' => 'walkin',
                'password' => \Illuminate\Support\Str::random(40),
                'role' => 'customer',
                'status' => 0,
            ]
        );

        Booking::create([
            'booking_code' => $bookings->nextCode(),
            'id_user' => $user->id,
            'id_room' => $room->id,
            'customer_name' => $this->customer_name,
            'guest_count' => 1,
            'check_in_date' => $this->check_in,
            'check_out_date' => $this->check_out,
            'total_nights' => $nights,
            'price_per_night' => $room->price,
            'total_price' => (float) $room->price * $nights,
            'status' => 'draft',
        ]);

        $this->reset(['customer_name', 'hotel_id', 'room_id']);
        $this->check_in = Carbon::today()->toDateString();
        $this->check_out = Carbon::tomorrow()->toDateString();

        $this->dispatch('booking-created');
        $this->dispatch('toast', message: 'Draft booking created.');
    }

    public function render()
    {
        return view('livewire.admin.quick-booking-form', [
            'hotels' => Hotel::active()->orderBy('name')->get(),
            'rooms' => $this->hotel_id
                ? Room::where('id_hotel', $this->hotel_id)->where('archived', 0)->with('roomType')->orderBy('room_number')->get()
                : collect(),
        ]);
    }
}
