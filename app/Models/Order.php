<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    /**
     * Platform service fee (flat), dipisahkan dari delivery fee.
     */
    public const SERVICE_FEE = 1000;

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_PROCESSING = 'PROCESSING';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'order_date',
        'status',
        'subtotal',
        'service_fee',
        'delivery_fee',
        'total_amount',
        'fulfillment_method',
        'completed_at',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'completed_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Status order yang valid.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_PROCESSING => 'Diproses',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    /**
     * Tandai order sedang diproses oleh seller.
     */
    public function markProcessing(): void
    {
        DB::transaction(function (): void {
            $this->update([
                'status' => self::STATUS_PROCESSING,
            ]);
        });
    }

    /**
     * Selesaikan order: set status COMPLETED, completed_at, dan ubah semua buku di order menjadi SOLD.
     */
    public function markCompleted(): void
    {
        DB::transaction(function (): void {
            $this->loadMissing('items.book');

            foreach ($this->items as $item) {
                if ($item->book) {
                    $item->book->update(['status' => Book::STATUS_SOLD]);
                }
            }

            $this->update([
                'status' => self::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);
        });
    }

    /**
     * Batalkan order: set status CANCELLED dan kembalikan buku RESERVED menjadi AVAILABLE.
     */
    public function markCancelled(): void
    {
        DB::transaction(function (): void {
            $this->loadMissing('items.book');

            foreach ($this->items as $item) {
                if ($item->book && $item->book->status === Book::STATUS_RESERVED) {
                    $item->book->update(['status' => Book::STATUS_AVAILABLE]);
                }
            }

            $this->update([
                'status' => self::STATUS_CANCELLED,
            ]);
        });
    }

    /**
     * Get the buyer for this order.
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    /**
     * Get the seller for this order.
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Get the order items for this order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Alias relasi items untuk kompatibilitas.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Get the payment associated with this order.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    /**
     * Get the delivery associated with this order.
     */
    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class, 'order_id');
    }

    /**
     * Get the review associated with this order.
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'order_id');
    }
}
