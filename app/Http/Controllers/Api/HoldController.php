<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hold;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HoldController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validate the input
        $request->validate([
            'product_id' => 'required|integer',
            'qty'        => 'required|integer|min:1',
        ]);

        try {
            // 2. Start the Transaction (The "Safety Bubble")
            $result = DB::transaction(function () use ($request) {

                // A. LOCK the product row. 
                // No one else can read/write this specific row until we finish.
                $product = Product::where('id', $request->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                // B. Check Stock safely
                if ($product->stock < $request->qty) {
                    // Throw an exception to cancel the transaction
                    throw new \Exception('Out of stock');
                }

                // C. Create the Hold (The Reservation)
                $hold = Hold::create([
                    'id'         => Str::uuid(), // Generate a secure random ID
                    'product_id' => $product->id,
                    'qty'        => $request->qty,
                    'expires_at' => now()->addMinutes(2), // Hold lasts 2 minutes
                    'token'      => Str::random(32),      // Extra security token if needed
                ]);

                $product->decrement('stock', $request->qty);

                Cache::forget('product_stock_' . $product->id);

                return $hold;
            });

            // 3. Success Response
            return response()->json([
                'hold_id'    => $result->id,
                'expires_at' => $result->expires_at,
                'message'    => 'Stock reserved successfully'
            ], 201);
        } catch (\Exception $e) {
            // 4. Failure Response (Stock was too low)
            return response()->json([
                'error' => 'Product is out of stock or invalid'
            ], 409); // 409 Conflict is the standard code for resource conflicts
        }
    }
}
