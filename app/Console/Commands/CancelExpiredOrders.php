<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:cancel-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Batalkan order PENDING yang belum dibayar dalam 24 jam dan kembalikan buku ke AVAILABLE';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subHours(24);

        $expiredOrders = Order::with('items.book')
            ->where('status', Order::STATUS_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->whereDoesntHave('payment', function ($query): void {
                $query->where('payment_status', Payment::STATUS_PAID);
            })
            ->get();

        $cancelledCount = 0;

        foreach ($expiredOrders as $order) {
            $order->markCancelled();
            $cancelledCount++;
        }

        $this->info("Berhasil membatalkan {$cancelledCount} order kedaluwarsa.");

        return self::SUCCESS;
    }
}
