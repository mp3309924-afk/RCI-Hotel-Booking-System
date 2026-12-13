<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Services\RoomAvailabilityService;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function store(
        StoreReservationRequest $request,
        RoomAvailabilityService $availability,
    ): RedirectResponse {
        $reservation = $availability->reserve($request->validated());

        return redirect()->route('customer.home')
            ->with('success', 'Your reservation has been submitted successfully!')
            ->with('reservationReference', $reservation['id']);
    }
}
