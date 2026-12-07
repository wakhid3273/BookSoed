<x-app-layout>
    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ── HEADER ──────────────────────────────────────────────── --}}
            <div>
                <a href="{{ route('orders.show', $order) }}"
                   class="back-btn mb-4 inline-flex">
                    ← Kembali ke Detail Order
                </a>
                <h1 class="font-serif text-2xl font-bold text-warm-900 mt-2">
                    Atur Pengiriman {{ $serviceName }}
                </h1>
                <p class="text-sm text-warm-500 mt-1">
                    Order #{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
                </p>
            </div>

            {{-- ── SIMULATION NOTICE ───────────────────────────────────── --}}
            @if ($isSimulation)
                <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-xs flex items-start gap-2.5">
                    <span class="px-2 py-0.5 bg-amber-200 text-amber-900 font-bold rounded uppercase tracking-wider shrink-0">
                        Simulasi
                    </span>
                    <p class="leading-relaxed">
                        Integrasi kurir <strong>{{ $serviceName }}</strong> saat ini berjalan dalam <strong>mode simulasi lokal</strong>.
                        Data kurir dan nomor resi dibuat secara deterministik tanpa memanggil API eksternal.
                    </p>
                </div>
            @endif

            {{-- ── FLASH ERROR ─────────────────────────────────────────── --}}
            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ── DELIVERY FORM ───────────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-warm-200 shadow-sm overflow-hidden"
                 x-data='{
                    pickup: @json($pickupLocation),
                    destination: @json(old("destination", $defaultDestination)),
                    facultyZones: @json($facultyZones),
                    zoneRates: @json($zoneRates),
                    get estimatedFee() {
                        if (!this.destination) return null;
                        const pZone = this.facultyZones[this.pickup] || "PUSAT";
                        const dZone = this.facultyZones[this.destination] || "PUSAT";
                        return (this.zoneRates[pZone] && this.zoneRates[pZone][dZone] !== undefined)
                            ? this.zoneRates[pZone][dZone]
                            : 3000;
                    },
                    get formattedFee() {
                        if (this.estimatedFee === null) return "Pilih lokasi tujuan";
                        return "Rp " + Number(this.estimatedFee).toLocaleString("id-ID");
                    }
                 }'>
                <div class="px-6 py-4 border-b border-warm-100 bg-warm-50/50">
                    <h2 class="font-bold text-warm-900 text-sm">Detail Pengiriman</h2>
                </div>

                <div class="p-6 space-y-6">
                    <form method="POST"
                          action="{{ route('deliveries.store', $order) }}"
                          class="space-y-6"
                          id="delivery-form">
                        @csrf
                        <input type="hidden" name="delivery_method" value="{{ \App\Models\Delivery::METHOD_CHECKSHOT }}">

                        {{-- ── Titik Jemput (Read-Only Lokasi Penjual) ── --}}
                        <div id="pickup-section">
                            <span class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-2">
                                Titik Jemput (Fakultas Penjual)
                            </span>
                            <div class="w-full bg-warm-100 border border-warm-200 rounded-xl px-4 py-2.5 text-sm font-medium text-warm-900">
                                📍 {{ $pickupLabel }}
                            </div>
                            <p class="mt-1 text-[11px] text-warm-500">
                                Titik jemput otomatis mengikuti lokasi kampus penjual ({{ $order->seller->name }}).
                            </p>
                        </div>

                        {{-- ── Tujuan ───────────────────────────────── --}}
                        <div id="destination-section">
                            <label for="destination"
                                   class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-2">
                                Tujuan Pengiriman (Fakultas / Titik Temu)
                            </label>
                            <select name="destination"
                                    id="destination"
                                    x-model="destination"
                                    required
                                    class="w-full bg-warm-50 border border-warm-200 rounded-xl px-4 py-2.5
                                           text-sm text-warm-900
                                           focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500
                                           transition">
                                <option value="">-- Pilih Fakultas / Titik Tujuan --</option>
                                @foreach ($faculties as $code => $label)
                                    <option value="{{ $code }}" {{ old('destination', $defaultDestination) === $code ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('destination')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ── Estimasi Ongkir ──────────────────────── --}}
                        <div class="p-4 rounded-xl bg-warm-50 border border-warm-200 flex items-center justify-between text-sm">
                            <span class="text-warm-600 font-medium">Estimasi Ongkos Kirim</span>
                            <span id="estimated-fee" class="font-bold text-brand-700" x-text="formattedFee">
                                Pilih lokasi tujuan
                            </span>
                        </div>

                        {{-- ── Submit ───────────────────────────────── --}}
                        <div class="flex items-center justify-end gap-3 pt-2 border-t border-warm-100">
                            <a href="{{ route('orders.show', $order) }}" class="btn-secondary">
                                Batal
                            </a>
                            <button type="submit" class="btn-primary" id="btn-confirm-delivery">
                                Konfirmasi Pengiriman
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ── RINGKASAN TARIF ZONA ────────────────────────────────── --}}
            <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-6 space-y-3">
                <h3 class="font-bold text-warm-900 text-sm">Tabel Ringkas Tarif {{ $serviceName }} (Estimasi Antar-Zona)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="border-b border-warm-200 text-warm-600 uppercase">
                                <th class="py-2 pr-4">Zona Jemput / Tujuan</th>
                                @foreach (array_keys($zoneRates) as $zoneCol)
                                    <th class="py-2 px-3 text-right">{{ $zoneCol }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-warm-100 text-warm-800">
                            @foreach ($zoneRates as $zoneRow => $cols)
                                <tr>
                                    <td class="py-2 pr-4 font-semibold">{{ $zoneRow }}</td>
                                    @foreach (array_keys($zoneRates) as $zoneCol)
                                        <td class="py-2 px-3 text-right">
                                            Rp {{ number_format($cols[$zoneCol] ?? 0, 0, ',', '.') }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
