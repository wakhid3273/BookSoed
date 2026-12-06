<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT]);
    }

    private function makeBook(User $seller): Book
    {
        $category = Category::firstOrCreate(['name' => 'Novel']);

        return Book::create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Bumi Manusia',
            'author' => 'Pramoedya',
            'condition' => 'LIKE_NEW',
            'price' => 50000,
            'status' => Book::STATUS_AVAILABLE,
        ]);
    }

    private function makeOrder(User $buyer, User $seller, Book $book, string $status): Order
    {
        $order = Order::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'order_date' => now(),
            'status' => $status,
            'subtotal' => $book->price,
            'service_fee' => Order::SERVICE_FEE,
            'delivery_fee' => 0,
            'total_amount' => $book->price + Order::SERVICE_FEE,
            'completed_at' => $status === Order::STATUS_COMPLETED ? now() : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'price' => $book->price,
            'quantity' => 1,
        ]);

        return $order;
    }

    public function test_user_can_toggle_wishlist_and_view_wishlist_page(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $book = $this->makeBook($seller);

        $this->actingAs($buyer)
            ->post(route('crm.wishlist.toggle', $book))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $buyer->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($buyer)
            ->get(route('crm.wishlist'))
            ->assertOk()
            ->assertSee($book->title);

        $this->actingAs($buyer)
            ->post(route('crm.wishlist.toggle', $book))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $buyer->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_buyer_can_submit_review_only_once_for_completed_order(): void
    {
        $buyer = $this->makeStudent();
        $seller = $this->makeStudent();
        $book = $this->makeBook($seller);
        $order = $this->makeOrder($buyer, $seller, $book, Order::STATUS_COMPLETED);

        $this->actingAs($buyer)
            ->get(route('crm.review.create', $order))
            ->assertOk()
            ->assertSee($book->title);

        $this->actingAs($buyer)
            ->post(route('crm.review.store', $order), [
                'rating' => 5,
                'comment' => 'Buku sangat mulus dan pengiriman cepat!',
            ])
            ->assertRedirect(route('crm.dashboard'));

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'rating' => 5,
        ]);

        // Second review on same order must be rejected
        $this->actingAs($buyer)
            ->get(route('crm.review.create', $order))
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('crm.review.store', $order), [
                'rating' => 1,
                'comment' => 'Duplikat',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_review_is_forbidden_for_non_completed_order_or_other_buyer(): void
    {
        $buyer = $this->makeStudent();
        $otherUser = $this->makeStudent();
        $seller = $this->makeStudent();
        $book = $this->makeBook($seller);

        $processingOrder = $this->makeOrder($buyer, $seller, $book, Order::STATUS_PROCESSING);

        $this->actingAs($buyer)
            ->get(route('crm.review.create', $processingOrder))
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('crm.review.store', $processingOrder), [
                'rating' => 4,
            ])
            ->assertForbidden();

        $completedOrder = $this->makeOrder($buyer, $seller, $book, Order::STATUS_COMPLETED);

        $this->actingAs($otherUser)
            ->post(route('crm.review.store', $completedOrder), [
                'rating' => 4,
            ])
            ->assertForbidden();
    }

    public function test_crm_dashboard_displays_completed_counts_and_seller_average_rating(): void
    {
        $buyer1 = $this->makeStudent();
        $buyer2 = $this->makeStudent();
        $seller = $this->makeStudent();
        $book1 = $this->makeBook($seller);
        $book2 = $this->makeBook($seller);

        $order1 = $this->makeOrder($buyer1, $seller, $book1, Order::STATUS_COMPLETED);
        $order2 = $this->makeOrder($buyer2, $seller, $book2, Order::STATUS_COMPLETED);

        Review::create([
            'order_id' => $order1->id,
            'buyer_id' => $buyer1->id,
            'seller_id' => $seller->id,
            'rating' => 5,
            'comment' => 'Bagus',
        ]);
        Review::create([
            'order_id' => $order2->id,
            'buyer_id' => $buyer2->id,
            'seller_id' => $seller->id,
            'rating' => 4,
            'comment' => 'Mantap',
        ]);

        $this->assertSame(4.5, $seller->averageRating());
        $this->assertSame(2, $seller->reviewsCount());

        $this->actingAs($seller)
            ->get(route('crm.dashboard'))
            ->assertOk()
            ->assertSee('4.5')
            ->assertSee('2 ulasan');
    }
}
