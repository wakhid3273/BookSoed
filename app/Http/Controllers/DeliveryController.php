<?php

namespace App\Http\Controllers;

use App\Contracts\CheckshotClient;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Services\DeliveryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private DeliveryService $deliveryService,
        private CheckshotClient $checkshotClient
    ) {}

    public function create(Order $order): View|RedirectResponse
    {
        $this->authorize('create', [Delivery::class, $order]);

        if ($order->delivery()->exists()) {
            return redirect()->route('deliveries.show', $order);
        }

        if ($eligibilityError = $this->deliveryEligibilityError($order)) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => $eligibilityError]);
        }

        $order->loadMissing(['seller', 'buyer']);

        if (empty($order->seller?->location)) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'Penjual belum melengkapi lokasi (fakultas) sehingga pengiriman belum dapat diatur.']);
        }

        $pickupLocation = $order->seller->location;

        return view('deliveries.create', [
            'order' => $order,
            'pickupLocation' => $pickupLocation,
            'pickupLabel' => Delivery::locationLabel($pickupLocation),
            'defaultDestination' => $order->buyer?->location ?? '',
            'faculties' => config('checkshot.faculties', []),
            'facultyZones' => config('checkshot.faculty_zones', []),
            'zoneRates' => config('checkshot.zone_rates', []),
            'serviceName' => config('checkshot.service_name', 'JekSoed'),
            'isSimulation' => $this->checkshotClient->isSimulation(),
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('create', [Delivery::class, $order]);

        if ($order->delivery()->exists()) {
            return redirect()->route('deliveries.show', $order);
        }

        if ($eligibilityError = $this->deliveryEligibilityError($order)) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => $eligibilityError]);
        }

        $order->loadMissing('seller');
        if (empty($order->seller?->location)) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'Penjual belum melengkapi lokasi (fakultas) sehingga pengiriman belum dapat diatur.']);
        }

        $facultyCodes = array_keys(config('checkshot.faculties', []));

        $validated = $request->validate([
            'delivery_method' => ['required', Rule::in([Delivery::METHOD_CHECKSHOT])],
            'destination' => ['required', 'string', Rule::in($facultyCodes)],
        ]);

        // Abaikan pickup_location dari request; selalu gunakan lokasi penjual
        $this->deliveryService->createDeliveryRequest($order, $validated['delivery_method'], [
            'pickup_location' => $order->seller->location,
            'destination' => $validated['destination'],
        ]);

        return redirect()->route('deliveries.show', $order)
            ->with('status', 'Pengiriman berhasil diatur!');
    }

    private function deliveryEligibilityError(Order $order): ?string
    {
        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true)) {
            return 'Order sudah dibatalkan atau selesai.';
        }

        $payment = $order->payment;

        if (! $payment || $payment->isFailed() || ($payment->payment_method === Payment::METHOD_E_WALLET && $payment->isPending())) {
            return 'Lakukan pembayaran terlebih dahulu untuk mengatur pengiriman.';
        }

        return null;
    }

    public function show(Order $order): View|RedirectResponse
    {
        $this->authorize('view', [Delivery::class, $order]);

        $order->load(['delivery', 'buyer', 'seller']);

        if (! $order->delivery) {
            return redirect()->route('deliveries.create', $order);
        }

        return view('deliveries.show', [
            'order' => $order,
            'serviceName' => config('checkshot.service_name', 'JekSoed'),
            'isSimulation' => $this->checkshotClient->isSimulation(),
        ]);
    }

    public function updateStatus(Request $request, Delivery $delivery): RedirectResponse
    {
        $delivery->loadMissing('order');
        $newStatus = $request->input('delivery_status');

        $this->authorize('updateStatus', [$delivery, is_string($newStatus) ? $newStatus : null]);

        $allowedStatuses = $delivery->allowedNextStatuses();

        $validated = $request->validate([
            'delivery_status' => ['required', 'string', Rule::in($allowedStatuses)],
        ]);

        $this->deliveryService->updateStatus($delivery, $validated['delivery_status']);

        return back()->with('status', 'Status pengiriman berhasil diperbarui!');
    }
}
