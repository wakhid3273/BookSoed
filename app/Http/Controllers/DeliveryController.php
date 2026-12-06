<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\Order;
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
        private DeliveryService $deliveryService
    ) {}

    public function create(Order $order): View|RedirectResponse
    {
        $this->authorize('create', [Delivery::class, $order]);

        if ($order->delivery()->exists()) {
            return redirect()->route('deliveries.show', $order);
        }

        if ($order->status !== Order::STATUS_PROCESSING) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order' => 'Pengiriman hanya dapat diatur untuk order berstatus PROCESSING.']);
        }

        return view('deliveries.create', compact('order'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('create', [Delivery::class, $order]);

        $validated = $request->validate([
            'delivery_method' => ['required', Rule::in([Delivery::METHOD_COD, Delivery::METHOD_CHECKSHOT])],
            'pickup_location' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
        ]);

        $this->deliveryService->createDeliveryRequest($order, $validated['delivery_method'], $validated);

        return redirect()->route('deliveries.show', $order)
            ->with('status', 'Pengiriman berhasil diatur!');
    }

    public function show(Order $order): View|RedirectResponse
    {
        $this->authorize('view', [Delivery::class, $order]);

        $order->load(['delivery', 'buyer', 'seller']);

        if (! $order->delivery) {
            return redirect()->route('deliveries.create', $order);
        }

        return view('deliveries.show', compact('order'));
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
