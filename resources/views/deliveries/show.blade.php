<x-app-layout>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ── HEADER ──────────────────────────────────────────────── --}}
            <div class="flex items-center justify-between">
                <a href="{{ route('orders.show', $order) }}" class="back-btn">
                    ← Kembali ke Detail Order
                </a>
                <span class="text-xs font-mono text-warm-500">
                    Order #{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            {{-- ── FLASH STATUS ────────────────────────────────────────── --}}
            @if(session('status'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium flex items-center gap-2"
                     id="delivery-flash" role="alert">
                    ✓ {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ── DELIVERY STATUS CARD ─────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-warm-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-warm-100 bg-warm-50/50 flex items-center justify-between">
                    <div>
                        <h1 class="font-serif text-xl font-bold text-warm-900">Tracking Pengiriman</h1>
                        <p class="text-xs text-warm-500 mt-0.5">
                            Metode: <span class="font-semibold">{{ $order->delivery->methodLabel() }}</span>
                            &bull; Ongkir: <span class="font-semibold text-brand-700">Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span>
                        </p>
                    </div>

                    @php
                        $deliveryStatus = $order->delivery->delivery_status;
                        $statusLabels = \App\Models\Delivery::statuses();
                        $statusClass = match($deliveryStatus) {
                            'completed'   => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'delivered'   => 'bg-brand-50 text-brand-700 border-brand-200',
                            'on_delivery', 'picked_up' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'assigned'    => 'bg-amber-100 text-amber-800 border-amber-200',
                            'processing'  => 'bg-orange-100 text-orange-800 border-orange-200',
                            default       => 'bg-warm-100 text-warm-700 border-warm-200',
                        };
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $statusClass }}">
                        {{ $statusLabels[$deliveryStatus] ?? ucfirst(str_replace('_', ' ', $deliveryStatus)) }}
                    </span>
                </div>

                {{-- Delivery Status Timeline --}}
                @php
                    $statuses = array_keys($statusLabels);
                    $currentIdx = array_search($deliveryStatus, $statuses, true);
                @endphp

                <div class="px-6 py-5">
                    <div class="flex items-center gap-1 overflow-x-auto pb-2" id="delivery-timeline">
                        @foreach($statuses as $idx => $status)
                            @php
                                $isDone    = $currentIdx !== false && $idx <= $currentIdx;
                                $isCurrent = $idx === $currentIdx;
                            @endphp
                            <div class="flex items-center shrink-0">
                                <div class="flex flex-col items-center gap-1">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold border-2
                                                {{ $isCurrent ? 'bg-brand-700 border-brand-700 text-white' :
                                                   ($isDone ? 'bg-emerald-100 border-emerald-400 text-emerald-700' :
                                                              'bg-warm-100 border-warm-200 text-warm-400') }}">
                                        @if($isDone && !$isCurrent) ✓ @else {{ $idx + 1 }} @endif
                                    </div>
                                    <span class="text-[10px] text-center w-16 leading-tight
                                                 {{ $isCurrent ? 'text-brand-700 font-semibold' :
                                                    ($isDone ? 'text-emerald-700' : 'text-warm-400') }}">
                                        {{ $statusLabels[$status] }}
                                    </span>
                                </div>
                                @if(!$loop->last)
                                    <div class="w-6 h-0.5 mb-5 mx-0.5 shrink-0
                                                {{ $currentIdx !== false && $idx < $currentIdx ? 'bg-emerald-300' : 'bg-warm-200' }}">
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Location Details --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 px-6 pb-6">
                    <div class="bg-warm-50 rounded-xl border border-warm-200 p-4">
                        <h4 class="text-xs font-semibold text-warm-600 uppercase tracking-widest mb-3">
                            Detail Lokasi
                        </h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex gap-2">
                                <span class="text-warm-500 shrink-0">Dari:</span>
                                <span class="font-medium text-warm-900">{{ \App\Models\Delivery::locationLabel($order->delivery->pickup_location) }}</span>
                            </div>
                            <div class="flex gap-2">
                                <span class="text-warm-500 shrink-0">Ke:</span>
                                <span class="font-medium text-warm-900">{{ \App\Models\Delivery::locationLabel($order->delivery->destination) }}</span>
                            </div>
                        </div>
                    </div>

                    @if($order->delivery->delivery_method === \App\Models\Delivery::METHOD_CHECKSHOT)
                        <div class="bg-brand-50 rounded-xl border border-brand-200 p-4">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-widest">
                                    Info Kurir {{ $serviceName }}
                                </h4>
                                @if ($isSimulation)
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200">
                                        SIMULASI
                                    </span>
                                @endif
                            </div>
                            <div class="space-y-2 text-sm">
                                <div class="flex gap-2">
                                    <span class="text-warm-500 shrink-0">Order ID:</span>
                                    <span class="font-mono font-medium text-warm-900">{{ $order->delivery->checkshot_order_id ?? '-' }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <span class="text-warm-500 shrink-0">Nama:</span>
                                    <span class="font-medium text-warm-900">{{ $order->delivery->driver_name ?? '-' }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <span class="text-warm-500 shrink-0">Telepon:</span>
                                    <span class="font-medium text-warm-900">{{ $order->delivery->driver_phone ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Action: Confirm Received (Buyer when delivered) --}}
                @can('confirmReceived', $order->delivery)
                    <div class="px-6 pb-6 border-t border-warm-100 pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-emerald-50/50">
                        <p class="text-xs text-emerald-900">
                            Buku sudah sampai? Konfirmasi penerimaan untuk menyelesaikan pesanan ini.
                        </p>
                        <form method="POST" action="{{ route('deliveries.update-status', $order->delivery) }}"
                              onsubmit="return confirm('Konfirmasi bahwa buku telah diterima? Pesanan akan ditandai SELESAI.')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="delivery_status" value="{{ \App\Models\Delivery::STATUS_COMPLETED }}">
                            <button type="submit" class="btn-sm-primary text-xs">
                                ✓ Pesanan Diterima
                            </button>
                        </form>
                    </div>
                @endcan

                {{-- Action: Update Status (Seller or Admin only) --}}
                @php
                    $nextStatuses = $order->delivery->allowedNextStatuses();
                    $canSellerOrAdminUpdate = auth()->user()?->isAdmin() || auth()->id() === $order->seller_id;
                @endphp

                @if ($canSellerOrAdminUpdate && count($nextStatuses) > 0)
                    <div class="px-6 pb-6 border-t border-warm-100 pt-4">
                        <form method="POST"
                              action="{{ route('deliveries.update-status', $order->delivery) }}"
                              class="flex flex-col sm:flex-row sm:items-end gap-3"
                              id="inline-update-status-form">
                            @csrf
                            @method('PATCH')
                            <div class="flex-1">
                                <label for="delivery_status"
                                       class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-1.5">
                                    Perbarui Status Pengiriman (Seller / Admin)
                                </label>
                                <select id="delivery_status"
                                        name="delivery_status"
                                        class="w-full bg-warm-50 border border-warm-200 rounded-xl px-4 py-2 text-sm text-warm-900
                                               focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                                    @foreach ($nextStatuses as $nextStatus)
                                        <option value="{{ $nextStatus }}">
                                            {{ $statusLabels[$nextStatus] ?? $nextStatus }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn-sm-primary text-xs px-5 py-2.5 shrink-0">
                                📦 Update Status
                            </button>
                        </form>
                    </div>
                @endif
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        const flash = document.getElementById('delivery-flash');
        if (flash) {
            setTimeout(() => {
                flash.style.transition = 'opacity 0.4s';
                flash.style.opacity = '0';
                setTimeout(() => flash.remove(), 400);
            }, 4000);
        }
    </script>
    @endpush
</x-app-layout>
