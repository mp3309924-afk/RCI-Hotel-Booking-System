<?php

namespace Tests\Feature;

use App\Services\PrivateJsonStore;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReservationControllerTest extends TestCase
{
    public function test_guest_can_submit_a_reservation(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());

        $response = $this->post('/booking', $this->validReservation());

        $response->assertRedirect(route('customer.home'))
            ->assertSessionHas('success', 'Your reservation has been submitted successfully!');

        $reservations = json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $this->assertCount(1, $reservations);
        $this->assertSame('Ava Guest', $reservations[0]['guestName']);
        $this->assertNotEmpty($reservations[0]['id']);
        $response->assertSessionHas('reservationReference', $reservations[0]['id']);
    }

    public function test_guest_can_track_a_reservation_by_reference_number(): void
    {
        Storage::fake('local');
        $this->seedReservations([[
            'id' => 'reference-123',
            'guestName' => 'Ava Guest',
            'email' => 'ava@example.test',
            'contact' => '555-0101',
            'roomType' => 'Standard',
            'checkIn' => '2027-01-10',
            'checkOut' => '2027-01-12',
            'guests' => 2,
            'status' => 'Confirmed',
        ]]);

        $response = $this->post('/reservations/track', ['reference' => 'reference-123']);

        $response->assertOk()
            ->assertSee('reference-123')
            ->assertSee('Confirmed')
            ->assertSee('Ava Guest');
    }

    public function test_guest_reservation_lookup_rejects_unknown_reference(): void
    {
        Storage::fake('local');

        $response = $this->from('/')->post('/reservations/track', ['reference' => 'missing-reference']);

        $response->assertRedirect('/')
            ->assertSessionHasErrors('reference');
    }

    public function test_duplicate_active_booking_is_rejected(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'email' => 'ava@example.test',
            'contact' => '555-0101',
            'roomType' => 'Standard',
            'checkIn' => now()->addDay()->toDateString(),
            'checkOut' => now()->addDays(3)->toDateString(),
            'guests' => 2,
            'status' => 'Pending',
        ]]);

        $response = $this->from('/')->post('/booking', $this->validReservation());

        $response->assertRedirect('/')
            ->assertSessionHasErrors('email');
        $this->assertCount(1, json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_private_json_store_reports_json_write_encoding_failures(): void
    {
        Storage::fake('local');
        $store = app(PrivateJsonStore::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to encode private data file [test.json].');

        $store->update('test.json', static function (array &$data): void {
            $data[] = "\xB1";
        });
    }

    public function test_guest_booking_is_rejected_when_all_rooms_are_reserved_for_overlapping_dates(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());
        $this->seedRoomInventory(['Standard' => 1, 'Deluxe' => 5, 'Suite' => 5]);
        $this->seedReservations([[
            'id' => 'reservation-1',
            'roomType' => 'Standard',
            'checkIn' => now()->addDay()->toDateString(),
            'checkOut' => now()->addDays(3)->toDateString(),
            'status' => 'Pending',
        ]]);

        $response = $this->from('/')->post('/booking', $this->validReservation());

        $response->assertRedirect('/')
            ->assertSessionHasErrors('roomType');
        $this->assertSame(
            'No Standard rooms are available for the selected dates. Choose different dates or another room type.',
            session('errors')->getBag('default')->first('roomType'),
        );
        $this->assertCount(1, json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_guest_booking_is_allowed_when_a_room_frees_on_check_in_day(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());
        $this->seedRoomInventory(['Standard' => 1, 'Deluxe' => 5, 'Suite' => 5]);
        $this->seedReservations([[
            'id' => 'reservation-1',
            'roomType' => 'Standard',
            'checkIn' => now()->addDay()->toDateString(),
            'checkOut' => now()->addDays(2)->toDateString(),
            'status' => 'Pending',
        ]]);
        $payload = $this->validReservation();
        $payload['checkIn'] = now()->addDays(2)->toDateString();
        $payload['checkOut'] = now()->addDays(4)->toDateString();

        $response = $this->post('/booking', $payload);

        $response->assertRedirect(route('customer.home'))
            ->assertSessionHas('success', 'Your reservation has been submitted successfully!');
        $this->assertCount(2, json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_receptionist_booking_is_rejected_when_no_room_is_available(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedRoomInventory(['Standard' => 1, 'Deluxe' => 5, 'Suite' => 5]);
        $this->seedReservations([[
            'id' => 'reservation-1',
            'roomType' => 'Standard',
            'checkIn' => now()->addDay()->toDateString(),
            'checkOut' => now()->addDays(3)->toDateString(),
            'status' => 'Confirmed',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->post('/receptionist/reservations', $this->validReservation());

        $response->assertSessionHasErrors('roomType');
        $this->assertCount(1, json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_guest_cannot_submit_a_reservation_without_required_details(): void
    {
        Storage::fake('local');

        $response = $this->from('/')->post('/booking', []);

        $response->assertRedirect('/')
            ->assertSessionHasErrors([
                'guestName',
                'email',
                'contact',
                'roomType',
                'checkIn',
                'checkOut',
                'guests',
            ]);
        $this->assertFalse(Storage::disk('local')->exists('reservations.json'));
    }

    public function test_receptionist_can_register_a_reservation(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->startOfDay());
        $this->seedStaffAccount('receptionist', 'desk');

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->post('/receptionist/reservations', $this->validReservation());

        $response->assertRedirect(route('receptionist.reservations.index'));

        $reservations = json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertCount(1, $reservations);
        $this->assertSame('Ava Guest', $reservations[0]['guestName']);
        $this->assertSame('Pending', $reservations[0]['status']);
    }

    public function test_receptionist_can_check_in_a_pending_reservation(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->patch('/receptionist/reservations/reservation-1/status', [
            'status' => 'Checked In',
        ]);

        $response->assertRedirect(route('receptionist.reservations.index'));
        $this->assertSame('Checked In', $this->reservationStatus('reservation-1'));
    }

    public function test_receptionist_can_view_guest_reservations(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->get('/receptionist/reservations');

        $response->assertOk()
            ->assertSee('Guest Reservations')
            ->assertSee('Reference')
            ->assertSee('reservation-1')
            ->assertSee('Ava Guest')
            ->assertSee('Update');
    }

    public function test_receptionist_can_open_the_guest_booking_form(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->get('/receptionist/reservations/create');

        $response->assertOk()
            ->assertSee('Register Guest Booking')
            ->assertSee('Save Reservation');
    }

    public function test_receptionist_status_filter_only_shows_matching_reservations(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedReservations([
            [
                'id' => 'reservation-1',
                'guestName' => 'Pending Guest',
                'roomType' => 'Standard',
                'status' => 'Pending',
            ],
            [
                'id' => 'reservation-2',
                'guestName' => 'Checked In Guest',
                'roomType' => 'Deluxe',
                'status' => 'Checked In',
            ],
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->get('/receptionist/reservations?status=Pending');

        $response->assertOk()
            ->assertSee('Pending Guest')
            ->assertDontSee('Checked In Guest');
    }

    public function test_receptionist_can_check_out_a_checked_in_reservation(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Checked In',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->patch('/receptionist/reservations/reservation-1/status', [
            'status' => 'Checked Out',
        ]);

        $response->assertRedirect(route('receptionist.reservations.index'));
        $this->assertSame('Checked Out', $this->reservationStatus('reservation-1'));
    }

    public function test_receptionist_cannot_skip_check_in_when_checking_out(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->patch('/receptionist/reservations/reservation-1/status', [
            'status' => 'Checked Out',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame('Pending', $this->reservationStatus('reservation-1'));
    }

    public function test_admin_can_delete_a_reservation(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->delete('/admin/reservations/reservation-1');

        $response->assertRedirect(route('admin.reservations.index'));
        $this->assertSame([], json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function test_admin_can_update_a_reservation_status(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => 'Ava Guest',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->patch('/admin/reservations/reservation-1/status', [
            'status' => 'Confirmed',
        ]);

        $response->assertRedirect(route('admin.reservations.index'));
        $this->assertSame('Confirmed', $this->reservationStatus('reservation-1'));
    }

    public function test_admin_cannot_set_an_overlapping_reservation_to_occupied_status_without_capacity(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');
        $this->seedRoomInventory(['Standard' => 1, 'Deluxe' => 5, 'Suite' => 5]);
        $this->seedReservations([
            [
                'id' => 'reservation-1',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-10',
                'checkOut' => '2027-01-12',
                'status' => 'Checked In',
            ],
            [
                'id' => 'reservation-2',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-11',
                'checkOut' => '2027-01-13',
                'status' => 'Cancelled',
            ],
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->patch('/admin/reservations/reservation-2/status', [
            'status' => 'Confirmed',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertSame('Cancelled', $this->reservationStatus('reservation-2'));
    }

    public function test_admin_can_change_the_status_of_a_reservation_that_already_occupies_capacity(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');
        $this->seedRoomInventory(['Standard' => 1, 'Deluxe' => 5, 'Suite' => 5]);
        $this->seedReservations([
            [
                'id' => 'reservation-1',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-10',
                'checkOut' => '2027-01-12',
                'status' => 'Pending',
            ],
            [
                'id' => 'reservation-2',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-11',
                'checkOut' => '2027-01-13',
                'status' => 'Confirmed',
            ],
        ]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->patch('/admin/reservations/reservation-1/status', [
            'status' => 'Confirmed',
        ]);

        $response->assertRedirect(route('admin.reservations.index'));
        $this->assertSame('Confirmed', $this->reservationStatus('reservation-1'));
    }

    public function test_admin_dashboard_links_to_each_admin_feature(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin');

        $response->assertOk()
            ->assertSee(route('admin.reservations.index'), false)
            ->assertSee(route('admin.room-prices.index'), false)
            ->assertSee(route('admin.receptionists.index'), false)
            ->assertSee(route('admin.reports.index'), false);
    }

    public function test_receptionist_dashboard_links_to_each_receptionist_feature(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->get('/receptionist');

        $response->assertOk()
            ->assertSee(route('receptionist.reservations.index'), false)
            ->assertSee(route('receptionist.reservations.create'), false)
            ->assertSee(route('receptionist.reservations.index', ['status' => 'Checked In']), false)
            ->assertSee('Update Check-in Status')
            ->assertSee('Update Check-out Status');
    }

    public function test_reservation_pages_escape_guest_names(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');
        $this->seedReservations([[
            'id' => 'reservation-1',
            'guestName' => '<script>alert(1)</script>',
            'roomType' => 'Standard',
            'status' => 'Pending',
        ]]);

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin/reservations');

        $response->assertOk()
            ->assertSee('Reference')
            ->assertSee('reservation-1')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_unauthenticated_user_is_redirected_from_admin_reservations(): void
    {
        Storage::fake('local');

        $response = $this->get('/admin/reservations');

        $response->assertRedirect(route('login'));
    }

    private function validReservation(): array
    {
        return [
            'guestName' => 'Ava Guest',
            'email' => 'ava@example.test',
            'contact' => '555-0101',
            'roomType' => 'Standard',
            'checkIn' => now()->addDay()->toDateString(),
            'checkOut' => now()->addDays(3)->toDateString(),
            'guests' => 2,
        ];
    }

    private function seedStaffAccount(string $role, string $username): void
    {
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => $role,
            'username' => $username,
            'password' => 'test-hash',
        ], ], JSON_THROW_ON_ERROR));
    }

    private function seedReservations(array $reservations): void
    {
        Storage::disk('local')->put(
            'reservations.json',
            json_encode($reservations, JSON_THROW_ON_ERROR),
        );
    }

    private function seedRoomInventory(array $inventory): void
    {
        Storage::disk('local')->put(
            'room-inventory.json',
            json_encode($inventory, JSON_THROW_ON_ERROR),
        );
    }

    private function reservationStatus(string $reservationId): ?string
    {
        $reservations = json_decode(
            Storage::disk('local')->get('reservations.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        foreach ($reservations as $reservation) {
            if ($reservation['id'] === $reservationId) {
                return $reservation['status'];
            }
        }

        return null;
    }
}
