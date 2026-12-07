<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    use AuthorizesRequests;

    /**
     * Daftar Order masuk untuk seller yang sedang login.
     */
    public function index(): View
    {
        $orders = Order::with(['buyer', 'items.book', 'payment'])
            ->where('seller_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('orders.seller-index', compact('orders'));
    }

    /**
     * Detail Order dari perspektif seller.
     */
    public function show(Order $order): View
    {
        $this->authorize('viewAsSeller', $order);

        $order->load(['buyer', 'seller', 'items.book.category', 'payment', 'delivery']);

        return view('orders.seller-show', compact('order'));
    }

    /**
     * Seller memproses Order: PENDING → PROCESSING.
     */
    public function process(Order $order): RedirectResponse
    {
        $this->authorize('process', $order);

        $order->markProcessing();

        return redirect()->route('seller.orders.show', $order)
            ->with('success', 'Order sedang diproses.');
    }

    /**
     * Seller mengonfirmasi pembayaran COD sudah diterima dari pembeli.
     */
    public function confirmCod(Order $order): RedirectResponse
    {
        $this->authorize('confirmCod', $order);

        DB::transaction(function () use ($order): void {
            $ref = 'COD-'.now()->timestamp.'-'.strtoupper(substr(md5(uniqid()), 0, 6));

            $order->payment->update([
                'payment_status' => Payment::STATUS_PAID,
                'transaction_reference' => $ref,
                'paid_at' => now(),
            ]);
        });

        return redirect()->route('seller.orders.show', $order)
            ->with('success', 'Pembayaran COD telah dikonfirmasi diterima.');
    }
}
