<x-app-layout>
    <x-admin-nav />

    <div class="py-8 page-enter">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center justify-between">
                <x-back-button :href="route('admin.deliveries.index')" label="Kembali ke Pengiriman" />
                <span class="text-xs font-mono font-semibold text-warm-600 bg-warm-100 px-3 py-1 rounded-lg">
                    Delivery #{{ $delivery->id }} · Order #BS-{{ str_pad($delivery->order->id, 5, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-6 space-y-5">
                <div class="flex flex-col sm:flex-row justify-between items-start gap-3 border-b border-warm-100 pb-4">
                    <div>
                        <h1 class="font-serif text-2xl font-bold text-warm-900">Detail Pengiriman</h1>
                        <p class="text-xs text-warm-500 mt-1">
                            Metode: <span class="font-semibold">{{ $delivery->methodLabel() }}</span>
                            · Ongkir: <span class="font-semibold text-brand-700">Rp {{ number_format($delivery->order->delivery_fee, 0, ',', '.') }}</span>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border bg-warm-100 text-warm-700 border-warm-200">
                        {{ \App\Models\Delivery::statuses()[$delivery->delivery_status] ?? $delivery->delivery_status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="bg-warm-50 rounded-xl p-4 border border-warm-100 space-y-1">
                        <span class="text-warm-400 uppercase tracking-wider font-semibold block">Lokasi Penjemputan</span>
                        <p class="font-semibold text-warm-900 text-sm">{{ \App\Models\Delivery::locationLabel($delivery->pickup_location) }}</p>
                    </div>
                    <div class="bg-warm-50 rounded-xl p-4 border border-warm-100 space-y-1">
                        <span class="text-warm-400 uppercase tracking-wider font-semibold block">Tujuan Pengiriman</span>
                        <p class="font-semibold text-warm-900 text-sm">{{ \App\Models\Delivery::locationLabel($delivery->destination) }}</p>
                    </div>
                    <div class="bg-warm-50 rounded-xl p-4 border border-warm-100 space-y-1">
                        <span class="text-warm-400 uppercase tracking-wider font-semibold block">Buyer</span>
                        <p class="font-semibold text-warm-900 text-sm">{{ $delivery->order->buyer->name }}</p>
                        <p class="text-warm-500">{{ $delivery->order->buyer->email }}</p>
                    </div>
                    <div class="bg-warm-50 rounded-xl p-4 border border-warm-100 space-y-1">
                        <span class="text-warm-400 uppercase tracking-wider font-semibold block">Seller</span>
                        <p class="font-semibold text-warm-900 text-sm">{{ $delivery->order->seller->name }}</p>
                        <p class="text-warm-500">{{ $delivery->order->seller->email }}</p>
                    </div>
                </div>

                @if ($delivery->delivery_method === \App\Models\Delivery::METHOD_CHECKSHOT)
                    <div class="bg-brand-50 rounded-xl border border-brand-200 p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-brand-800 uppercase tracking-wider">Info Kurir JekSoed</span>
                            <span class="px-2 py-0.5 bg-amber-100 text-amber-800 border border-amber-200 rounded font-bold text-[10px]">SIMULASI</span>
                        </div>
                        <p>Resi Simulasi: <span class="font-mono font-semibold">{{ $delivery->checkshot_order_id ?? '-' }}</span></p>
                        <p>Kurir: <span class="font-semibold">{{ $delivery->driver_name ?? '-' }}</span> ({{ $delivery->driver_phone ?? '-' }})</p>
                    </div>
                @endif

                <div class="pt-3 border-t border-warm-100 flex justify-between items-center">
                    <a href="{{ route('admin.orders.show', $delivery->order) }}" class="btn-secondary text-xs">
                        Lihat Detail Order →
                    </a>
                    <a href="{{ route('deliveries.show', $delivery->order) }}" class="btn-sm-primary text-xs">
                        Buka Tracking Pengiriman →
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
