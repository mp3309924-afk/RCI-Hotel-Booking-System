<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomPriceControllerTest extends TestCase
{
    public function test_admin_can_save_room_rates(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->put('/admin/room-prices', [
            'standard' => '120.00',
            'deluxe' => '175.50',
            'suite' => '250.00',
        ]);

        $response->assertRedirect(route('admin.room-prices.index'));
        $this->assertSame(
            [
                'Standard' => '120.00',
                'Deluxe' => '175.50',
                'Suite' => '250.00',
            ],
            json_decode(
                Storage::disk('local')->get('room-prices.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
        );
    }

    public function test_admin_can_open_the_room_rate_form(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin/room-prices');

        $response->assertOk()
            ->assertSee('Manage Room Rates')
            ->assertSee('Save Room Rates')
            ->assertSee('Standard room rate per night')
            ->assertSee('Deluxe room rate per night')
            ->assertSee('Suite room rate per night')
            ->assertSee('class="currency-input"', false);
    }

    public function test_admin_cannot_save_a_negative_room_rate(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('admin', 'manager');

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->put('/admin/room-prices', [
            'standard' => '-1',
            'deluxe' => '175.50',
            'suite' => '250.00',
        ]);

        $response->assertSessionHasErrors('standard');
        $this->assertFalse(Storage::disk('local')->exists('room-prices.json'));
    }

    public function test_room_rates_are_shown_to_guests_after_admin_saves_them(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('room-prices.json', json_encode([
            'Standard' => '120.00',
            'Deluxe' => '175.50',
            'Suite' => '250.00',
        ], JSON_THROW_ON_ERROR));

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('120.00')
            ->assertSee('175.50')
            ->assertSee('250.00')
            ->assertSee('₱120.00')
            ->assertSee('₱175.50')
            ->assertSee('₱250.00');
    }

    public function test_guest_homepage_does_not_create_an_empty_room_rate_file(): void
    {
        Storage::fake('local');

        $response = $this->get('/');

        $response->assertOk();
        $this->assertFalse(Storage::disk('local')->exists('room-prices.json'));
    }

    public function test_receptionist_cannot_change_room_rates(): void
    {
        Storage::fake('local');
        $this->seedStaffAccount('receptionist', 'desk');

        $response = $this->withSession([
            'staff' => ['username' => 'desk', 'role' => 'receptionist'],
        ])->put('/admin/room-prices', [
            'standard' => '120.00',
            'deluxe' => '175.50',
            'suite' => '250.00',
        ]);

        $response->assertForbidden();
        $this->assertFalse(Storage::disk('local')->exists('room-prices.json'));
    }

    private function seedStaffAccount(string $role, string $username): void
    {
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => $role,
            'username' => $username,
            'password' => 'test-hash',
        ]], JSON_THROW_ON_ERROR));
    }
}
