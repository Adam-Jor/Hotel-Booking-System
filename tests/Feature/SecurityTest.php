<?php

namespace Tests\Feature;

use App\Livewire\Admin\HotelTable;
use App\Livewire\Front\CheckoutWizard;
use App\Livewire\Front\ContactForm;
use App\Mail\ContactMessageMail;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SecurityTest extends TestCase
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
            'name' => 'Secure Hotel', 'slug' => 'secure-hotel', 'city' => 'Bali',
            'address' => 'Jl. Aman 1', 'star_rating' => 4, 'description' => 'Test', 'status' => 1,
        ]);
        $type = RoomType::create(['id_hotel' => $this->hotel->id, 'name' => 'Deluxe', 'capacity' => 2]);
        $this->room = Room::create([
            'id_hotel' => $this->hotel->id, 'id_room_type' => $type->id,
            'room_number' => '201', 'price' => 400000, 'status' => 'available',
        ]);
    }

    private function bookingFor(User $user): Booking
    {
        return Booking::create([
            'booking_code' => 'BKG-'.fake()->unique()->numerify('####'),
            'id_user' => $user->id,
            'id_room' => $this->room->id,
            'customer_name' => $user->name,
            'guest_count' => 1,
            'check_in_date' => '2026-03-10',
            'check_out_date' => '2026-03-11',
            'total_nights' => 1,
            'price_per_night' => 400000,
            'total_price' => 400000,
            'status' => 'pending',
            'expires_at' => now()->addHour(),
        ]);
    }

    public function test_admin_components_reject_customers(): void
    {
        $this->actingAs($this->customer);

        Livewire::test(HotelTable::class)->assertStatus(403);
    }

    public function test_checkout_wizard_rejects_a_payment_owned_by_someone_else(): void
    {
        $victim = User::factory()->create(['role' => 'customer']);
        $victimPayment = $this->bookingFor($victim)->payments()->create([
            'payment_method' => 'bank_transfer',
            'amount' => 400000,
            'reference_code' => 'PAY-VICTIM-1',
            'status' => 'pending',
        ]);

        $this->actingAs($this->customer);
        $component = Livewire::test(CheckoutWizard::class, ['room' => $this->room])->instance();
        $component->payment = $victimPayment;

        try {
            $component->payNow(app(PaymentService::class));
            $this->fail('A guest was allowed to touch another guest payment.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_checkout_wizard_revalidates_guest_count_on_pay(): void
    {
        $this->actingAs($this->customer);

        Livewire::test(CheckoutWizard::class, ['room' => $this->room])
            ->set('guests', 99)
            ->call('pay')
            ->assertHasErrors(['guests']);

        $this->assertDatabaseCount('tbl_bookings', 0);
    }

    public function test_contact_form_is_rate_limited_and_blocks_header_injection(): void
    {
        Mail::fake();
        RateLimiter::clear('contact:127.0.0.1');

        $component = Livewire::test(ContactForm::class)
            ->set('name', 'Guest')
            ->set('email', 'guest@example.com')
            ->set('message', 'A long enough message body.');

        $component->set('subject', "Hello\r\nBcc: evil@example.com")->call('send')->assertHasErrors(['subject']);

        for ($i = 0; $i < 3; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', 'Guest')
                ->set('email', 'guest@example.com')
                ->set('subject', 'Real subject')
                ->set('message', 'A long enough message body.')
                ->call('send')
                ->assertHasNoErrors();
        }

        Livewire::test(ContactForm::class)
            ->set('name', 'Guest')
            ->set('email', 'guest@example.com')
            ->set('subject', 'Real subject')
            ->set('message', 'A long enough message body.')
            ->call('send')
            ->assertHasErrors(['message']);

        Mail::assertSent(ContactMessageMail::class, 3);
    }

    public function test_user_content_is_escaped_in_html(): void
    {
        $this->hotel->update(['description' => '<script>alert("xss")</script>']);

        $response = $this->get(route('hotels.show', $this->hotel->slug));

        $response->assertOk();
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertSee('&lt;script&gt;alert', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
