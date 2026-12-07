<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'AVAILABLE';

    public const STATUS_RESERVED = 'RESERVED';

    public const STATUS_SOLD = 'SOLD';

    public const STATUS_TAKEN_DOWN = 'TAKEN_DOWN';

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'author',
        'isbn',
        'condition',
        'price',
        'photo_path',
        'description',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    /**
     * Daftar kondisi buku yang valid.
     *
     * @return array<string, string>
     */
    public static function conditions(): array
    {
        return [
            'NEW' => 'Baru',
            'LIKE_NEW' => 'Seperti Baru',
            'GOOD' => 'Baik',
            'FAIR' => 'Cukup',
            'POOR' => 'Kurang',
        ];
    }

    /**
     * Daftar status listing yang valid.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_AVAILABLE => 'Tersedia',
            self::STATUS_RESERVED => 'Dipesan',
            self::STATUS_SOLD => 'Terjual',
            self::STATUS_TAKEN_DOWN => 'Di-takedown',
        ];
    }

    /**
     * Get the seller (user) who owns this book listing.
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the category of this book.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the order items where this book is listed.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'book_id');
    }
}
