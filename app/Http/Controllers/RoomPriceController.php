<?php

namespace App\Http\Controllers;

use App\Services\PrivateJsonStore;
use App\Services\RoomAvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomPriceController extends Controller
{
    public function index(PrivateJsonStore $store, RoomAvailabilityService $availability): View
    {
        return view('admin-room-prices', [
            'roomPrices' => $store->read('room-prices.json'),
            'roomInventory' => $availability->inventory(),
        ]);
    }

    public function update(Request $request, PrivateJsonStore $store): RedirectResponse
    {
        $validated = $request->validate([
            'standard' => ['required', 'numeric', 'min:0', 'max:10000000', 'decimal:0,2'],
            'deluxe' => ['required', 'numeric', 'min:0', 'max:10000000', 'decimal:0,2'],
            'suite' => ['required', 'numeric', 'min:0', 'max:10000000', 'decimal:0,2'],
        ]);

        $roomPrices = [
            'Standard' => number_format((float) $validated['standard'], 2, '.', ''),
            'Deluxe' => number_format((float) $validated['deluxe'], 2, '.', ''),
            'Suite' => number_format((float) $validated['suite'], 2, '.', ''),
        ];

        $store->update('room-prices.json', static function (array &$prices) use ($roomPrices): void {
            $prices = $roomPrices;
        });

        return redirect()->route('admin.room-prices.index')
            ->with('success', 'Room rates saved successfully.');
    }
}
