<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Delivery model — dikelola oleh tim SCM.
 */
class Delivery extends Model
{
    public const METHOD_COD = 'cod';

    public const METHOD_CHECKSHOT = 'checkshot';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_PICKED_UP = 'picked_up';

    public const STATUS_ON_DELIVERY = 'on_delivery';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_COMPLETED = 'completed';

    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'delivery_method',
        'delivery_status',
        'pickup_location',
        'destination',
        'checkshot_order_id',
        'driver_name',
        'driver_phone',
    ];

    /**
     * Daftar status pengiriman berurutan beserta label tampilan.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_PROCESSING => 'Diproses',
            self::STATUS_ASSIGNED => 'Kurir Ditugaskan',
            self::STATUS_PICKED_UP => 'Sudah Diambil',
            self::STATUS_ON_DELIVERY => 'Dalam Pengiriman',
            self::STATUS_DELIVERED => 'Terkirim',
            self::STATUS_COMPLETED => 'Selesai',
        ];
    }

    /**
     * Daftar transisi status yang valid (maju bertahap sesuai metode pengiriman).
     *
     * @return list<string>
     */
    public function allowedNextStatuses(): array
    {
        if ($this->delivery_method === self::METHOD_CHECKSHOT) {
            return match ($this->delivery_status) {
                self::STATUS_PENDING => [self::STATUS_PROCESSING, self::STATUS_ASSIGNED],
                self::STATUS_PROCESSING => [self::STATUS_ASSIGNED],
                self::STATUS_ASSIGNED => [self::STATUS_PICKED_UP],
                self::STATUS_PICKED_UP => [self::STATUS_ON_DELIVERY],
                self::STATUS_ON_DELIVERY => [self::STATUS_DELIVERED],
                self::STATUS_DELIVERED => [self::STATUS_COMPLETED],
                default => [],
            };
        }

        return match ($this->delivery_status) {
            self::STATUS_PENDING => [self::STATUS_PROCESSING, self::STATUS_DELIVERED],
            self::STATUS_PROCESSING => [self::STATUS_DELIVERED],
            self::STATUS_DELIVERED => [self::STATUS_COMPLETED],
            default => [],
        };
    }

    /**
     * Cek apakah transisi ke status baru diperbolehkan.
     */
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, $this->allowedNextStatuses(), true);
    }

    /**
     * Label tampilan metode pengiriman untuk user.
     */
    public function methodLabel(): string
    {
        return match ($this->delivery_method) {
            self::METHOD_CHECKSHOT => config('checkshot.service_name', 'JekSoed'),
            self::METHOD_COD => 'COD (Bayar di Tempat)',
            default => strtoupper((string) $this->delivery_method),
        };
    }

    /**
     * Label tampilan lokasi kampus dari kode config.
     */
    public static function locationLabel(string $code): string
    {
        return config("checkshot.faculties.{$code}", $code);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
