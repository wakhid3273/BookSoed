<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Admin ERP Dashboard — statistik real-time dari database.
     */
    public function dashboard(): View
    {
        // --- User stats ---
        $totalUsers = User::count();
        $totalAdmins = User::where('role', User::ROLE_ADMIN)->count();
        $totalStudents = $totalUsers - $totalAdmins;

        // --- Listing stats ---
        $totalBooks = Book::count();
        $availableBooks = Book::where('status', Book::STATUS_AVAILABLE)->count();
        $reservedBooks = Book::where('status', Book::STATUS_RESERVED)->count();
        $soldBooks = Book::where('status', Book::STATUS_SOLD)->count();

        // --- Order stats ---
        $totalOrders = Order::count();
        $pendingOrders = Order::where('status', Order::STATUS_PENDING)->count();
        $processingOrders = Order::where('status', Order::STATUS_PROCESSING)->count();
        $completedOrders = Order::where('status', Order::STATUS_COMPLETED)->count();
        $cancelledOrders = Order::where('status', Order::STATUS_CANCELLED)->count();

        // --- Payment stats ---
        $totalPayments = Payment::count();
        $pendingPayments = Payment::where('payment_status', Payment::STATUS_PENDING)->count();
        $paidPayments = Payment::where('payment_status', Payment::STATUS_PAID)->count();
        $failedPayments = Payment::where('payment_status', Payment::STATUS_FAILED)->count();

        // --- Delivery stats ---
        $totalDeliveries = Delivery::count();
        $completedDeliveries = Delivery::where('delivery_status', Delivery::STATUS_COMPLETED)->count();
        $activeDeliveries = $totalDeliveries - $completedDeliveries;

        // --- Transaction value ---
        $totalTransactionValue = Order::sum('total_amount');
        $totalServiceFee = Order::sum('service_fee');

        // --- Recent orders (10 terbaru) ---
        $recentOrders = Order::with(['buyer', 'seller', 'payment'])
            ->latest()
            ->limit(10)
            ->get();

        // --- Recent users (5 terbaru) ---
        $recentUsers = User::latest()->limit(5)->get();

        return view('admin.dashboard', compact(
            'totalUsers', 'totalAdmins', 'totalStudents',
            'totalBooks', 'availableBooks', 'reservedBooks', 'soldBooks',
            'totalOrders', 'pendingOrders', 'processingOrders', 'completedOrders', 'cancelledOrders',
            'totalPayments', 'pendingPayments', 'paidPayments', 'failedPayments',
            'totalDeliveries', 'activeDeliveries', 'completedDeliveries',
            'totalTransactionValue', 'totalServiceFee',
            'recentOrders', 'recentUsers'
        ));
    }

    /**
     * Daftar semua user — dengan search nama/email.
     */
    public function users(Request $request): View
    {
        $query = User::withCount(['books', 'buyerOrders', 'sellerOrders'])->latest();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s): void {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Detail satu user.
     */
    public function showUser(User $user): View
    {
        $user->loadCount(['books', 'buyerOrders', 'sellerOrders']);

        return view('admin.users.show', compact('user'));
    }

    /**
     * Nonaktifkan atau aktifkan kembali akun user.
     */
    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $newState = ! $user->isActive();
        $user->update(['is_active' => $newState]);

        $message = $newState
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} berhasil dinonaktifkan.";

        return back()->with('success', $message);
    }

    /**
     * Daftar semua listing — dengan search title/seller.
     */
    public function books(Request $request): View
    {
        $query = Book::with(['seller', 'category'])->latest();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s): void {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhereHas('seller', fn ($sq) => $sq->where('name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $books = $query->paginate(20)->withQueryString();

        return view('admin.books.index', compact('books'));
    }

    /**
     * Detail satu listing — read-only + aksi takedown.
     */
    public function showBook(Book $book): View
    {
        $book->load(['seller', 'category']);

        return view('admin.books.show', compact('book'));
    }

    /**
     * Takedown listing buku yang melanggar (hanya untuk buku berstatus AVAILABLE).
     */
    public function takedownBook(Request $request, Book $book): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($book->status !== Book::STATUS_AVAILABLE) {
            return back()->with('error', 'Hanya listing berstatus AVAILABLE yang dapat di-takedown.');
        }

        $book->update(['status' => 'TAKEN_DOWN']);

        return back()->with('success', "Listing \"{$book->title}\" berhasil di-takedown dari marketplace.");
    }

    /**
     * Daftar semua order — dengan filter status.
     */
    public function orders(Request $request): View
    {
        $query = Order::with(['buyer', 'seller', 'payment', 'delivery'])->withCount('items')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    /**
     * Detail satu order — read-only, snapshot price dari OrderItem.
     */
    public function showOrder(Order $order): View
    {
        $order->load(['buyer', 'seller', 'items.book.category', 'payment', 'delivery']);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Daftar semua pengiriman (monitoring SCM oleh Admin).
     */
    public function deliveries(Request $request): View
    {
        $query = Delivery::with(['order.buyer', 'order.seller'])->latest('created_at');

        if ($request->filled('status')) {
            $query->where('delivery_status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('delivery_method', $request->method);
        }

        $deliveries = $query->paginate(20)->withQueryString();

        return view('admin.deliveries.index', compact('deliveries'));
    }

    /**
     * Detail satu pengiriman (monitoring Admin).
     */
    public function showDelivery(Delivery $delivery): View
    {
        $delivery->load(['order.buyer', 'order.seller', 'order.items.book']);

        return view('admin.deliveries.show', compact('delivery'));
    }

    /**
     * Daftar semua payment — dengan filter status.
     */
    public function payments(Request $request): View
    {
        $query = Payment::with(['order.buyer', 'order.seller'])->latest();

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }

        $payments = $query->paginate(20)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    /**
     * Detail satu payment — read-only.
     */
    public function showPayment(Payment $payment): View
    {
        $payment->load(['order.buyer', 'order.seller', 'order.items.book']);

        return view('admin.payments.show', compact('payment'));
    }
}
