<?php

namespace Tests\Feature;

use App\Exceptions\RoomNotAvailableException;
use App\Livewire\Front\RoomAvailability;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RoomHoldAndAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $guestA;
    private User $guestB;
    private Hotel $hotel;
    private Room $room;
    private Room $secondRoom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->guestA = User::factory()->create(['role' => 'customer']);
        $this->guestB = User::factory()->create(['role' => 'customer']);

        $this->hotel = Hotel::create([
            'name' => 'Nusa Heritage Hotel',
            'slug' => 'nusa-heritage-hotel',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Malioboro 10',
            'star_rating' => 4,
            'description' => 'Hotel uji mekanisme hold kamar.',
            'status' => 1,
        ]);

        $type = RoomType::create([
            'name' => 'Superior',
            'slug' => 'superior',
            'capacity' => 2,
            'description' => 'City view.',
        ]);

        $this->room = Room::create([
            'id_hotel' => $this->hotel->id,
            'id_room_type' => $type->id,
            'room_number' => '201',
            'slug' => 'nusa-heritage-superior-201',
            'price' => 500000,
            'status' => 'available',
        ]);

        $this->secondRoom = Room::create([
            'id_hotel' => $this->hotel->id,
            'id_room_type' => $type->id,
            'room_number' => '202',
            'slug' => 'nusa-heritage-superior-202',
            'price' => 500000,
            'status' => 'available',
        ]);
    }

    private function book(User $user, Room $room, string $in, string $out): Booking
    {
        return app(BookingService::class)->createPending([
            'id_room' => $room->id,
            'check_in' => $in,
            'check_out' => $out,
            'guest_count' => 2,
            'customer_name' => $user->name,
        ], $user);
    }

    public function test_active_hold_sets_configurable_expiration_window(): void
    {
        config(['booking.hold_minutes' => 60]);
        $in = Carbon::today()->addDays(10)->toDateString();
        $out = Carbon::today()->addDays(12)->toDateString();

        $booking = $this->book($this->guestA, $this->room, $in, $out);

        $this->assertSame('pending', $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertTrue(abs($booking->expires_at->diffInMinutes(now(), true) - 60) <= 1);
        $this->assertMatchesRegularExpression('/^BKG-\d{6}-[A-F0-9]{8}$/', $booking->booking_code);
    }

    public function test_date_overlap_matrix_blocks_all_conflicting_intervals(): void
    {
        $availability = app(AvailabilityService::class);
        $baseIn = Carbon::today()->addDays(10)->toDateString();   // D+10
        $baseOut = Carbon::today()->addDays(14)->toDateString();  // D+14

        $this->book($this->guestA, $this->room, $baseIn, $baseOut);

        $conflictCases = [
            'exact match (D+10..D+14)' => [10, 14],
            'partial overlap start (D+8..D+12)' => [8, 12],
            'partial overlap end (D+12..D+16)' => [12, 16],
            'enclosed inside (D+11..D+13)' => [11, 13],
            'enclosing outer (D+9..D+15)' => [9, 15],
            'single day overlap start (D+9..D+11)' => [9, 11],
            'single day overlap end (D+13..D+15)' => [13, 15],
        ];

        foreach ($conflictCases as $label => [$startOffset, $endOffset]) {
            $in = Carbon::today()->addDays($startOffset)->toDateString();
            $out = Carbon::today()->addDays($endOffset)->toDateString();

            $this->assertTrue(
                $availability->hasConflict($this->room->id, $in, $out),
                "Expected conflict for case: {$label}"
            );
        }
    }

    public function test_adjacent_checkout_and_checkin_dates_do_not_conflict(): void
    {
        $availability = app(AvailabilityService::class);
        $baseIn = Carbon::today()->addDays(10)->toDateString();
        $baseOut = Carbon::today()->addDays(14)->toDateString();

        $this->book($this->guestA, $this->room, $baseIn, $baseOut);

        // Previous booking ending on D+10 (check_out == baseIn)
        $beforeIn = Carbon::today()->addDays(8)->toDateString();
        $beforeOut = Carbon::today()->addDays(10)->toDateString();
        $this->assertFalse($availability->hasConflict($this->room->id, $beforeIn, $beforeOut));

        // Next booking starting on D+14 (check_in == baseOut)
        $afterIn = Carbon::today()->addDays(14)->toDateString();
        $afterOut = Carbon::today()->addDays(16)->toDateString();
        $this->assertFalse($availability->hasConflict($this->room->id, $afterIn, $afterOut));

        $nextBooking = $this->book($this->guestB, $this->room, $afterIn, $afterOut);
        $this->assertSame('pending', $nextBooking->status);
    }

    public function test_expired_hold_immediately_releases_availability_even_before_scheduler(): void
    {
        $availability = app(AvailabilityService::class);
        $in = Carbon::today()->addDays(20)->toDateString();
        $out = Carbon::today()->addDays(22)->toDateString();

        $booking = $this->book($this->guestA, $this->room, $in, $out);
        $this->assertTrue($availability->hasConflict($this->room->id, $in, $out));

        // Simulate 61 minutes elapsed without scheduler running yet
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->assertFalse($availability->hasConflict($this->room->id, $in, $out));

        // Guest B can book immediately
        $newBooking = $this->book($this->guestB, $this->room, $in, $out);
        $this->assertSame('pending', $newBooking->status);
        $this->assertNotSame($booking->booking_code, $newBooking->booking_code);
    }

    public function test_expire_bookings_command_cancels_stale_holds_and_fails_pending_payments(): void
    {
        $in = Carbon::today()->addDays(25)->toDateString();
        $out = Carbon::today()->addDays(27)->toDateString();

        $expired = $this->book($this->guestA, $this->room, $in, $out);
        $active = $this->book($this->guestB, $this->secondRoom, $in, $out);

        $expired->update(['expires_at' => now()->subMinutes(5)]);

        $this->artisan('bookings:expire')
            ->expectsOutput('Expired 1 booking(s).')
            ->assertSuccessful();

        $expired->refresh();
        $active->refresh();

        $this->assertSame('cancelled', $expired->status);
        $this->assertSame('expired', $expired->cancel_reason);
        $this->assertNotNull($expired->cancelled_at);
        $this->assertSame('failed', $expired->payments()->first()->status);

        $this->assertSame('pending', $active->status);
        $this->assertSame('pending', $active->payments()->first()->status);
    }

    public function test_cancelled_booking_releases_room_for_rebooking(): void
    {
        $service = app(BookingService::class);
        $in = Carbon::today()->addDays(30)->toDateString();
        $out = Carbon::today()->addDays(32)->toDateString();

        $booking = $this->book($this->guestA, $this->room, $in, $out);
        $service->cancel($booking, 'customer');

        $rebooked = $this->book($this->guestB, $this->room, $in, $out);
        $this->assertSame('pending', $rebooked->status);
    }

    public function test_paid_booking_remains_blocked_after_initial_expires_at_passes(): void
    {
        $in = Carbon::today()->addDays(35)->toDateString();
        $out = Carbon::today()->addDays(37)->toDateString();

        $booking = $this->book($this->guestA, $this->room, $in, $out);
        app(PaymentService::class)->payWithEwallet($booking->payments()->firstOrFail());

        $booking->update(['expires_at' => now()->subHours(2)]);

        $this->assertTrue(app(AvailabilityService::class)->hasConflict($this->room->id, $in, $out));
        $this->artisan('bookings:expire')->expectsOutput('Expired 0 booking(s).')->assertSuccessful();
        $this->assertSame('paid', $booking->fresh()->status);

        $this->expectException(RoomNotAvailableException::class);
        $this->book($this->guestB, $this->room, $in, $out);
    }

    public function test_maintenance_and_archived_rooms_cannot_be_booked(): void
    {
        $in = Carbon::today()->addDays(40)->toDateString();
        $out = Carbon::today()->addDays(42)->toDateString();

        $this->room->update(['status' => 'maintenance']);
        $this->assertSame(1, app(AvailabilityService::class)->availableRoomCount($this->hotel->id, $in, $out));

        $this->expectException(RoomNotAvailableException::class);
        $this->book($this->guestA, $this->room, $in, $out);
    }

    public function test_monthly_calendar_reflects_realtime_pending_holds_and_releases(): void
    {
        $checkIn = Carbon::today()->startOfMonth()->addMonth()->addDays(4);
        $checkOut = $checkIn->copy()->addDays(2);

        $component = new RoomAvailability();
        $component->hotelId = $this->hotel->id;
        $component->month = $checkIn->format('Y-m');

        $before = $component->monthAvailability($this->hotel->id);
        $this->assertSame(2, $before['capacity']);
        $this->assertSame(2, $before['days'][$checkIn->toDateString()]);

        $booking = $this->book($this->guestA, $this->room, $checkIn->toDateString(), $checkOut->toDateString());

        $duringHold = $component->monthAvailability($this->hotel->id);
        $this->assertSame(1, $duringHold['days'][$checkIn->toDateString()]);
        $this->assertSame(1, $duringHold['days'][$checkIn->copy()->addDay()->toDateString()]);
        // Check-out day is free again
        $this->assertSame(2, $duringHold['days'][$checkOut->toDateString()]);

        $booking->update(['expires_at' => now()->subMinute()]);
        $afterExpire = $component->monthAvailability($this->hotel->id);
        $this->assertSame(2, $afterExpire['days'][$checkIn->toDateString()]);
    }
}
