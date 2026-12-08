<?php

namespace Tests\Feature;

use App\Livewire\Admin\ReviewTable;
use App\Livewire\Admin\WhatsappLogTable;
use App\Livewire\Front\ContactForm;
use App\Livewire\Front\RoomAvailability;
use App\Mail\ContactMessageMail;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AuditFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Hotel $hotel;
    private Room $room;
    private User $customer;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);

        $this->hotel = Hotel::create([
            'name' => 'Audit Hotel', 'slug' => 'audit-hotel', 'city' => 'Bali',
            'address' => 'Jl. Audit 1', 'star_rating' => 4, 'description' => 'Test', 'status' => 1,
        ]);

        $type = RoomType::create(['id_hotel' => $this->hotel->id, 'name' => 'Deluxe', 'capacity' => 2]);

        $this->room = Room::create([
            'id_hotel' => $this->hotel->id, 'id_room_type' => $type->id,
            'room_number' => '101', 'price' => 500000, 'status' => 'available',
        ]);
    }

    private function booking(array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'booking_code' => 'BKG-'.fake()->unique()->numerify('####'),
            'id_user' => $this->customer->id,
            'id_room' => $this->room->id,
            'customer_name' => $this->customer->name,
            'guest_count' => 2,
            'check_in_date' => '2026-01-10',
            'check_out_date' => '2026-01-12',
            'total_nights' => 2,
            'price_per_night' => 500000,
            'total_price' => 1000000,
            'status' => 'paid',
        ], $overrides));
    }

    public function test_contact_form_emails_the_staff_inbox(): void
    {
        Mail::fake();

        Livewire::test(ContactForm::class)
            ->set('name', 'Guest One')
            ->set('email', 'guest@example.com')
            ->set('subject', 'Late check-in')
            ->set('message', 'Can we arrive after midnight?')
            ->call('send')
            ->assertHasNoErrors();

        Mail::assertSent(ContactMessageMail::class, fn (ContactMessageMail $mail) => $mail->email === 'guest@example.com'
            && $mail->subjectLine === 'Late check-in');
    }

    public function test_contact_validation_rejects_short_message(): void
    {
        Mail::fake();

        Livewire::test(ContactForm::class)
            ->set('name', 'Guest One')
            ->set('email', 'guest@example.com')
            ->set('subject', 'Hi')
            ->set('message', 'short')
            ->call('send')
            ->assertHasErrors(['message']);

        Mail::assertNothingSent();
    }

    public function test_admin_can_hide_and_publish_a_review(): void
    {
        $booking = $this->booking(['status' => 'completed']);
        $review = Review::create([
            'id_hotel' => $this->hotel->id, 'id_user' => $this->customer->id,
            'id_booking' => $booking->id, 'rating' => 2, 'comment' => 'Great stay',
        ]);

        $this->actingAs($this->admin);
        Livewire::test(ReviewTable::class)->call('toggleHidden', $review->id);
        $this->assertTrue($review->fresh()->archived);

        $this->get(route('hotels.show', $this->hotel->slug))->assertDontSee('Great stay');

        Livewire::test(ReviewTable::class)->call('toggleHidden', $review->id);
        $this->assertFalse($review->fresh()->archived);
        $this->get(route('hotels.show', $this->hotel->slug))->assertSee('Great stay');
    }

    public function test_whatsapp_log_page_lists_messages_and_filters_status(): void
    {
        $booking = $this->booking();
        WhatsappLog::create([
            'id_booking' => $booking->id, 'phone' => '081234567890',
            'message' => 'Booking confirmed', 'status' => 'sent',
        ]);
        WhatsappLog::create(['phone' => '089999999999', 'message' => 'Failed note', 'status' => 'failed']);

        $this->actingAs($this->admin);
        $this->get(route('admin.whatsapp-logs.index'))->assertOk();

        Livewire::test(WhatsappLogTable::class)
            ->assertSee('081234567890')
            ->set('status', 'failed')
            ->assertSee('089999999999')
            ->assertDontSee('081234567890');
    }

    public function test_booking_timeline_marks_payment_and_stay_steps(): void
    {
        $booking = $this->booking(['status' => 'completed']);
        Payment::create([
            'id_booking' => $booking->id, 'payment_method' => 'bank_transfer',
            'amount' => 1000000, 'payment_date' => '2026-01-05',
            'reference_code' => 'PAY-1', 'status' => 'paid',
            'verified_at' => Carbon::parse('2026-01-05 10:00'),
        ]);

        $steps = $booking->fresh()->timeline;

        $this->assertTrue($steps[0]['done']);
        $this->assertTrue($steps[1]['done']);
        $this->assertEquals('2026-01-05 10:00', $steps[1]['at']->format('Y-m-d H:i'));
        $this->assertTrue($steps[2]['done']);
        $this->assertFalse($steps[3]['done']);
    }

    public function test_availability_calendar_counts_paid_bookings_per_day(): void
    {
        $this->booking(['check_in_date' => '2026-02-10', 'check_out_date' => '2026-02-12']);

        $this->actingAs($this->customer);
        $component = Livewire::test(RoomAvailability::class, ['hotelId' => $this->hotel->id])
            ->set('month', '2026-02')
            ->instance();

        $calendar = $component->monthAvailability($this->hotel->id);

        $this->assertSame(0, $calendar['days']['2026-02-10']);
        $this->assertSame(0, $calendar['days']['2026-02-11']);
        $this->assertSame(1, $calendar['days']['2026-02-12']);
        $this->assertSame(1, $calendar['days']['2026-02-09']);
    }

    public function test_custom_error_page_renders(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_admin_review_page_is_protected(): void
    {
        $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));

        $this->actingAs($this->customer)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.reviews.index'))->assertOk();
    }
}
