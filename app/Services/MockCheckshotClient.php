<?php

namespace App\Services;

use App\Contracts\CheckshotClient;
use App\Models\Order;

/**
 * Implementasi SIMULASI untuk CheckshotClient (layanan JekSoed).
 * Menghasilkan data kurir dan tarif secara deterministik dari config/checkshot.php
 * tanpa menggunakan Faker maupun panggilan API eksternal.
 */
class MockCheckshotClient implements CheckshotClient
{
    public function calculateFee(string $pickupLocation, string $destination): int
    {
        if ($pickupLocation === $destination) {
            return (int) config('checkshot.base_fee', 3000);
        }

        return (int) config('checkshot.inter_faculty_fee', 5000);
    }

    public function dispatchCourier(Order $order, string $pickupLocation, string $destination): array
    {
        $drivers = config('checkshot.mock_drivers', [
            ['name' => 'Andi Pratama', 'phone' => '0812-3400-0101'],
        ]);

        $driverIndex = $order->id % count($drivers);
        $driver = $drivers[$driverIndex];

        return [
            'checkshot_order_id' => 'JKS-SIM-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
            'driver_name' => $driver['name'],
            'driver_phone' => $driver['phone'],
            'fee' => $this->calculateFee($pickupLocation, $destination),
            'is_simulation' => true,
        ];
    }

    public function isSimulation(): bool
    {
        return true;
    }
}
