<x-app-layout>
    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-warm-200 pb-6">
                <div>
                    <h1 class="font-serif text-3xl font-bold text-warm-900">Panel {{ $serviceName }}</h1>
                    <p class="text-sm text-warm-700 mt-1">
                        Kelola penugasan driver dan progres pengiriman buku antarfakultas (simulasi)
                    </p>
                </div>

                <form method="GET" action="{{ route('jeksoed.index') }}" class="flex items-center gap-2">
                    <select name="status"
                            class="bg-white border border-warm-200 rounded-xl px-3.5 py-2 text-xs font-medium text-warm-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $code => $label)
                            <option value="{{ $code }}" {{ request('status') === $code ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-sm-primary text-xs px-4 py-2">Filter</button>
                    @if (request()->filled('status'))
                        <a href="{{ route('jeksoed.index') }}" class="px-3 py-2 text-xs font-medium text-warm-600 bg-warm-100 rounded-xl">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if ($deliveries->isEmpty())
                <div class="bg-white rounded-2xl border border-warm-200 p-12 text-center text-sm text-warm-600">
                    Belum ada pengiriman yang tercatat.
                </div>
            @else
                <div class="bg-white rounded-2xl border border-warm-200 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-warm-50 border-b border-warm-200 text-xs font-semibold text-warm-600 uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-3.5">Order</th>
                                    <th class="px-4 py-3.5">Penjual / Pembeli</th>
                                    <th class="px-4 py-3.5">Rute (Jemput → Tujuan)</th>
                                    <th class="px-4 py-3.5 text-right">Ongkir</th>
                                    <th class="px-4 py-3.5 text-center">Status</th>
                                    <th class="px-6 py-3.5 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-warm-100 text-warm-900">
                                @foreach ($deliveries as $delivery)
                                    <tr class="hover:bg-warm-50/70 transition">
                                        <td class="px-6 py-4 font-mono text-xs font-semibold">
                                            #{{ str_pad($delivery->order_id, 5, '0', STR_PAD_LEFT) }}
                                        </td>
                                        <td class="px-4 py-4 text-xs">
                                            <div class="font-semibold text-warm-900">{{ $delivery->order->seller->name }}</div>
                                            <div class="text-warm-500">→ {{ $delivery->order->buyer->name }}</div>
                                        </td>
                                        <td class="px-4 py-4 text-xs">
                                            {{ \App\Models\Delivery::locationLabel($delivery->pickup_location) }}
                                            →
                                            {{ \App\Models\Delivery::locationLabel($delivery->destination) }}
                                        </td>
                                        <td class="px-4 py-4 text-right font-bold text-brand-700 text-xs">
                                            Rp {{ number_format($delivery->order->delivery_fee, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200">
                                                {{ $statuses[$delivery->delivery_status] ?? $delivery->delivery_status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <a href="{{ route('jeksoed.deliveries.show', $delivery) }}"
                                               class="px-3 py-1.5 bg-warm-100 hover:bg-warm-200 text-warm-800 text-xs font-semibold rounded-lg transition">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $deliveries->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
