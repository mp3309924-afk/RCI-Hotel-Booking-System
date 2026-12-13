<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    public function test_admin_report_summarizes_reservations_by_status_and_room(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => 'admin',
            'username' => 'manager',
            'password' => 'test-hash',
        ]], JSON_THROW_ON_ERROR));
        Storage::disk('local')->put('reservations.json', json_encode([
            ['id' => 'reservation-1', 'roomType' => 'Standard', 'status' => 'Pending'],
            ['id' => 'reservation-2', 'roomType' => 'Suite', 'status' => 'Checked In'],
            ['id' => 'reservation-3', 'roomType' => 'Suite', 'status' => 'Checked Out'],
            ['id' => 'reservation-4', 'roomType' => 'Deluxe', 'status' => 'Cancelled'],
        ], JSON_THROW_ON_ERROR));

        $response = $this->withSession([
            'staff' => ['username' => 'manager', 'role' => 'admin'],
        ])->get('/admin/reports');

        $response->assertOk()
            ->assertSee('Total reservations')
            ->assertSee('4')
            ->assertSee('Pending')
            ->assertSee('Checked In')
            ->assertSee('Standard')
            ->assertSee('Suite')
            ->assertSee('Deluxe')
            ->assertViewHas('totalReservations', 4)
            ->assertViewHas('statusCounts', [
                'Pending' => 1,
                'Confirmed' => 0,
                'Checked In' => 1,
                'Checked Out' => 1,
                'Cancelled' => 1,
            ])
            ->assertViewHas('roomTypeCounts', [
                'Standard' => 1,
                'Deluxe' => 1,
                'Suite' => 2,
            ]);
    }

    public function test_receptionist_cannot_view_admin_reports(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('staff.json', json_encode([[
            'role' => 'receptionist',
            'username' => 'frontdesk',
            'password' => 'test-hash',
        ]], JSON_THROW_ON_ERROR));

        $response = $this->withSession([
            'staff' => ['username' => 'frontdesk', 'role' => 'receptionist'],
        ])->get('/admin/reports');

        $response->assertForbidden();
    }
}
