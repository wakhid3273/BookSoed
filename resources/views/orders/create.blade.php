<x-app-layout>
    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center justify-between">
                <x-back-button :href="$selectedBook ? route('books.show', $selectedBook) : route('books.index')"
                               :label="$selectedBook ? '← Kembali ke Detail Buku' : '← Kembali ke Marketplace'" />
            </div>

            @if ($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if ($selectedBook)
                <div class="bg-white rounded-2xl border border-warm-200 shadow-xs overflow-hidden">
                    <div class="px-6 py-5 border-b border-warm-200 bg-warm-50/60">
                        <h1 class="font-serif text-2xl font-bold text-warm-900">Konfirmasi Pemesanan Buku</h1>
                        <p class="text-xs text-warm-500 mt-1">Periksa kembali detail buku dan rincian biaya sebelum membuat pesanan.</p>
                    </div>

                    <div class="p-6 space-y-6">
                        {{-- Ringkasan Buku --}}
                        <div class="flex flex-col sm:flex-row gap-4 p-4 rounded-xl bg-warm-50/60 border border-warm-200">
                            <div class="w-20 h-28 rounded-lg bg-warm-100 border border-warm-200 overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($selectedBook->photo_path)
                                    <img src="{{ Storage::url($selectedBook->photo_path) }}"
                                         alt="{{ $selectedBook->title }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <span class="text-3xl">📚</span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0 space-y-1.5">
                                <span class="inline-block text-[11px] font-semibold uppercase tracking-wider text-brand-700 bg-brand-50 border border-brand-200 px-2 py-0.5 rounded-full">
                                    {{ $selectedBook->category->name ?? 'Umum' }}
                                </span>
                                <h2 class="font-serif text-lg font-bold text-warm-900 leading-snug">
                                    {{ $selectedBook->title }}
                                </h2>
                                <p class="text-xs text-warm-600">
                                    Penulis: <strong class="text-warm-800">{{ $selectedBook->author }}</strong>
                                    · Kondisi: <strong class="text-warm-800">{{ \App\Models\Book::conditions()[$selectedBook->condition] ?? $selectedBook->condition }}</strong>
                                </p>
                                <p class="text-xs text-warm-600">
                                    Penjual (Seller): <strong class="text-warm-900">👤 {{ $selectedBook->seller->name }}</strong>
                                </p>
                            </div>

                            <div class="sm:text-right shrink-0">
                                <span class="text-[11px] text-warm-500 block">Harga Buku</span>
                                <span class="font-bold text-lg text-warm-900">
                                    Rp {{ number_format($selectedBook->price, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Rincian Total + Biaya Layanan --}}
                        @php
                            $subtotal = (float) $selectedBook->price;
                            $serviceFee = \App\Models\Order::SERVICE_FEE;
                            $total = $subtotal + $serviceFee;
                        @endphp

                        <div class="p-5 rounded-xl bg-warm-50 border border-warm-200 space-y-2.5 text-xs">
                            <div class="flex justify-between text-warm-600">
                                <span>Subtotal Harga Buku</span>
                                <span class="font-medium text-warm-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-warm-600">
                                <span>Biaya Layanan Platform</span>
                                <span class="font-medium text-warm-900">Rp {{ number_format($serviceFee, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-warm-900 text-base border-t border-warm-200 pt-3 mt-2">
                                <span>Total Pembayaran</span>
                                <span class="text-brand-700">Rp {{ number_format($total, 0, ',', '.') }}</span>
                            </div>
                            <p class="text-[11px] text-warm-500 pt-1">
                                * Order yang belum dibayar dalam 24 jam akan dibatalkan otomatis dan buku kembali tersedia.
                            </p>
                        </div>

                        {{-- Tombol Pesan --}}
                        @if ($selectedBook->user_id === auth()->id())
                            <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-xs font-medium">
                                ℹ️ Kamu tidak dapat memesan buku milikmu sendiri.
                            </div>
                        @else
                            <form action="{{ route('orders.store') }}" method="POST" class="flex justify-end gap-3 pt-2">
                                @csrf
                                <input type="hidden" name="book_ids[]" value="{{ $selectedBook->id }}">
                                <a href="{{ route('books.show', $selectedBook) }}"
                                   class="px-4 py-2.5 border border-warm-200 text-warm-700 text-sm font-semibold rounded-xl hover:bg-warm-100 transition">
                                    Batal
                                </a>
                                <button type="submit" class="btn-primary px-6 py-2.5 text-sm">
                                    🛒 Buat Pesanan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                <div class="bg-white rounded-2xl border border-warm-200 shadow-xs p-8 text-center space-y-4">
                    <div class="text-5xl">📚</div>
                    <h1 class="font-serif text-xl font-bold text-warm-900">Belum Ada Buku Dipilih</h1>
                    <p class="text-xs text-warm-600 max-w-md mx-auto">
                        Silakan pilih buku yang ingin kamu beli terlebih dahulu dari halaman marketplace BookSoed.
                    </p>
                    <div>
                        <a href="{{ route('books.index') }}" class="btn-primary inline-flex items-center gap-2 text-sm px-5 py-2.5">
                            Jelajahi Marketplace →
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
