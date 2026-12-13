<?php

namespace App\Http\Controllers;

use App\Services\RoomAvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoomInventoryController extends Controller
{
    public function update(Request $request, RoomAvailabilityService $availability): RedirectResponse
    {
        $validated = $request->validate([
            'standardRooms' => ['required', 'integer', 'min:0', 'max:1000'],
            'deluxeRooms' => ['required', 'integer', 'min:0', 'max:1000'],
            'suiteRooms' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        $availability->updateInventory([
            'Standard' => (int) $validated['standardRooms'],
            'Deluxe' => (int) $validated['deluxeRooms'],
            'Suite' => (int) $validated['suiteRooms'],
        ]);

        return redirect()->route('admin.room-prices.index')
            ->with('success', 'Room inventory saved successfully.');
    }
}
