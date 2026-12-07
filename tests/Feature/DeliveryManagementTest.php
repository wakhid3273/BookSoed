<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'location' => null]);
    }

    private function makeJekSoed(): User
    {
        return User::factory()->create(['role' => User::ROLE_JEKSOED, 'location' => null]);
    }

    private function makeProcessingOrder(User $buyer, User $seller, string $status = Order::STATUS_PROCESSING, bool $withPaidPayment = true): array
    {
        $category = Category::firstOrCreate(['name' => 'Buku Kuliah']);
        $book = Book::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Algoritma Pemrograman',
            'author' => 'Dosen Unsoed',
            'condition' => 'GOOD',
            'price' => 35000,
            'status' => Book::STATUS_RESERVED,
        ]);

        $order = Order::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'order_date' => now(),
            'status' => $status,
            'subtotal' => 35000,
            'service_fee' => Order::SERVICE_FEE,
            'delivery_fee' => 0,
            'total_amount' => 36000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'price' => 35000,
            'quantity' => 1,
        ]);

        if ($withPaidPayment) {
            Payment::create([
                'order_id' => $order->id,
                'payment_method' => Payment::METHOD_E_WALLET,
                'ewallet_provider' => 'GoPay',
                'amount' => 36000,
                'payment_status' => Payment::STATUS_PAID,
                'transaction_reference' => 'BOOKSOED-TEST-'.$order->id,
                'paid_at' => now(),
            ]);
        }

        return [$order, $book];
    }

    public function test_unrelated_user_is_forbidden_from_all_delivery_endpoints(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $stranger = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($stranger)
            ->get(route('deliveries.create', $order))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->post(route('deliveries.store', $order), [
                'delivery_method' => Delivery::METHOD_CHECKSHOT,
                'pickup_location' => 'FEB',
                'destination' => 'FT',
            ])
            ->assertForbidden();

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'delivery_status' => Delivery::STATUS_ASSIGNED,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ]);

        $this->actingAs($stranger)
            ->get(route('deliveries.show', $order))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->patch(route('deliveries.update-status', $delivery), [
                'delivery_status' => Delivery::STATUS_PICKED_UP,
            ])
            ->assertForbidden();
    }

    public function test_buyer_can_create_delivery_after_ewallet_paid_and_after_cod_pending(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();

        [$ewalletOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PROCESSING, true);
        $this->actingAs($buyer)->post(route('deliveries.store', $ewalletOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $ewalletOrder));

        [$codOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING, false);
        Payment::create([
            'order_id' => $codOrder->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => 36000,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($buyer)->post(route('deliveries.store', $codOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'ASRAMA',
        ])->assertRedirect(route('deliveries.show', $codOrder));

        $this->assertDatabaseCount('deliveries', 2);
    }

    public function test_delivery_creation_rejected_for_unpaid_failed_or_closed_orders(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();

        // 1. Belum ada payment
        [$unpaidOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING, false);
        $this->actingAs($buyer)->post(route('deliveries.store', $unpaidOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('orders.show', $unpaidOrder))
            ->assertSessionHasErrors('order');

        // 2. Payment FAILED
        [$failedOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING, false);
        Payment::create([
            'order_id' => $failedOrder->id,
            'payment_method' => Payment::METHOD_E_WALLET,
            'ewallet_provider' => 'GoPay',
            'amount' => 36000,
            'payment_status' => Payment::STATUS_FAILED,
        ]);
        $this->actingAs($buyer)->post(route('deliveries.store', $failedOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('orders.show', $failedOrder))
            ->assertSessionHasErrors('order');

        // 3. E-wallet masih PENDING
        [$pendingEwalletOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING, false);
        Payment::create([
            'order_id' => $pendingEwalletOrder->id,
            'payment_method' => Payment::METHOD_E_WALLET,
            'ewallet_provider' => 'OVO',
            'amount' => 36000,
            'payment_status' => Payment::STATUS_PENDING,
        ]);
        $this->actingAs($buyer)->post(route('deliveries.store', $pendingEwalletOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('orders.show', $pendingEwalletOrder))
            ->assertSessionHasErrors('order');

        // 4. Order CANCELLED & COMPLETED
        [$cancelledOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_CANCELLED, true);
        $this->actingAs($buyer)->post(route('deliveries.store', $cancelledOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('orders.show', $cancelledOrder))
            ->assertSessionHasErrors('order');

        [$completedOrder] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_COMPLETED, true);
        $this->actingAs($buyer)->post(route('deliveries.store', $completedOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('orders.show', $completedOrder))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_delivery_method_other_than_checkshot_is_rejected(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_COD,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertSessionHasErrors('delivery_method');

        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_duplicate_delivery_for_same_order_is_rejected(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FEB',
        ])->assertRedirect(route('deliveries.show', $order));

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $order));

        $this->assertDatabaseCount('deliveries', 1);
    }

    public function test_checkshot_calculates_same_faculty_and_inter_faculty_fees_deterministically(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();

        [$sameFacultyOrder] = $this->makeProcessingOrder($buyer, $seller);
        $this->actingAs($buyer)->post(route('deliveries.store', $sameFacultyOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FEB',
        ])->assertRedirect(route('deliveries.show', $sameFacultyOrder));

        $sameFacultyOrder->refresh();
        $this->assertEquals(3000, (int) $sameFacultyOrder->delivery_fee);
        $this->assertSame('FMIPA', $sameFacultyOrder->delivery->pickup_location);
        $this->assertSame('checkshot', $sameFacultyOrder->fulfillment_method);
        $this->assertNotNull($sameFacultyOrder->delivery->checkshot_order_id);
        $this->assertSame($sameFacultyOrder->id, $sameFacultyOrder->delivery->order->id);

        // PUSAT -> KEDOKTERAN
        [$kedokteranOrder] = $this->makeProcessingOrder($buyer, $seller);
        $this->actingAs($buyer)->post(route('deliveries.store', $kedokteranOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FK',
        ])->assertRedirect(route('deliveries.show', $kedokteranOrder));
        $this->assertEquals(8000, (int) $kedokteranOrder->fresh()->delivery_fee);

        // PUSAT -> PURBALINGGA
        [$purbalinggaOrder] = $this->makeProcessingOrder($buyer, $seller);
        $this->actingAs($buyer)->post(route('deliveries.store', $purbalinggaOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $purbalinggaOrder));
        $this->assertEquals(30000, (int) $purbalinggaOrder->fresh()->delivery_fee);

        // KEDOKTERAN -> PURBALINGGA
        $fkSeller = User::factory()->create(['role' => User::ROLE_STUDENT, 'location' => 'FK']);
        [$fkToFtOrder] = $this->makeProcessingOrder($buyer, $fkSeller);
        $this->actingAs($buyer)->post(route('deliveries.store', $fkToFtOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $fkToFtOrder));
        $this->assertEquals(35000, (int) $fkToFtOrder->fresh()->delivery_fee);
    }

    public function test_pickup_location_always_uses_seller_location_and_rejects_seller_without_location(): void
    {
        $buyer = $this->makeStudent();
        $seller = User::factory()->create(['role' => User::ROLE_STUDENT, 'location' => 'FK']);
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        // Request mengirim pickup_location berbeda ('FEB'), harus diabaikan dan memakai lokasi seller ('FK')
        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FEB',
        ])->assertRedirect(route('deliveries.show', $order));

        $delivery = $order->delivery()->firstOrFail();
        $this->assertSame('FK', $delivery->pickup_location);
        $this->assertSame('FEB', $delivery->destination);

        // Seller tanpa lokasi ditolak
        $noLocSeller = User::factory()->create(['role' => User::ROLE_STUDENT, 'location' => null]);
        [$noLocOrder] = $this->makeProcessingOrder($buyer, $noLocSeller);

        $this->actingAs($buyer)->get(route('deliveries.create', $noLocOrder))
            ->assertRedirect(route('orders.show', $noLocOrder))
            ->assertSessionHasErrors('order');

        $this->actingAs($buyer)->post(route('deliveries.store', $noLocOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FEB',
        ])->assertRedirect(route('orders.show', $noLocOrder))
            ->assertSessionHasErrors('order');
    }

    public function test_status_transitions_must_move_forward_without_skipping_steps(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $jeksoed = $this->makeJekSoed();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FT',
        ]);

        $delivery = $order->delivery()->firstOrFail();

        // Reject unreasonable jump: assigned -> completed
        $this->actingAs($jeksoed)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_COMPLETED,
        ])->assertSessionHasErrors('delivery_status');
        $this->assertSame(Delivery::STATUS_ASSIGNED, $delivery->fresh()->delivery_status);

        // Step forward properly via JekSoed
        $this->actingAs($jeksoed)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);

        // Reject backwards transition: picked_up -> assigned
        $this->actingAs($jeksoed)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_ASSIGNED,
        ])->assertSessionHasErrors('delivery_status');
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);
    }

    public function test_jeksoed_panel_advances_status_to_delivered_and_buyer_confirms_completed(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $jeksoed = $this->makeJekSoed();
        [$order, $book] = $this->makeProcessingOrder($buyer, $seller);

        // Student cannot open /jeksoed
        $this->actingAs($buyer)->get(route('jeksoed.index'))->assertForbidden();
        $this->actingAs($seller)->get(route('jeksoed.index'))->assertForbidden();

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FT',
        ]);
        $delivery = $order->delivery()->firstOrFail();

        // Seller & buyer cannot update intermediate status
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertForbidden();
        $this->actingAs($buyer)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertForbidden();

        // JekSoed can view panel and advance step-by-step until delivered
        $this->actingAs($jeksoed)->get(route('jeksoed.index'))->assertOk();
        $this->actingAs($jeksoed)->get(route('jeksoed.deliveries.show', $delivery))->assertOk();

        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);

        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_ON_DELIVERY, $delivery->fresh()->delivery_status);

        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_DELIVERED, $delivery->fresh()->delivery_status);

        // JekSoed stops at delivered (advance again is rejected)
        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasErrors('delivery_status');

        // Buyer confirms order received (delivered -> completed)
        $this->actingAs($buyer)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_COMPLETED,
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(Delivery::STATUS_COMPLETED, $delivery->fresh()->delivery_status);
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(Book::STATUS_SOLD, $book->fresh()->status);
    }

    public function test_admin_can_view_and_update_delivery(): void
    {
        $admin = $this->makeAdmin();
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'delivery_status' => Delivery::STATUS_ASSIGNED,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ]);

        $this->actingAs($admin)->get(route('deliveries.show', $order))->assertOk();
        $this->actingAs($admin)->get(route('jeksoed.index'))->assertOk();
        $this->actingAs($admin)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertSessionHasNoErrors();

        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);
    }

    public function test_jeksoed_cannot_advance_delivery_past_assigned_while_order_is_pending_but_can_when_processing(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $jeksoed = $this->makeJekSoed();
        [$order] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING, false);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => Payment::METHOD_COD,
            'amount' => 36000,
            'payment_status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $order));

        $delivery = $order->delivery()->firstOrFail();

        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasErrors('order');
        $this->assertSame(Delivery::STATUS_ASSIGNED, $delivery->fresh()->delivery_status);

        $order->markProcessing();

        $this->actingAs($jeksoed)->post(route('jeksoed.deliveries.advance', $delivery))
            ->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);
    }
}
