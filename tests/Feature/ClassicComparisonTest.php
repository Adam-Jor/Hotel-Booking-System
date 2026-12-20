<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassicComparisonTest extends TestCase
{
    use RefreshDatabase;

    private function seedHotelRoom(): array
    {
        $hotel = Hotel::create([
            'name' => 'Bali Classic Inn',
            'slug' => 'bali-classic-inn',
            'city' => 'Bali',
            'address' => 'Jl. Pantai Kuta No. 1',
            'description' => 'Test hotel',
            'star_rating' => 4,
            'status' => 1,
        ]);

        $type = RoomType::create([
            'name' => 'Deluxe',
            'capacity' => 2,
            'description' => 'Deluxe room',
        ]);

        $room = Room::create([
            'id_hotel' => $hotel->id,
            'id_room_type' => $type->id,
            'room_number' => '101',
            'price' => 500000,
            'status' => 'available',
        ]);

        return [$hotel, $room];
    }

    public function test_classic_search_and_detail_render_without_livewire(): void
    {
        [$hotel] = $this->seedHotelRoom();

        $search = $this->get(route('classic.hotels.index', ['city' => 'Bali', 'sort' => 'price_asc']));
        $search->assertOk()
            ->assertSee('Bali Classic Inn')
            ->assertDontSee('livewire.min.js');

        $detail = $this->get(route('classic.hotels.show', [
            'hotel' => $hotel->slug,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
        ]));
        $detail->assertOk()
            ->assertSee('Room 101')
            ->assertDontSee('livewire.min.js');
    }

    public function test_classic_checkout_requires_auth_and_completes_three_steps(): void
    {
        [, $room] = $this->seedHotelRoom();
        $user = User::factory()->create(['role' => 'customer', 'phone' => '6281234567890']);

        $this->get(route('classic.checkout', ['room_id' => $room->id]))->assertRedirect(route('login'));

        $checkIn = now()->addDays(5)->toDateString();
        $checkOut = now()->addDays(7)->toDateString();

        $this->actingAs($user)->post(route('classic.checkout.post'), [
            'room_id' => $room->id,
            'action' => 'next_1',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
        ])->assertOk()->assertSee('Guest details');

        $this->actingAs($user)->post(route('classic.checkout.post'), [
            'room_id' => $room->id,
            'action' => 'next_2',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'customer_name' => $user->name,
            'phone' => '6281234567890',
            'notes' => 'Quiet floor',
        ])->assertOk()->assertSee('Payment method');

        $pay = $this->actingAs($user)->post(route('classic.checkout.post'), [
            'room_id' => $room->id,
            'action' => 'pay',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'customer_name' => $user->name,
            'phone' => '6281234567890',
            'notes' => 'Quiet floor',
            'payment_method' => 'ewallet_sim',
        ]);

        $booking = Booking::firstOrFail();
        $this->assertSame('paid', $booking->status);
        $pay->assertRedirect(route('classic.checkout', ['room_id' => $room->id, 'booking_id' => $booking->id]));
    }
}
