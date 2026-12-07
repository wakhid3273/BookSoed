<x-app-layout>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center justify-between">
                <x-back-button :href="route('jeksoed.index')" label="← Kembali ke Panel {{ $serviceName }}" />
                <span class="text-xs font-mono text-warm-500">
                    Order #{{ str_pad($delivery->order_id, 5, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            @if (session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium">
                    ✓ {{ session('status') }}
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

            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-6 space-y-5">
                <div class="flex justify-between items-start border-b border-warm-200 pb-4">
                    <div>
                        <h1 class="font-serif text-2xl font-bold text-warm-900">Detail Pengiriman {{ $serviceName }}</h1>
                        <p class="text-xs text-warm-500 mt-1">
                            Resi: <span class="font-mono font-semibold">{{ $delivery->checkshot_order_id ?? '-' }}</span>
                            · Status Order: <span class="font-semibold">{{ $delivery->order->status }}</span>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200">
                        {{ \App\Models\Delivery::statuses()[$delivery->delivery_status] ?? $delivery->delivery_status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-warm-500 block mb-0.5">Penjual</span>
                        <span class="font-semibold text-warm-900 text-sm">{{ $delivery->order->seller->name }}</span>
                    </div>
                    <div>
                        <span class="text-warm-500 block mb-0.5">Pembeli</span>
                        <span class="font-semibold text-warm-900 text-sm">{{ $delivery->order->buyer->name }}</span>
                    </div>
                    <div>
                        <span class="text-warm-500 block mb-0.5">Titik Jemput</span>
                        <span class="font-semibold text-warm-900">
                            {{ \App\Models\Delivery::locationLabel($delivery->pickup_location) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-warm-500 block mb-0.5">Tujuan</span>
                        <span class="font-semibold text-warm-900">
                            {{ \App\Models\Delivery::locationLabel($delivery->destination) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-warm-500 block mb-0.5">Ongkos Kirim</span>
                        <span class="font-bold text-brand-700 text-sm">
                            Rp {{ number_format($delivery->order->delivery_fee, 0, ',', '.') }}
                        </span>
                    </div>
                    <div>
                        <span class="text-warm-500 block mb-0.5">Driver</span>
                        <span class="font-semibold text-warm-900">
                            {{ $delivery->driver_name ?? 'Belum ditugaskan' }}
                            @if ($delivery->driver_phone)
                                ({{ $delivery->driver_phone }})
                            @endif
                        </span>
                    </div>
                </div>

                <div class="pt-4 border-t border-warm-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    @if ($delivery->delivery_status === \App\Models\Delivery::STATUS_DELIVERED)
                        <p class="text-xs text-warm-600 font-medium">
                            Buku sudah sampai. Menunggu pembeli mengonfirmasi buku diterima.
                        </p>
                    @elseif ($delivery->delivery_status === \App\Models\Delivery::STATUS_COMPLETED)
                        <p class="text-xs text-emerald-700 font-semibold">
                            Pengiriman selesai.
                        </p>
                    @elseif ($nextAction)
                        @if ($delivery->order->status === \App\Models\Order::STATUS_PENDING && $nextAction['status'] !== \App\Models\Delivery::STATUS_ASSIGNED)
                            <p class="text-xs text-amber-800 font-medium">
                                Penjual belum memproses pesanan.
                            </p>
                        @else
                            <form action="{{ route('jeksoed.deliveries.advance', $delivery) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-sm-primary text-xs px-5 py-2.5">
                                    {{ $nextAction['label'] }}
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
