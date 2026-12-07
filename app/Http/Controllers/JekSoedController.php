<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JekSoedController extends Controller
{
    public function __construct(
        private DeliveryService $deliveryService
    ) {}

    public function index(Request $request): View
    {
        $query = Delivery::with(['order.buyer', 'order.seller'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('delivery_status', $request->string('status')->toString());
        }

        $deliveries = $query->paginate(15)->withQueryString();

        return view('jeksoed.index', [
            'deliveries' => $deliveries,
            'statuses' => Delivery::statuses(),
            'serviceName' => config('checkshot.service_name', 'JekSoed'),
        ]);
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['order.buyer', 'order.seller', 'order.items.book']);

        return view('jeksoed.show', [
            'delivery' => $delivery,
            'nextAction' => $this->nextActionFor($delivery),
            'serviceName' => config('checkshot.service_name', 'JekSoed'),
        ]);
    }

    public function advance(Delivery $delivery): RedirectResponse
    {
        $delivery->loadMissing('order');

        $nextAction = $this->nextActionFor($delivery);

        if (! $nextAction || ! in_array($nextAction['status'], $delivery->allowedNextStatuses(), true)) {
            return back()->withErrors([
                'delivery_status' => 'Status pengiriman tidak dapat dimajukan lagi.',
            ]);
        }

        $this->deliveryService->updateStatus($delivery, $nextAction['status']);

        return back()->with('status', 'Status pengiriman berhasil diperbarui.');
    }

    /**
     * @return array{status: string, label: string}|null
     */
    private function nextActionFor(Delivery $delivery): ?array
    {
        return match ($delivery->delivery_status) {
            Delivery::STATUS_PENDING, Delivery::STATUS_PROCESSING => [
                'status' => Delivery::STATUS_ASSIGNED,
                'label' => 'Tugaskan Driver',
            ],
            Delivery::STATUS_ASSIGNED => [
                'status' => Delivery::STATUS_PICKED_UP,
                'label' => 'Buku Diambil dari Penjual',
            ],
            Delivery::STATUS_PICKED_UP => [
                'status' => Delivery::STATUS_ON_DELIVERY,
                'label' => 'Antar ke Pembeli',
            ],
            Delivery::STATUS_ON_DELIVERY => [
                'status' => Delivery::STATUS_DELIVERED,
                'label' => 'Buku Sampai',
            ],
            default => null,
        };
    }
}
