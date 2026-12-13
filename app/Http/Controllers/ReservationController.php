<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Services\PrivateJsonStore;
use App\Services\ReservationStore;
use App\Services\RoomAvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function track(Request $request, ReservationStore $reservations): View
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $reservation = $reservations->findById(trim($validated['reference']));

        if ($reservation === null) {
            throw ValidationException::withMessages([
                'reference' => 'No reservation was found with that reference number.',
            ]);
        }

        return view('customer', [
            'roomPrices' => app(PrivateJsonStore::class)->read('room-prices.json'),
            'trackedReservation' => $reservation,
        ]);
    }

    public function adminIndex(ReservationStore $reservations): View
    {
        return view('admin-reservations', [
            'reservations' => $reservations->all(),
            'statuses' => $reservations->statuses(),
        ]);
    }

    public function receptionistIndex(Request $request, ReservationStore $reservations): View
    {
        $statuses = $reservations->statuses();
        $validated = $request->validate([
            'status' => ['nullable', Rule::in($statuses)],
        ]);

        $filter = $validated['status'] ?? null;
        $items = $reservations->all();

        if ($filter !== null) {
            $items = array_values(array_filter(
                $items,
                static fn (array $reservation): bool => ($reservation['status'] ?? 'Pending') === $filter,
            ));
        }

        return view('receptionist-reservations', [
            'reservations' => $items,
            'statuses' => $statuses,
            'statusFilter' => $filter,
            'transitions' => $reservations->receptionistTransitions(),
        ]);
    }

    public function create(): View
    {
        return view('receptionist-reservation-create');
    }

    public function storeForReceptionist(
        StoreReservationRequest $request,
        RoomAvailabilityService $availability,
    ): RedirectResponse {
        $availability->reserve($request->validated());

        return redirect()->route('receptionist.reservations.index')
            ->with('success', 'Guest reservation registered successfully.');
    }

    public function updateAdminStatus(
        Request $request,
        string $reservationId,
        ReservationStore $reservations,
        RoomAvailabilityService $availability,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in($reservations->statuses())],
        ]);

        $availability->updateReservationStatus($reservationId, $validated['status']);

        return redirect()->route('admin.reservations.index')
            ->with('success', 'Reservation status updated.');
    }

    public function updateReceptionistStatus(
        Request $request,
        string $reservationId,
        ReservationStore $reservations,
        RoomAvailabilityService $availability,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in($reservations->statuses())],
        ]);

        $availability->updateReservationStatus($reservationId, $validated['status'], true);

        return redirect()->route('receptionist.reservations.index')
            ->with('success', 'Reservation status updated.');
    }

    public function destroy(string $reservationId, ReservationStore $reservations): RedirectResponse
    {
        $reservations->delete($reservationId);

        return redirect()->route('admin.reservations.index')
            ->with('success', 'Reservation deleted.');
    }
}
