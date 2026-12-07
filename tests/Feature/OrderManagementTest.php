<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private function category(): Category
    {
        return Category::firstOrCreate(['name' => 'Buku Kuliah']);
    }

    private function makeUser(): User
    {
        return User::factory()->create(['role' => 'student']);
    }

    private function makeBook(User $seller, array $overrides = []): Book
    {
        return Book::create(array_merge([
            'user_id' => $seller->id,
            'category_id' => $this->category()->id,
            'title' => 'Buku Test '.rand(1, 9999),
            'author' => 'Penulis',
            'condition' => 'GOOD',
            'price' => 20000,
            'status' => 'AVAILABLE',
        ], $overrides));
    }

    private function placeOrder(User $buyer, array $bookIds): TestResponse
    {
        return $this->actingAs($buyer)->post(route('orders.store'), [
            'book_ids' => $bookIds,
        ]);
    }

    // 1. Buyer dapat membuat Order dari Book AVAILABLE
    public function test_buyer_can_create_order_from_available_book(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['price' => 20000]);

        $response = $this->placeOrder($buyer, [$book->id]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
        $this->assertDatabaseHas('order_items', ['book_id' => $book->id, 'price' => 20000]);
    }

    // 2. Buyer tidak dapat membeli Book miliknya sendiri
    public function test_buyer_cannot_order_own_book(): void
    {
        $user = $this->makeUser();
        $book = $this->makeBook($user);

        $response = $this->placeOrder($user, [$book->id]);

        $response->assertSessionHasErrors('order');
        $this->assertDatabaseCount('orders', 0);
    }

    // 3. Book RESERVED tidak dapat dipesan lagi
    public function test_reserved_book_cannot_be_ordered(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['status' => 'RESERVED']);

        $response = $this->placeOrder($buyer, [$book->id]);

        $response->assertSessionHasErrors('order');
        $this->assertDatabaseCount('orders', 0);
    }

    // 4. Book SOLD tidak dapat dipesan
    public function test_sold_book_cannot_be_ordered(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['status' => 'SOLD']);

        $response = $this->placeOrder($buyer, [$book->id]);

        $response->assertSessionHasErrors('order');
        $this->assertDatabaseCount('orders', 0);
    }

    // 5. Order hanya boleh memiliki satu seller
    public function test_order_cannot_contain_books_from_multiple_sellers(): void
    {
        $buyer = $this->makeUser();
        $seller1 = $this->makeUser();
        $seller2 = $this->makeUser();
        $book1 = $this->makeBook($seller1);
        $book2 = $this->makeBook($seller2);

        $response = $this->placeOrder($buyer, [$book1->id, $book2->id]);

        $response->assertSessionHasErrors('order');
        $this->assertDatabaseCount('orders', 0);
    }

    // 6. OrderItem menyimpan harga transaksi (snapshot)
    public function test_order_item_stores_price_at_time_of_transaction(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['price' => 45000]);

        $this->placeOrder($buyer, [$book->id]);

        $item = OrderItem::first();
        $this->assertEquals('45000.00', $item->price);

        // Ubah harga book setelah transaksi
        $book->update(['price' => 99999]);

        // Harga di OrderItem tidak berubah
        $this->assertEquals('45000.00', $item->fresh()->price);
    }

    // 7. Subtotal dihitung dengan benar
    public function test_subtotal_is_correctly_calculated(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book1 = $this->makeBook($seller, ['price' => 20000]);
        $book2 = $this->makeBook($seller, ['price' => 15000]);

        $this->placeOrder($buyer, [$book1->id, $book2->id]);

        $order = Order::first();
        $this->assertEquals('35000.00', $order->subtotal);
    }

    // 8. Service fee dihitung dengan benar (Rp1.000)
    public function test_service_fee_is_correctly_applied(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['price' => 20000]);

        $this->placeOrder($buyer, [$book->id]);

        $order = Order::first();
        $this->assertEquals(Order::SERVICE_FEE, (int) $order->service_fee);
    }

    // 9. Total amount = subtotal + service_fee
    public function test_total_amount_equals_subtotal_plus_service_fee(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller, ['price' => 20000]);

        $this->placeOrder($buyer, [$book->id]);

        $order = Order::first();
        $expected = (float) $order->subtotal + (float) $order->service_fee;
        $this->assertEquals(number_format($expected, 2, '.', ''), $order->total_amount);
    }

    // 10. Book berubah menjadi RESERVED setelah Order dibuat
    public function test_book_becomes_reserved_after_order(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);

        $this->assertEquals('RESERVED', $book->fresh()->status);
    }

    // 11. Buyer tidak dapat melihat Order buyer lain
    public function test_buyer_cannot_view_other_buyers_order(): void
    {
        $buyer1 = $this->makeUser();
        $buyer2 = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer1, [$book->id]);
        $order = Order::first();

        $response = $this->actingAs($buyer2)->get(route('orders.show', $order));
        $response->assertStatus(403);
    }

    // 12. Seller tidak dapat melihat Order seller lain
    public function test_seller_cannot_view_other_sellers_order(): void
    {
        $buyer = $this->makeUser();
        $seller1 = $this->makeUser();
        $seller2 = $this->makeUser();
        $book = $this->makeBook($seller1);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $response = $this->actingAs($seller2)->get(route('seller.orders.show', $order));
        $response->assertStatus(403);
    }

    // 13. Order PENDING dapat dibatalkan oleh buyer
    public function test_buyer_can_cancel_pending_order(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $response = $this->actingAs($buyer)->post(route('orders.cancel', $order));

        $response->assertRedirect(route('orders.index'));
        $this->assertEquals('CANCELLED', $order->fresh()->status);
    }

    // 14. Saat Order dibatalkan, Book kembali AVAILABLE
    public function test_book_returns_to_available_when_order_cancelled(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $this->actingAs($buyer)->post(route('orders.cancel', $order));

        $this->assertEquals('AVAILABLE', $book->fresh()->status);
    }

    // 15. Error dalam transaksi tidak meninggalkan Order setengah jadi
    public function test_failed_validation_leaves_no_partial_order(): void
    {
        $user = $this->makeUser();
        // Pesan buku milik sendiri → harus gagal
        $book = $this->makeBook($user);

        $this->placeOrder($user, [$book->id]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        // Book tidak berubah menjadi RESERVED
        $this->assertEquals('AVAILABLE', $book->fresh()->status);
    }

    // 16. Seller dapat melihat order miliknya di seller index
    public function test_seller_can_view_own_incoming_orders(): void
    {
        $buyer = $this->makeUser();
        $seller1 = $this->makeUser();
        $seller2 = $this->makeUser();

        $book1 = $this->makeBook($seller1, ['title' => 'Buku Seller 1']);
        $book2 = $this->makeBook($seller2, ['title' => 'Buku Seller 2']);

        $this->placeOrder($buyer, [$book1->id]);
        $this->placeOrder($buyer, [$book2->id]);

        $response = $this->actingAs($seller1)->get(route('seller.orders.index'));

        $response->assertOk();
        $response->assertSee('Buku Seller 1');
        $response->assertDontSee('Buku Seller 2');
    }

    // 17. Seller dapat memproses order PENDING COD menjadi PROCESSING
    public function test_seller_can_process_pending_order(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($seller)->post(route('seller.orders.process', $order));

        $response->assertRedirect(route('seller.orders.show', $order));
        $this->assertEquals(Order::STATUS_PROCESSING, $order->fresh()->status);
    }

    // 18. Seller tidak dapat memproses order yang sudah PROCESSING, COMPLETED, atau CANCELLED
    public function test_seller_cannot_process_non_pending_order(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();
        $order->update(['status' => 'PROCESSING']);

        $response = $this->actingAs($seller)->post(route('seller.orders.process', $order));
        $response->assertStatus(403);
    }

    // 19. Seller tidak dapat memproses order tanpa pembayaran atau E-Wallet belum dibayar
    public function test_seller_cannot_process_order_without_payment_or_unpaid_ewallet(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        // Tanpa payment
        $this->actingAs($seller)->post(route('seller.orders.process', $order))
            ->assertStatus(403);

        // Dengan E-Wallet PENDING
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_E_WALLET,
            'ewallet_provider' => 'GoPay',
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($seller)->post(route('seller.orders.process', $order))
            ->assertStatus(403);
    }

    // 20. Halaman orders.create menampilkan ringkasan buku, seller, dan total
    public function test_buyer_can_view_order_create_page_with_selected_book(): void
    {
        $buyer = $this->makeUser();
        $seller = User::factory()->create(['name' => 'Penjual Unsoed', 'role' => 'student']);
        $book = $this->makeBook($seller, ['title' => 'Buku Pilihan', 'price' => 30000]);

        $response = $this->actingAs($buyer)->get(route('orders.create', ['book_id' => $book->id]));

        $response->assertOk();
        $response->assertSee('Buku Pilihan');
        $response->assertSee('Penjual Unsoed');
        $response->assertSee('31.000');
    }

    // 21. Order::markCompleted menandai order COMPLETED, completed_at terisi, dan buku SOLD
    public function test_order_mark_completed_marks_books_as_sold(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();
        $order->markProcessing();
        $order->markCompleted();

        $order->refresh();
        $this->assertEquals(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertEquals(Book::STATUS_SOLD, $book->fresh()->status);
    }

    // 22. Command orders:cancel-expired membatalkan order PENDING > 24 jam dan mengembalikan buku
    public function test_expired_pending_orders_are_cancelled_automatically(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $expiredBook = $this->makeBook($seller, ['title' => 'Buku Expired']);
        $freshBook = $this->makeBook($seller, ['title' => 'Buku Baru']);

        $this->placeOrder($buyer, [$expiredBook->id]);
        $expiredOrder = Order::latest('id')->first();
        Order::where('id', $expiredOrder->id)->update(['created_at' => now()->subHours(25)]);

        $this->placeOrder($buyer, [$freshBook->id]);
        $freshOrder = Order::latest('id')->first();

        $this->artisan('orders:cancel-expired')->assertExitCode(0);

        $this->assertEquals(Order::STATUS_CANCELLED, $expiredOrder->fresh()->status);
        $this->assertEquals(Book::STATUS_AVAILABLE, $expiredBook->fresh()->status);

        $this->assertEquals(Order::STATUS_PENDING, $freshOrder->fresh()->status);
        $this->assertEquals(Book::STATUS_RESERVED, $freshBook->fresh()->status);
    }

    // 23. Seller dapat mengonfirmasi pembayaran COD sudah diterima
    public function test_seller_can_confirm_cod_payment_received(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $order->markProcessing();

        $response = $this->actingAs($seller)->post(route('seller.orders.confirm-cod', $order));

        $response->assertRedirect(route('seller.orders.show', $order));
        $payment->refresh();
        $this->assertEquals(Payment::STATUS_PAID, $payment->payment_status);
        $this->assertNotNull($payment->paid_at);
        $this->assertStringStartsWith('COD-', $payment->transaction_reference);
    }

    // 24. Detail Order menyediakan akses ke pengaturan pengiriman setelah pembayaran dibuat
    public function test_buyer_can_access_delivery_setup_from_order_detail(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($buyer)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee(route('deliveries.create', $order));
        $response->assertSee('Atur Pengiriman '.config('checkshot.service_name'));
    }

    // 25. Order tanpa pembayaran tidak menampilkan tombol pengaturan pengiriman
    public function test_pending_order_does_not_show_delivery_setup_button(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $response = $this->actingAs($buyer)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertDontSee(route('deliveries.create', $order));
        $response->assertSee('Lakukan pembayaran terlebih dahulu untuk mengatur pengiriman.');
    }

    // 26. Detail Order menyediakan akses tracking setelah pengiriman dibuat
    public function test_buyer_can_access_delivery_tracking_from_order_detail(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_E_WALLET,
            'ewallet_provider' => 'GoPay',
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PAID,
            'transaction_reference' => 'BOOKSOED-ORDER-TRACK',
            'paid_at' => now(),
        ]);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => 'checkshot',
            'pickup_location' => 'FEB',
            'destination' => 'ASRAMA',
        ])->assertRedirect(route('deliveries.show', $order));

        $response = $this->actingAs($buyer)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee(route('deliveries.show', $order));
        $response->assertSee('Lacak Pengiriman '.config('checkshot.service_name'));
    }

    // 27. Akses deliveries.create untuk order belum dibayar diarahkan ke orders.show dengan error 'order'
    public function test_accessing_delivery_setup_for_pending_order_redirects_with_error(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();

        $response = $this->actingAs($buyer)->get(route('deliveries.create', $order));

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHasErrors('order');

        $followResponse = $this->actingAs($buyer)
            ->followingRedirects()
            ->get(route('deliveries.create', $order));

        $followResponse->assertOk();
        $followResponse->assertSee('Lakukan pembayaran terlebih dahulu untuk mengatur pengiriman.');
    }

    // 28. Detail order sisi penjual menampilkan kartu pengiriman dan tombol sesuai status
    public function test_seller_order_detail_shows_delivery_card_and_status_actions(): void
    {
        $buyer = $this->makeUser();
        $seller = $this->makeUser();
        $book = $this->makeBook($seller);

        $this->placeOrder($buyer, [$book->id]);
        $order = Order::first();
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => $order->total_amount,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($seller)->get(route('seller.orders.show', $order))
            ->assertOk()
            ->assertSee('Pembeli belum mengatur pengiriman '.config('checkshot.service_name').'.');

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => 'checkshot',
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $order));

        $this->actingAs($seller)->get(route('seller.orders.show', $order))
            ->assertOk()
            ->assertSee('Proses pesanan terlebih dahulu agar driver '.config('checkshot.service_name').' dapat mengambil buku.')
            ->assertDontSee(route('deliveries.update-status', $order->delivery))
            ->assertSee(route('deliveries.show', $order));

        $order->markProcessing();

        $this->actingAs($seller)->get(route('seller.orders.show', $order))
            ->assertOk()
            ->assertSee('Menunggu driver '.config('checkshot.service_name').' mengambil buku.')
            ->assertDontSee(route('deliveries.update-status', $order->delivery))
            ->assertSee(route('deliveries.show', $order));
    }
}
