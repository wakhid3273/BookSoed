<?php

namespace App\Services;

use App\Contracts\CheckshotClient;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function __construct(
        private CheckshotClient $checkshotClient
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function createDeliveryRequest(Order $order, string $method, array $data): Delivery
    {
        return DB::transaction(function () use ($order, $method, $data): Delivery {
            $lockedOrder = Order::query()->with(['payment', 'seller'])->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedOrder->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Order sudah dibatalkan atau selesai.',
                ]);
            }

            $payment = $lockedOrder->payment;
            if (! $payment || $payment->isFailed() || ($payment->payment_method === Payment::METHOD_E_WALLET && $payment->isPending())) {
                throw ValidationException::withMessages([
                    'order' => 'Lakukan pembayaran terlebih dahulu untuk mengatur pengiriman.',
                ]);
            }

            if ($lockedOrder->delivery()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'Pengiriman untuk order ini sudah dibuat.',
                ]);
            }

            if ($method !== Delivery::METHOD_CHECKSHOT) {
                throw ValidationException::withMessages([
                    'delivery_method' => 'Metode pengiriman yang tersedia hanya '.config('checkshot.service_name', 'JekSoed').'.',
                ]);
            }

            $pickupLocation = $lockedOrder->seller?->location;
            if (empty($pickupLocation)) {
                throw ValidationException::withMessages([
                    'order' => 'Penjual belum melengkapi lokasi (fakultas) sehingga pengiriman belum dapat diatur.',
                ]);
            }

            $deliveryFee = 0;
            $status = Delivery::STATUS_PENDING;
            $checkshotData = [];

            if ($method === Delivery::METHOD_CHECKSHOT) {
                $dispatch = $this->checkshotClient->dispatchCourier(
                    $lockedOrder,
                    (string) $pickupLocation,
                    (string) $data['destination']
                );

                $deliveryFee = $dispatch['fee'];
                $status = Delivery::STATUS_ASSIGNED;
                $checkshotData = [
                    'checkshot_order_id' => $dispatch['checkshot_order_id'],
                    'driver_name' => $dispatch['driver_name'],
                    'driver_phone' => $dispatch['driver_phone'],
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
                'pickup_location' => $pickupLocation,
                'destination' => $data['destination'],
            ], $checkshotData));
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateStatus(Delivery $delivery, string $newStatus): void
    {
        $delivery->loadMissing('order');

        if ($delivery->order->status === Order::STATUS_PENDING && $newStatus !== Delivery::STATUS_ASSIGNED) {
            throw ValidationException::withMessages([
                'order' => 'Penjual belum memproses pesanan.',
            ]);
        }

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
