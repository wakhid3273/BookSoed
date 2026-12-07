<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;

class DeliveryPolicy
{
    /**
     * Admin dapat melakukan semua tindakan pengiriman.
     */
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Hanya buyer dari order yang dapat membuat/mengatur pengiriman.
     */
    public function create(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id;
    }

    /**
     * Buyer atau seller dari order dapat melihat tracking pengiriman.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id
            || $user->id === $order->seller_id;
    }

    /**
     * Operator JekSoed (dan admin via before) dapat memperbarui status pengiriman.
     * Buyer hanya boleh mengonfirmasi pesanan diterima (delivered -> completed).
     * Seller tidak lagi mengubah status pengiriman.
     */
    public function updateStatus(User $user, Delivery $delivery, ?string $newStatus = null): bool
    {
        if ($user->isJekSoed()) {
            return true;
        }

        if ($user->id === $delivery->order->buyer_id) {
            return $delivery->delivery_status === Delivery::STATUS_DELIVERED
                && $newStatus === Delivery::STATUS_COMPLETED;
        }

        return false;
    }

    /**
     * Buyer dapat melihat tombol konfirmasi diterima saat status delivered.
     */
    public function confirmReceived(User $user, Delivery $delivery): bool
    {
        return $user->id === $delivery->order->buyer_id
            && $delivery->delivery_status === Delivery::STATUS_DELIVERED;
    }
}
