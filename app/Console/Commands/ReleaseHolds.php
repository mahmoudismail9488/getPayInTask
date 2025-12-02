<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Hold;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ReleaseHolds extends Command
{
    protected $signature = 'holds:release';
    protected $description = 'Release expired holds and return stock';

    public function handle()
    {
        // Find holds that expired AND don't have a completed order
        // (If an order exists, the hold is "used", even if order is pending payment)

        DB::transaction(function () {
            // 1. Find expired holds that are NOT in the orders table
            $expiredHolds = Hold::where('expires_at', '<', now())
                ->whereDoesntHave('order') // Ensure we don't kill a hold that is being paid for
                ->lockForUpdate()
                ->get();

            foreach ($expiredHolds as $hold) {
                // 2. Add stock back
                Product::where('id', $hold->product_id)->increment('stock', $hold->qty);

                // 3. Clear Cache so users see the stock is back!
                Cache::forget('product_stock_' . $hold->product_id);

                // 4. Delete the hold
                $hold->delete();

                $this->info("Released hold {$hold->id}");
            }
        });
    }
}
