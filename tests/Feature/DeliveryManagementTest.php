<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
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
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function makeProcessingOrder(User $buyer, User $seller, string $status = Order::STATUS_PROCESSING): array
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

    public function test_delivery_cannot_be_created_for_non_processing_order(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller, Order::STATUS_PENDING);

        $response = $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ]);

        $response->assertSessionHasErrors('order');
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_duplicate_delivery_for_same_order_is_rejected(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_COD,
            'pickup_location' => 'FEB',
            'destination' => 'FEB',
        ])->assertRedirect(route('deliveries.show', $order));

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertSessionHasErrors('order');

        $this->assertDatabaseCount('deliveries', 1);
    }

    public function test_checkshot_calculates_same_faculty_and_inter_faculty_fees_deterministically(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();

        [$sameFacultyOrder] = $this->makeProcessingOrder($buyer, $seller);
        $this->actingAs($buyer)->post(route('deliveries.store', $sameFacultyOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FEB',
        ])->assertRedirect(route('deliveries.show', $sameFacultyOrder));

        $sameFacultyOrder->refresh();
        $this->assertEquals(config('checkshot.base_fee'), (int) $sameFacultyOrder->delivery_fee);
        $this->assertSame('checkshot', $sameFacultyOrder->fulfillment_method);
        $this->assertNotNull($sameFacultyOrder->delivery->checkshot_order_id);
        $this->assertSame($sameFacultyOrder->id, $sameFacultyOrder->delivery->order->id);

        [$interFacultyOrder] = $this->makeProcessingOrder($buyer, $seller);
        $this->actingAs($buyer)->post(route('deliveries.store', $interFacultyOrder), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ])->assertRedirect(route('deliveries.show', $interFacultyOrder));

        $interFacultyOrder->refresh();
        $this->assertEquals(config('checkshot.inter_faculty_fee'), (int) $interFacultyOrder->delivery_fee);
    }

    public function test_status_transitions_must_move_forward_without_skipping_steps(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ]);

        $delivery = $order->delivery()->firstOrFail();

        // Reject unreasonable jump: assigned -> completed
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_COMPLETED,
        ])->assertSessionHasErrors('delivery_status');
        $this->assertSame(Delivery::STATUS_ASSIGNED, $delivery->fresh()->delivery_status);

        // Step forward properly
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertSessionHasNoErrors();
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);

        // Reject backwards transition: picked_up -> assigned
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_ASSIGNED,
        ])->assertSessionHasErrors('delivery_status');
        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);
    }

    public function test_buyer_cannot_update_intermediate_status_but_can_confirm_delivered_to_completed(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        [$order, $book] = $this->makeProcessingOrder($buyer, $seller);

        $this->actingAs($buyer)->post(route('deliveries.store', $order), [
            'delivery_method' => Delivery::METHOD_CHECKSHOT,
            'pickup_location' => 'FEB',
            'destination' => 'FT',
        ]);
        $delivery = $order->delivery()->firstOrFail();

        // Buyer cannot advance intermediate status
        $this->actingAs($buyer)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertForbidden();

        // Seller advances to delivered
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_ON_DELIVERY,
        ])->assertSessionHasNoErrors();
        $this->actingAs($seller)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_DELIVERED,
        ])->assertSessionHasNoErrors();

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
        $this->actingAs($admin)->patch(route('deliveries.update-status', $delivery), [
            'delivery_status' => Delivery::STATUS_PICKED_UP,
        ])->assertSessionHasNoErrors();

        $this->assertSame(Delivery::STATUS_PICKED_UP, $delivery->fresh()->delivery_status);
    }
}
