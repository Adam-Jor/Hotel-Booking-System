<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->customer = User::factory()->create(['role' => 'customer']);

        $hotel = Hotel::create([
            'name' => 'Test Beach Hotel',
            'slug' => 'test-beach-hotel',
            'city' => 'Bali',
            'address' => 'Jl. Pantai 1, Bali',
            'star_rating' => 4,
            'description' => 'A quiet test hotel.',
            'status' => 1,
        ]);

        $type = RoomType::create([
            'name' => 'Deluxe',
            'slug' => 'deluxe',
            'capacity' => 2,
            'description' => 'Sea view.',
        ]);

        $this->room = Room::create([
            'id_hotel' => $hotel->id,
            'id_room_type' => $type->id,
            'room_number' => '101',
            'slug' => 'test-beach-hotel-deluxe-101',
            'price' => 800000,
            'status' => 'available',
        ]);
    }

    private function paidBooking(User $user): Booking
    {
        $booking = Booking::create([
            'booking_code' => 'BKG-'.fake()->unique()->numerify('######'),
            'id_user' => $user->id,
            'id_room' => $this->room->id,
            'customer_name' => $user->name,
            'guest_count' => 2,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'total_nights' => 2,
            'price_per_night' => 800000,
            'total_price' => 1600000,
            'status' => 'paid',
        ]);

        $booking->payments()->create([
            'payment_method' => 'bank_transfer',
            'amount' => 1600000,
            'payment_date' => now(),
            'reference_code' => 'VA-'.fake()->unique()->numerify('########'),
            'status' => 'paid',
        ]);

        return $booking;
    }

    public function test_transactions_page_stores_receipts_and_lists_history(): void
    {
        $booking = $this->paidBooking($this->customer);

        $this->actingAs($this->customer)
            ->get(route('transactions'))
            ->assertOk()
            ->assertSee('Transactions')
            ->assertSee('Test Beach Hotel')
            ->assertSee('Rp 1.600.000');

        $invoice = Invoice::withArchived()->where('id_booking', $booking->id)->firstOrFail();

        $this->assertDatabaseCount('tbl_invoices', 1);
        $this->assertNotNull($invoice->file_path);
        Storage::disk('local')->assertExists($invoice->file_path);

        // Revisiting is idempotent: no duplicate invoice, same stored file.
        $this->actingAs($this->customer)->get(route('transactions'))->assertOk();
        $this->assertDatabaseCount('tbl_invoices', 1);
        $this->assertSame($invoice->file_path, $invoice->fresh()->file_path);
    }

    public function test_customer_can_download_stored_receipt_but_not_someone_elses(): void
    {
        $booking = $this->paidBooking($this->customer);
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($this->customer)->get(route('transactions'))->assertOk();
        $invoice = Invoice::withArchived()->where('id_booking', $booking->id)->firstOrFail();

        $this->actingAs($this->customer)
            ->get(route('transactions.receipt', $invoice))
            ->assertOk()
            ->assertDownload('invoice-'.$invoice->invoice_number.'.pdf');

        $this->actingAs($other)
            ->get(route('transactions.receipt', $invoice))
            ->assertForbidden();
    }

    public function test_existing_invoice_route_persists_the_record(): void
    {
        $booking = $this->paidBooking($this->customer);

        $this->actingAs($this->customer)
            ->get(route('bookings.invoice', $booking))
            ->assertOk();

        $this->assertDatabaseHas('tbl_invoices', ['id_booking' => $booking->id]);
        $invoice = Invoice::withArchived()->where('id_booking', $booking->id)->firstOrFail();
        Storage::disk('local')->assertExists($invoice->file_path);
    }
}
