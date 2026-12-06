<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createDeliveryRequest(Order $order, string $method, array $data): Delivery
    {
        return DB::transaction(function () use ($order, $method, $data): Delivery {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== Order::STATUS_PROCESSING) {
                throw ValidationException::withMessages([
                    'order' => 'Pengiriman hanya dapat dibuat untuk order berstatus PROCESSING.',
                ]);
            }

            if ($lockedOrder->delivery()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'Pengiriman untuk order ini sudah dibuat.',
                ]);
            }

            $deliveryFee = 0;
            $status = Delivery::STATUS_PENDING;
            $checkshotData = [];

            if ($method === Delivery::METHOD_CHECKSHOT) {
                $deliveryFee = 5000;
                $status = Delivery::STATUS_ASSIGNED;
                $checkshotData = [
                    'checkshot_order_id' => 'JKS-SIM-'.str_pad((string) $lockedOrder->id, 5, '0', STR_PAD_LEFT),
                    'driver_name' => 'Kurir Simulasi #'.(($lockedOrder->id % 4) + 1),
                    'driver_phone' => '0812-3400-010'.(($lockedOrder->id % 4) + 1),
                ];
            }

            $lockedOrder->update([
                'fulfillment_method' => $method,
                'delivery_fee' => $deliveryFee,
            ]);

            return Delivery::create(array_merge([
                'order_id' => $lockedOrder->id,
                'delivery_method' => $method,
                'delivery_status' => $status,
                'pickup_location' => $data['pickup_location'],
                'destination' => $data['destination'],
            ], $checkshotData));
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateStatus(Delivery $delivery, string $newStatus): void
    {
        if (! $delivery->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'delivery_status' => 'Transisi status pengiriman tidak valid.',
            ]);
        }

        DB::transaction(function () use ($delivery, $newStatus): void {
            $delivery->update(['delivery_status' => $newStatus]);

            if ($newStatus === Delivery::STATUS_COMPLETED) {
                $delivery->order->markCompleted();
            }
        });
    }
}
