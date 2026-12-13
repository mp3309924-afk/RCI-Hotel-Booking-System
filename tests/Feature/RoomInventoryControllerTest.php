<?php

namespace Tests\Feature;

use App\Services\RoomAvailabilityService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomInventoryControllerTest extends TestCase
{
    public function test_admin_can_save_room_inventory_counts(): void
    {
        Storage::fake('local');
        $this->seedAdminAccount();

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->put('/admin/room-inventory', [
            'standardRooms' => '5',
            'deluxeRooms' => '5',
            'suiteRooms' => '5',
        ]);

        $response->assertRedirect(route('admin.room-prices.index'));
        $this->assertSame(
            ['Standard' => 5, 'Deluxe' => 5, 'Suite' => 5],
            json_decode(
                Storage::disk('local')->get('room-inventory.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
        );
    }

    public function test_inventory_page_uses_five_rooms_per_type_by_default(): void
    {
        Storage::fake('local');
        $this->seedAdminAccount();

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin/room-prices');

        $response->assertOk()
            ->assertSee('name="standardRooms"', false)
            ->assertSee('name="deluxeRooms"', false)
            ->assertSee('name="suiteRooms"', false)
            ->assertSee('value="5"', false);
        $this->assertFalse(Storage::disk('local')->exists('room-inventory.json'));
    }

    public function test_admin_cannot_reduce_inventory_below_overlapping_reservations(): void
    {
        Storage::fake('local');
        $this->seedAdminAccount();
        Storage::disk('local')->put('reservations.json', json_encode([
            [
                'id' => 'reservation-1',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-10',
                'checkOut' => '2027-01-12',
                'status' => 'Confirmed',
            ],
            [
                'id' => 'reservation-2',
                'roomType' => 'Standard',
                'checkIn' => '2027-01-11',
                'checkOut' => '2027-01-13',
                'status' => 'Pending',
            ],
        ], JSON_THROW_ON_ERROR));

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->put('/admin/room-inventory', [
            'standardRooms' => '1',
            'deluxeRooms' => '5',
            'suiteRooms' => '5',
        ]);

        $response->assertSessionHasErrors('standardRooms');
        $this->assertSame(
            ['Standard' => 5, 'Deluxe' => 5, 'Suite' => 5],
            app(RoomAvailabilityService::class)->inventory(),
        );
    }

    public function test_receptionist_cannot_change_room_inventory(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => 'receptionist',
            'username' => 'frontdesk',
            'password' => 'test-hash',
        ]], JSON_THROW_ON_ERROR));

        $response = $this->withSession([
            'staff' => ['username' => 'frontdesk', 'role' => 'receptionist'],
        ])->put('/admin/room-inventory', [
            'standardRooms' => '5',
            'deluxeRooms' => '5',
            'suiteRooms' => '5',
        ]);

        $response->assertForbidden();
        $this->assertFalse(Storage::disk('local')->exists('room-inventory.json'));
    }

    private function seedAdminAccount(): void
    {
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => 'admin',
            'username' => 'manager',
            'password' => 'test-hash',
        ]], JSON_THROW_ON_ERROR));
    }
}
