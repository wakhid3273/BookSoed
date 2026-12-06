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
                    Pilih Metode Pengiriman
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
            <div class="bg-white rounded-2xl border border-warm-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-warm-100 bg-warm-50/50">
                    <h2 class="font-bold text-warm-900 text-sm">Detail Pengiriman</h2>
                </div>

                <div class="p-6 space-y-6">
                    <form method="POST"
                          action="{{ route('deliveries.store', $order) }}"
                          class="space-y-6"
                          id="delivery-form">
                        @csrf

                        {{-- ── Metode Pengiriman ────────────────────── --}}
                        <div id="delivery-method-section">
                            <span class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-3">
                                Metode Pengiriman
                            </span>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {{-- COD Option --}}
                                <label for="delivery-cod"
                                       class="relative flex items-start gap-3 p-4 rounded-xl border border-warm-200
                                              bg-warm-50 cursor-pointer hover:border-brand-300 hover:bg-brand-50/30
                                              transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input id="delivery-cod"
                                           name="delivery_method"
                                           type="radio"
                                           value="cod"
                                           {{ old('delivery_method') === 'cod' ? 'checked' : '' }}
                                           required
                                           class="mt-0.5 h-4 w-4 text-brand-700 border-warm-300
                                                  focus:ring-brand-500 focus:ring-2">
                                    <div>
                                        <div class="text-sm font-semibold text-warm-900">COD (Bayar di Tempat)</div>
                                        <div class="text-xs text-warm-500 mt-0.5">Gratis &bull; Serah terima langsung</div>
                                    </div>
                                </label>

                                {{-- JekSoed (Checkshot) Option --}}
                                <label for="delivery-checkshot"
                                       class="relative flex items-start gap-3 p-4 rounded-xl border border-warm-200
                                              bg-warm-50 cursor-pointer hover:border-brand-300 hover:bg-brand-50/30
                                              transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input id="delivery-checkshot"
                                           name="delivery_method"
                                           type="radio"
                                           value="checkshot"
                                           {{ old('delivery_method', 'checkshot') === 'checkshot' ? 'checked' : '' }}
                                           class="mt-0.5 h-4 w-4 text-brand-700 border-warm-300
                                                  focus:ring-brand-500 focus:ring-2">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm font-semibold text-warm-900">{{ $serviceName }}</span>
                                            @if ($isSimulation)
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200">
                                                    SIMULASI
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-warm-500 mt-0.5">
                                            Rp {{ number_format($baseFee, 0, ',', '.') }} (sama fakultas) /
                                            Rp {{ number_format($interFacultyFee, 0, ',', '.') }} (antar fakultas)
                                        </div>
                                    </div>
                                </label>
                            </div>

                            @error('delivery_method')
                                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ── Lokasi Penjemputan ───────────────────── --}}
                        <div id="pickup-section">
                            <label for="pickup_location"
                                   class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-2">
                                Lokasi Penjemputan (Fakultas / Titik Temu)
                            </label>
                            <select name="pickup_location"
                                    id="pickup_location"
                                    required
                                    class="w-full bg-warm-50 border border-warm-200 rounded-xl px-4 py-2.5
                                           text-sm text-warm-900
                                           focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500
                                           transition">
                                <option value="">-- Pilih Fakultas / Titik Penjemputan --</option>
                                @foreach ($faculties as $code => $label)
                                    <option value="{{ $code }}" {{ old('pickup_location') === $code ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('pickup_location')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- ── Tujuan ───────────────────────────────── --}}
                        <div id="destination-section">
                            <label for="destination"
                                   class="block text-xs font-semibold text-warm-700 uppercase tracking-widest mb-2">
                                Tujuan Pengiriman (Fakultas / Titik Temu)
                            </label>
                            <select name="destination"
                                    id="destination"
                                    required
                                    class="w-full bg-warm-50 border border-warm-200 rounded-xl px-4 py-2.5
                                           text-sm text-warm-900
                                           focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500
                                           transition">
                                <option value="">-- Pilih Fakultas / Titik Tujuan --</option>
                                @foreach ($faculties as $code => $label)
                                    <option value="{{ $code }}" {{ old('destination') === $code ? 'selected' : '' }}>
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
                            <span id="estimated-fee" class="font-bold text-brand-700">Rp 0</span>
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

        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const baseFee = {{ $baseFee }};
            const interFee = {{ $interFacultyFee }};
            const pickup = document.getElementById('pickup_location');
            const dest = document.getElementById('destination');
            const feeEl = document.getElementById('estimated-fee');
            const radios = document.querySelectorAll('input[name="delivery_method"]');

            function updateFee() {
                const method = document.querySelector('input[name="delivery_method"]:checked')?.value;
                if (method !== 'checkshot') {
                    feeEl.textContent = 'Rp 0 (COD)';
                    return;
                }
                if (!pickup.value || !dest.value) {
                    feeEl.textContent = 'Pilih lokasi jemput & tujuan';
                    return;
                }
                const fee = pickup.value === dest.value ? baseFee : interFee;
                feeEl.textContent = 'Rp ' + fee.toLocaleString('id-ID');
            }

            pickup.addEventListener('change', updateFee);
            dest.addEventListener('change', updateFee);
            radios.forEach(r => r.addEventListener('change', updateFee));
            updateFee();
        })();
    </script>
    @endpush
</x-app-layout>
