<?php

namespace App\Contracts;

use App\Models\Order;

/**
 * Kontrak klien layanan antar kampus Checkshot (ditampilkan sebagai JekSoed).
 * Implementasi saat ini menggunakan MockCheckshotClient (SIMULASI) dan dapat
 * diganti dengan klien HTTP API asli tanpa mengubah DeliveryService.
 */
interface CheckshotClient
{
    /**
     * Hitung tarif pengiriman berdasarkan lokasi jemput dan tujuan.
     */
    public function calculateFee(string $pickupLocation, string $destination): int;

    /**
     * Buat permintaan penugasan kurir untuk order terkait.
     *
     * @return array{
     *     checkshot_order_id: string,
     *     driver_name: string,
     *     driver_phone: string,
     *     fee: int,
     *     is_simulation: bool
     * }
     */
    public function dispatchCourier(Order $order, string $pickupLocation, string $destination): array;

    /**
     * Menandakan apakah klien ini berjalan dalam mode simulasi.
     */
    public function isSimulation(): bool;
}
