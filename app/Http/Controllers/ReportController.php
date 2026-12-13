<?php

namespace App\Http\Controllers;

use App\Services\ReservationStore;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReservationStore $reservations): View
    {
        $items = $reservations->all();
        $statusCounts = array_fill_keys($reservations->statuses(), 0);
        $roomTypeCounts = [
            'Standard' => 0,
            'Deluxe' => 0,
            'Suite' => 0,
        ];

        foreach ($items as $reservation) {
            $status = $reservation['status'] ?? 'Pending';
            $roomType = $reservation['roomType'] ?? null;

            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status]++;
            }

            if (array_key_exists($roomType, $roomTypeCounts)) {
                $roomTypeCounts[$roomType]++;
            }
        }

        return view('admin-reports', [
            'totalReservations' => count($items),
            'statusCounts' => $statusCounts,
            'roomTypeCounts' => $roomTypeCounts,
        ]);
    }
}
