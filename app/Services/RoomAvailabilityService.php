<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class RoomAvailabilityService
{
    private const FILE = 'room-inventory.json';

    private const DEFAULT_INVENTORY = [
        'Standard' => 5,
        'Deluxe' => 5,
        'Suite' => 5,
    ];

    public function __construct(
        private PrivateJsonStore $store,
        private ReservationStore $reservations,
    ) {}

    public function inventory(): array
    {
        return array_replace(
            self::DEFAULT_INVENTORY,
            $this->store->read(self::FILE),
        );
    }

    public function reserve(array $attributes): array
    {
        return $this->store->update(self::FILE, function (array &$inventory) use ($attributes): array {
            $inventory = array_replace(self::DEFAULT_INVENTORY, $inventory);

            return $this->reservations->createWithinCapacity($attributes, $inventory);
        });
    }

    public function updateInventory(array $inventory): void
    {
        $this->store->update(self::FILE, function (array &$storedInventory) use ($inventory): void {
            foreach (array_keys(self::DEFAULT_INVENTORY) as $roomType) {
                $peakOccupancy = $this->reservations->peakOccupancy($roomType);

                if ($inventory[$roomType] < $peakOccupancy) {
                    $field = strtolower($roomType).'Rooms';

                    throw ValidationException::withMessages([
                        $field => "{$roomType} rooms cannot be set below {$peakOccupancy} overlapping active reservations.",
                    ]);
                }
            }

            $storedInventory = $inventory;
        });
    }

    public function updateReservationStatus(
        string $reservationId,
        string $status,
        bool $fromReceptionist = false,
    ): void {
        $this->store->update(self::FILE, function (array &$inventory) use (
            $reservationId,
            $status,
            $fromReceptionist,
        ): void {
            $inventory = array_replace(self::DEFAULT_INVENTORY, $inventory);

            $this->reservations->updateStatusWithinCapacity(
                $reservationId,
                $status,
                $inventory,
                $fromReceptionist,
            );
        });
    }
}
