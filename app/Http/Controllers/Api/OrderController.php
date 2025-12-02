<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hold;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'hold_id' => 'required|string|exists:holds,id',
        ]);

        return DB::transaction(function () use ($request) {
            // 1. Find the Hold and Lock it (to prevent double usage)
            $hold = Hold::where('id', $request->hold_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Check Expiry
            if ($hold->expires_at < now()) {
                return response()->json(['error' => 'Hold expired'], 400);
            }

            // 3. Check if already used (Order table has a unique constraint, but logic checks are good)
            // Note: The database unique index on orders.hold_id is the real guard here.
            if (Order::where('hold_id', $hold->id)->exists()) {
                return response()->json(['error' => 'Hold already used'], 409);
            }

            // 4. Create Order (Status: Pending)
            $order = Order::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'hold_id' => $hold->id,
                'status' => 'pending',
            ]);

            return response()->json([
                'order_id' => $order->id,
                'status' => 'pending',
                'message' => 'Order created, proceed to payment'
            ], 201);
        });
    }
    // webhook , getting data from payment provider 
    public function webhook(Request $request)
    {
        // Simulate payload from a provider like Stripe
        // { "payload": { "order_id": "...", "status": "success/failed" }, "idempotency_key": "tx_123" }

        $request->validate([
            'payload.order_id' => 'required|exists:orders,id',
            'payload.status'   => 'required|in:success,failed',
            'idempotency_key'  => 'required|string',
        ]);

        $orderId = $request->input('payload.order_id');
        $status = $request->input('payload.status');
        $txId = $request->input('idempotency_key');

        return DB::transaction(function () use ($orderId, $status, $txId) {
            // 1. IDEMPOTENCY CHECK
            // If we already processed this transaction ID, return success immediately.
            $existing = Order::where('transaction_id', $txId)->first();
            if ($existing) {
                return response()->json(['message' => 'Already processed']);
            }

            // 2. Find Order & Load Product (to restock if failed)
            $order = Order::where('id', $orderId)->lockForUpdate()->firstOrFail();

            // If order is already finalized by a DIFFERENT transaction, stop.
            if ($order->status !== 'pending') {
                return response()->json(['message' => 'Order already finalized']);
            }

            if ($status === 'success') {
                // 3. HAPPY PATH: Mark paid
                $order->update([
                    'status' => 'paid',
                    'transaction_id' => $txId
                ]);

                // Optional: Delete the hold row now that it's a paid order? 
                // Or keep it for history. The PDF doesn't specify, keeping it is safer.

            } else {
                // 4. FAILURE PATH: Cancel and Restock
                $order->update([
                    'status' => 'cancelled',
                    'transaction_id' => $txId
                ]);

                // We must release the stock back!
                $hold = Hold::find($order->hold_id);
                // (Using DB::statement or model increment to be safe)
                DB::table('products')->where('id', $hold->product_id)->increment('stock', $hold->qty);
            }

            return response()->json(['status' => 'processed']);
        });
    }
}
