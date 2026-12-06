<x-app-layout>
    <x-admin-nav />

    <div class="py-8 page-enter">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-warm-200 pb-6">
                <div>
                    <h1 class="font-serif text-3xl font-bold text-warm-900">Monitoring Pengiriman</h1>
                    <p class="text-sm text-warm-600 mt-1">Seluruh data pengiriman COD dan JekSoed di BookSoed</p>
                </div>
            </div>

            {{-- Filter Method & Status --}}
            <form method="GET" action="{{ route('admin.deliveries.index') }}" class="flex flex-wrap gap-2 items-center">
                <select name="method"
                        onchange="this.form.submit()"
                        class="py-2 px-3 text-sm border border-warm-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition">
                    <option value="">Semua Metode</option>
                    <option value="checkshot" {{ request('method') === 'checkshot' ? 'selected' : '' }}>JekSoed</option>
                    <option value="cod" {{ request('method') === 'cod' ? 'selected' : '' }}>COD</option>
                </select>
                <select name="status"
                        onchange="this.form.submit()"
                        class="py-2 px-3 text-sm border border-warm-200 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 transition">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Delivery::statuses() as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if (request('status') || request('method'))
                    <a href="{{ route('admin.deliveries.index') }}" class="px-4 py-2 text-xs font-semibold text-warm-700 hover:bg-warm-100 border border-warm-200 rounded-xl transition">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs overflow-hidden">
                @if ($deliveries->isEmpty())
                    <div class="p-12 text-center">
                        <div class="text-3xl mb-3">🚚</div>
                        <p class="text-sm text-warm-600">Belum ada data pengiriman.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-warm-50 border-b border-warm-200 text-xs font-semibold text-warm-600 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3.5">Order</th>
                                    <th class="px-4 py-3.5">Buyer</th>
                                    <th class="px-4 py-3.5">Seller</th>
                                    <th class="px-4 py-3.5">Metode</th>
                                    <th class="px-4 py-3.5">Rute</th>
                                    <th class="px-4 py-3.5 text-center">Status</th>
                                    <th class="px-4 py-3.5 text-right">Ongkir</th>
                                    <th class="px-5 py-3.5 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-warm-100 text-warm-900">
                                @foreach ($deliveries as $delivery)
                                    <tr class="hover:bg-warm-50 transition">
                                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-warm-700">
                                            #BS-{{ str_pad($delivery->order->id, 5, '0', STR_PAD_LEFT) }}
                                            @if ($delivery->checkshot_order_id)
                                                <div class="text-[10px] text-warm-400 font-normal">{{ $delivery->checkshot_order_id }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-xs text-warm-800">{{ $delivery->order->buyer->name }}</td>
                                        <td class="px-4 py-3.5 text-xs text-warm-800">{{ $delivery->order->seller->name }}</td>
                                        <td class="px-4 py-3.5 text-xs font-semibold text-warm-800">{{ $delivery->methodLabel() }}</td>
                                        <td class="px-4 py-3.5 text-xs text-warm-600">
                                            {{ \App\Models\Delivery::locationLabel($delivery->pickup_location) }} →
                                            {{ \App\Models\Delivery::locationLabel($delivery->destination) }}
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-warm-100 text-warm-700 border-warm-200">
                                                {{ \App\Models\Delivery::statuses()[$delivery->delivery_status] ?? $delivery->delivery_status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-xs font-bold text-brand-700">
                                            Rp {{ number_format($delivery->order->delivery_fee, 0, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            <a href="{{ route('admin.deliveries.show', $delivery) }}"
                                               class="px-2.5 py-1 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 text-xs font-semibold rounded-lg transition inline-block">
                                                Detail →
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-6 py-4 border-t border-warm-100">
                        {{ $deliveries->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
