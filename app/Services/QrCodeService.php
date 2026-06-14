<?php

namespace App\Services;

use App\Models\QrCode;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\Table;
use Illuminate\Support\Str;

class QrCodeService
{
    /**
     * Generate a QR code for a table (permanent — for scanning to order).
     */
    public function generateForTable(Table $table): QrCode
    {
        return QrCode::updateOrCreate(
            ['table_id' => $table->id, 'type' => 'table', 'reservation_id' => null],
            [
                'uuid'          => (string) Str::uuid(),
                'restaurant_id' => $table->hall->branch->restaurant_id,
                'branch_id'     => $table->hall->branch_id,
                'hall_id'       => $table->hall_id,
                'is_active'     => true,
                'expires_at'    => null,
            ]
        );
    }

    /**
     * Generate a QR code for a specific reservation (time-limited).
     */
    public function generateForReservation(Reservation $reservation): QrCode
    {
        return QrCode::create([
            'uuid'           => (string) Str::uuid(),
            'restaurant_id'  => $reservation->restaurant_id,
            'branch_id'      => $reservation->branch_id,
            'hall_id'        => $reservation->hall_id,
            'table_id'       => $reservation->table_id,
            'reservation_id' => $reservation->id,
            'type'           => 'reservation',
            'is_active'      => true,
            'expires_at'     => $reservation->reservation_date->toDateTime()
                                    ->setTime(...explode(':', $reservation->end_time))
                                    ->modify('+1 hour'),
        ]);
    }

    /**
     * Generate a menu QR for a restaurant/branch.
     */
    public function generateForMenu(Restaurant $restaurant, ?int $branchId = null): QrCode
    {
        return QrCode::updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'type' => 'menu', 'branch_id' => $branchId],
            ['uuid' => (string) Str::uuid(), 'is_active' => true, 'expires_at' => null]
        );
    }

    /**
     * Scan a QR code by UUID — returns context data.
     */
    public function scan(string $uuid): array
    {
        $qr = QrCode::where('uuid', $uuid)->firstOrFail();

        if (!$qr->isValid()) {
            throw new \InvalidArgumentException('This QR code is expired or inactive.');
        }

        $qr->incrementScan();

        return match ($qr->type) {
            'table'       => ['type' => 'table',       'table_id' => $qr->table_id, 'restaurant_id' => $qr->restaurant_id, 'branch_id' => $qr->branch_id],
            'reservation' => ['type' => 'reservation', 'reservation_id' => $qr->reservation_id, 'table_id' => $qr->table_id],
            'menu'        => ['type' => 'menu',        'restaurant_id' => $qr->restaurant_id, 'branch_id' => $qr->branch_id],
            default       => throw new \InvalidArgumentException('Unknown QR type.'),
        };
    }
}
