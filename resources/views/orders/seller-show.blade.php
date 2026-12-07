<x-app-layout>
    <div class="py-8 page-enter">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Back Button Header -->
            <div class="flex items-center justify-between">
                <x-back-button :href="route('seller.orders.index')" label="Kembali ke Pesanan Masuk" />
                <span class="text-xs font-mono font-semibold text-warm-600 bg-warm-100 px-3 py-1 rounded-lg">
                    Order #BS-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            @if (session('success') || session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') ?? session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm font-medium">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Main Order Header -->
            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-6 space-y-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-warm-100 pb-4">
                    <div>
                        <h1 class="font-serif text-2xl font-bold text-warm-900">Detail Pesanan</h1>
                        <p class="text-xs text-warm-500 mt-1">Diterima pada {{ $order->order_date->format('d M Y, H:i') }} WIB</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-warm-500 font-medium">Status Order:</span>
                        @include('orders._status-badge', ['status' => $order->status])
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-1">
                    <div class="bg-warm-50/70 rounded-xl p-3.5 border border-warm-100">
                        <span class="text-warm-500 block text-[11px] uppercase tracking-wider font-semibold mb-1">Informasi Pembeli</span>
                        <div class="flex items-center gap-2 font-semibold text-warm-900 text-sm">
                            <span class="w-6 h-6 rounded-full bg-brand-100 text-brand-800 flex items-center justify-center font-bold text-xs">👤</span>
                            <span>{{ $order->buyer->name }}</span>
                        </div>
                        <span class="text-warm-500 text-[11px] block mt-1">{{ $order->buyer->email }}</span>
                    </div>
                    <div class="bg-warm-50/70 rounded-xl p-3.5 border border-warm-100">
                        <span class="text-warm-500 block text-[11px] uppercase tracking-wider font-semibold mb-1">Informasi Pembayaran</span>
                        @if ($order->payment)
                            <div class="flex items-center gap-2 mt-1">
                                <span class="font-semibold text-warm-900 text-sm">
                                    {{ $order->payment->payment_method }}
                                    @if ($order->payment->ewallet_provider)
                                        ({{ $order->payment->ewallet_provider }})
                                    @endif
                                </span>
                                @include('payments._status-badge', ['status' => $order->payment->payment_status])
                            </div>
                        @else
                            <p class="text-xs text-warm-500 mt-1">Belum ada catatan pembayaran.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Order Items List -->
            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-warm-100 bg-warm-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-warm-900 text-sm">Daftar Buku Dipesan</h3>
                    <span class="text-xs text-warm-500 font-medium">{{ $order->items->count() }} item</span>
                </div>
                <div class="divide-y divide-warm-100">
                    @foreach ($order->items as $item)
                        <div class="p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-4 min-w-0">
                                <div class="w-14 h-16 rounded-lg bg-warm-100 border border-warm-200 overflow-hidden shrink-0 flex items-center justify-center text-warm-400">
                                    @if ($item->book && $item->book->photo_path)
                                        <img src="{{ asset('storage/' . $item->book->photo_path) }}" alt="{{ $item->book->title }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-xl">📚</span>
                                    @endif
                                </div>
                                <div>
                                    <h4 class="font-bold text-warm-900 text-sm leading-snug">
                                        {{ $item->book->title ?? '(Buku telah dihapus)' }}
                                    </h4>
                                    @if ($item->book)
                                        <p class="text-xs text-warm-500 mt-1">
                                            Penulis: <span class="font-medium text-warm-700">{{ $item->book->author }}</span>
                                            · Kategori: <span class="font-medium text-warm-700">{{ $item->book->category->name ?? '-' }}</span>
                                        </p>
                                    @endif
                                    <div class="text-xs text-warm-500 mt-1">
                                        Jumlah: <span class="font-semibold text-warm-800">{{ $item->quantity }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right sm:self-center w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-warm-100">
                                <span class="text-[11px] text-warm-500 block sm:hidden">Harga Transaksi</span>
                                <span class="font-bold text-warm-900 text-base">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Order Summary Breakdown -->
                <div class="p-6 bg-warm-50/70 border-t border-warm-200 space-y-2.5 text-xs">
                    <div class="flex justify-between text-warm-600">
                        <span>Subtotal Produk</span>
                        <span class="font-medium text-warm-900">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-warm-600">
                        <span>Service Fee (Biaya Layanan Platform)</span>
                        <span class="font-medium text-warm-900">Rp {{ number_format($order->service_fee, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-warm-900 text-base border-t border-warm-200 pt-3 mt-2">
                        <span>Total Pesanan</span>
                        <span class="text-brand-700 font-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Seller Action Box -->
            @can('process', $order)
                <div class="bg-amber-50/80 border border-amber-200 rounded-2xl p-6 space-y-4 shadow-xs" x-data="{ submitting: false }">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-lg shrink-0">
                            ⚙️
                        </div>
                        <div>
                            <h4 class="font-bold text-amber-950 text-base">Konfirmasi & Proses Pesanan</h4>
                            <p class="text-xs text-amber-800 leading-relaxed mt-1">
                                Klik tombol di bawah untuk memproses pesanan ini. Status pesanan akan diperbarui dari <strong>PENDING</strong> menjadi <strong>PROCESSING</strong>.
                            </p>
                        </div>
                    </div>
                    <form action="{{ route('seller.orders.process', $order) }}" method="POST" @submit="submitting = true">
                        @csrf
                        <button type="submit"
                                :disabled="submitting"
                                class="btn-primary w-full sm:w-auto">
                            <span x-show="!submitting" class="flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Proses Pesanan
                            </span>
                            <span x-show="submitting" x-cloak class="flex items-center gap-2">
                                <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Memproses...
                            </span>
                        </button>
                    </form>
                </div>
            @else
                @if ($order->status === 'PENDING')
                    <div class="bg-sky-50 border border-sky-200 rounded-2xl p-5 text-xs text-sky-900">
                        <p class="font-bold text-sm mb-1">ℹ️ Menunggu Pembayaran Pembeli</p>
                        <p class="leading-relaxed">
                            Pesanan dapat diproses setelah pembeli memilih metode <strong>COD</strong> atau menyelesaikan pembayaran <strong>E-Wallet</strong>.
                        </p>
                    </div>
                @endif
            @endcan

            @can('confirmCod', $order)
                <div class="bg-emerald-50/80 border border-emerald-200 rounded-2xl p-6 space-y-4 shadow-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-lg shrink-0">
                            💵
                        </div>
                        <div>
                            <h4 class="font-bold text-emerald-950 text-base">Konfirmasi Pembayaran COD Diterima</h4>
                            <p class="text-xs text-emerald-800 leading-relaxed mt-1">
                                Pesanan ini menggunakan metode <strong>COD</strong>. Jika uang tunai sebesar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> sudah diterima saat serah terima, klik tombol di bawah untuk menandai pembayaran sebagai <strong>PAID</strong>.
                            </p>
                        </div>
                    </div>
                    <form action="{{ route('seller.orders.confirm-cod', $order) }}" method="POST"
                          onsubmit="return confirm('Konfirmasi bahwa pembayaran COD sudah diterima?')">
                        @csrf
                        <button type="submit" class="btn-primary w-full sm:w-auto">
                            ✓ Konfirmasi COD Diterima
                        </button>
                    </form>
                </div>
            @endcan

            <!-- Seller Delivery Card -->
            @php
                $serviceName = config('checkshot.service_name');
                $delivery = $order->delivery;
            @endphp
            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-warm-100 pb-3">
                    <h3 class="font-bold text-warm-900 text-sm">Pengiriman {{ $serviceName }}</h3>
                    @if ($delivery)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200">
                            {{ \App\Models\Delivery::statuses()[$delivery->delivery_status] ?? $delivery->delivery_status }}
                        </span>
                    @endif
                </div>

                @if (! $delivery)
                    <p class="text-xs text-warm-600">
                        Pembeli belum mengatur pengiriman {{ $serviceName }}.
                    </p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-warm-500 block mb-0.5">Rute Pengiriman</span>
                            <span class="font-semibold text-warm-900">
                                {{ \App\Models\Delivery::locationLabel($delivery->pickup_location) }}
                                →
                                {{ \App\Models\Delivery::locationLabel($delivery->destination) }}
                            </span>
                        </div>
                        <div>
                            <span class="text-warm-500 block mb-0.5">Ongkos Kirim</span>
                            <span class="font-semibold text-brand-700">
                                Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}
                            </span>
                        </div>
                        @if ($delivery->driver_name)
                            <div class="sm:col-span-2">
                                <span class="text-warm-500 block mb-0.5">Driver {{ $serviceName }}</span>
                                <span class="font-semibold text-warm-900">
                                    {{ $delivery->driver_name }}
                                    @if ($delivery->driver_phone)
                                        ({{ $delivery->driver_phone }})
                                    @endif
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-warm-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        @if ($delivery->delivery_status === \App\Models\Delivery::STATUS_DELIVERED)
                            <p class="text-xs text-warm-600 font-medium">
                                Menunggu pembeli mengonfirmasi buku diterima.
                            </p>
                        @elseif ($delivery->delivery_status === \App\Models\Delivery::STATUS_COMPLETED)
                            <p class="text-xs text-emerald-700 font-semibold">
                                Pengiriman selesai.
                            </p>
                        @elseif ($order->status === \App\Models\Order::STATUS_PENDING)
                            <p class="text-xs text-amber-800 font-medium">
                                Proses pesanan terlebih dahulu sebelum menyerahkan buku ke driver.
                            </p>
                        @else
                            @php
                                $nextStep = match ($delivery->delivery_status) {
                                    \App\Models\Delivery::STATUS_PENDING, \App\Models\Delivery::STATUS_PROCESSING => [
                                        'status' => \App\Models\Delivery::STATUS_ASSIGNED,
                                        'label' => 'Panggil Driver ' . $serviceName,
                                    ],
                                    \App\Models\Delivery::STATUS_ASSIGNED => [
                                        'status' => \App\Models\Delivery::STATUS_PICKED_UP,
                                        'label' => 'Serahkan Buku ke Driver',
                                    ],
                                    \App\Models\Delivery::STATUS_PICKED_UP => [
                                        'status' => \App\Models\Delivery::STATUS_ON_DELIVERY,
                                        'label' => 'Driver Berangkat (simulasi)',
                                    ],
                                    \App\Models\Delivery::STATUS_ON_DELIVERY => [
                                        'status' => \App\Models\Delivery::STATUS_DELIVERED,
                                        'label' => 'Buku Sampai (simulasi)',
                                    ],
                                    default => null,
                                };
                            @endphp

                            @if ($nextStep)
                                <form action="{{ route('deliveries.update-status', $delivery) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="delivery_status" value="{{ $nextStep['status'] }}">
                                    <button type="submit" class="btn-sm-primary text-xs px-5 py-2.5">
                                        {{ $nextStep['label'] }}
                                    </button>
                                </form>
                            @endif
                        @endif

                        <a href="{{ route('deliveries.show', $order) }}"
                           class="text-xs font-semibold text-brand-700 hover:text-brand-800 underline">
                            Lihat detail pengiriman
                        </a>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
