<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationStore
{
    private const FILE = 'reservations.json';

    private const STATUSES = [
        'Pending',
        'Confirmed',
        'Checked In',
        'Checked Out',
        'Cancelled',
    ];

    private const OCCUPYING_STATUSES = [
        'Pending',
        'Confirmed',
        'Checked In',
    ];

    public function __construct(private PrivateJsonStore $store) {}

    public function all(): array
    {
        $reservations = $this->store->read(self::FILE);

        usort(
            $reservations,
            static fn (array $left, array $right): int => strcmp(
                $right['createdAt'] ?? '',
                $left['createdAt'] ?? '',
            ),
        );

        return $reservations;
    }

    public function findById(string $reservationId): ?array
    {
        foreach ($this->all() as $reservation) {
            if (($reservation['id'] ?? null) === $reservationId) {
                return $reservation;
            }
        }

        return null;
    }

    public function statuses(): array
    {
        return self::STATUSES;
    }

    public function receptionistTransitions(): array
    {
        return [
            'Pending' => ['Confirmed', 'Checked In', 'Cancelled'],
            'Confirmed' => ['Checked In', 'Cancelled'],
            'Checked In' => ['Checked Out'],
            'Checked Out' => [],
            'Cancelled' => [],
        ];
    }

    public function createWithinCapacity(array $attributes, array $roomCounts): array
    {
        return $this->store->update(self::FILE, function (array &$reservations) use ($attributes, $roomCounts): array {
            if ($this->isDuplicateReservation($reservations, $attributes)) {
                throw ValidationException::withMessages([
                    'email' => 'A reservation already exists for these booking details.',
                ]);
            }

            $roomType = $attributes['roomType'];
            $overlappingReservations = $this->countOverlappingReservations(
                $reservations,
                $roomType,
                $attributes['checkIn'],
                $attributes['checkOut'],
            );

            if ($overlappingReservations >= ($roomCounts[$roomType] ?? 0)) {
                throw ValidationException::withMessages([
                    'roomType' => "No {$roomType} rooms are available for the selected dates. Choose different dates or another room type.",
                ]);
            }

            $reservation = $this->makeReservation($attributes);
            $reservations[] = $reservation;

            return $reservation;
        });
    }

    public function updateStatusWithinCapacity(
        string $reservationId,
        string $status,
        array $roomCounts,
        bool $fromReceptionist = false,
    ): void {
        $this->store->update(self::FILE, function (array &$reservations) use (
            $reservationId,
            $status,
            $roomCounts,
            $fromReceptionist,
        ): void {
            foreach ($reservations as &$reservation) {
                if (($reservation['id'] ?? null) !== $reservationId) {
                    continue;
                }

                $currentStatus = $reservation['status'] ?? 'Pending';

                if (
                    $fromReceptionist
                    && ! in_array($status, $this->receptionistTransitions()[$currentStatus] ?? [], true)
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'That reservation status change is not allowed.',
                    ]);
                }

                if (
                    in_array($status, self::OCCUPYING_STATUSES, true)
                    && ! in_array($currentStatus, self::OCCUPYING_STATUSES, true)
                ) {
                    $overlappingReservations = $this->countOverlappingReservations(
                        $reservations,
                        $reservation['roomType'] ?? '',
                        $reservation['checkIn'] ?? '',
                        $reservation['checkOut'] ?? '',
                        $reservationId,
                    );

                    if ($overlappingReservations >= ($roomCounts[$reservation['roomType'] ?? ''] ?? 0)) {
                        throw ValidationException::withMessages([
                            'status' => 'No rooms of this type are available for those reservation dates.',
                        ]);
                    }
                }

                $reservation['status'] = $status;

                return;
            }

            abort(404, 'Reservation not found.');
        });
    }

    public function peakOccupancy(string $roomType): int
    {
        $events = [];

        foreach ($this->store->read(self::FILE) as $reservation) {
            if (
                ($reservation['roomType'] ?? null) !== $roomType
                || ! in_array($reservation['status'] ?? 'Pending', self::OCCUPYING_STATUSES, true)
            ) {
                continue;
            }

            [$checkIn, $checkOut] = $this->stayDates($reservation);
            $events[] = ['date' => $checkIn, 'change' => 1];
            $events[] = ['date' => $checkOut, 'change' => -1];
        }

        usort($events, static function (array $left, array $right): int {
            $dateOrder = strcmp($left['date'], $right['date']);

            return $dateOrder !== 0 ? $dateOrder : $left['change'] <=> $right['change'];
        });

        $occupancy = 0;
        $peakOccupancy = 0;

        foreach ($events as $event) {
            $occupancy += $event['change'];
            $peakOccupancy = max($peakOccupancy, $occupancy);
        }

        return $peakOccupancy;
    }

    public function delete(string $reservationId): void
    {
        $this->store->update(self::FILE, static function (array &$reservations) use ($reservationId): void {
            foreach ($reservations as $index => $reservation) {
                if (($reservation['id'] ?? null) !== $reservationId) {
                    continue;
                }

                unset($reservations[$index]);
                $reservations = array_values($reservations);

                return;
            }

            abort(404, 'Reservation not found.');
        });
    }

    private function makeReservation(array $attributes): array
    {
        return [
            'id' => (string) Str::uuid(),
            'guestName' => $attributes['guestName'],
            'email' => $attributes['email'],
            'contact' => $attributes['contact'],
            'roomType' => $attributes['roomType'],
            'checkIn' => $attributes['checkIn'],
            'checkOut' => $attributes['checkOut'],
            'guests' => $attributes['guests'],
            'status' => 'Pending',
            'createdAt' => now()->toDateTimeString(),
        ];
    }

    private function countOverlappingReservations(
        array $reservations,
        string $roomType,
        string $checkIn,
        string $checkOut,
        ?string $excludedReservationId = null,
    ): int {
        $count = 0;

        foreach ($reservations as $reservation) {
            if (
                ($excludedReservationId !== null && ($reservation['id'] ?? null) === $excludedReservationId)
                || ($reservation['roomType'] ?? null) !== $roomType
                || ! in_array($reservation['status'] ?? 'Pending', self::OCCUPYING_STATUSES, true)
            ) {
                continue;
            }

            [$existingCheckIn, $existingCheckOut] = $this->stayDates($reservation);

            if ($existingCheckIn < $checkOut && $existingCheckOut > $checkIn) {
                $count++;
            }
        }

        return $count;
    }

    private function isDuplicateReservation(array $reservations, array $attributes): bool
    {
        foreach ($reservations as $reservation) {
            if (
                in_array($reservation['status'] ?? 'Pending', ['Cancelled', 'Checked Out'], true)
                || strtolower((string) ($reservation['email'] ?? '')) !== strtolower((string) $attributes['email'])
            ) {
                continue;
            }

            $matchingFields = [
                'guestName',
                'contact',
                'roomType',
                'checkIn',
                'checkOut',
                'guests',
            ];

            $matches = true;

            foreach ($matchingFields as $field) {
                if (($reservation[$field] ?? null) != ($attributes[$field] ?? null)) {
                    $matches = false;
                    break;
                }
            }

            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function stayDates(array $reservation): array
    {
        $checkIn = $reservation['checkIn'] ?? null;
        $checkOut = $reservation['checkOut'] ?? null;

        if (
            ! is_string($checkIn)
            || $checkIn === ''
            || ! is_string($checkOut)
            || $checkOut === ''
        ) {
            return ['0000-01-01', '9999-12-31'];
        }

        return [$checkIn, $checkOut];
    }
}
