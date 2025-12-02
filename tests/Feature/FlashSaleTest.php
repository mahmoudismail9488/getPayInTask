<?php

namespace Tests\Feature;

use App\Models\Hold;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlashSaleTest extends TestCase
{
    use RefreshDatabase; // Resets DB after every test

    // Requirement: "Seed one product with price and finite stock" [cite: 10]
    public function test_can_create_hold_and_reduce_stock()
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/holds', [
            'product_id' => $product->id,
            'qty' => 2
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['hold_id', 'expires_at']);

        // Assert stock reduced immediately [cite: 16]
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);
    }

    // Requirement: "Expired holds must auto-release availability" [cite: 17]
    public function test_expired_hold_releases_stock()
    {
        $product = Product::factory()->create(['stock' => 10]);

        // 1. Create a hold (Stock goes to 8)
        $hold = Hold::create([
            'id' => Str::uuid(),
            'product_id' => $product->id,
            'qty' => 2,
            'expires_at' => now()->subMinute(), // Already expired
            'token' => 'abc'
        ]);
        $product->decrement('stock', 2);

        // 2. Run the cleanup command manually
        $this->artisan('holds:release');

        // 3. Assert stock is back to 10 [cite: 56]
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseMissing('holds', ['id' => $hold->id]);
    }

    // Requirement: "Idempotency... handling the same request more than once" [cite: 34]
    public function test_webhook_is_idempotent()
    {
        $product = Product::factory()->create(['stock' => 10]);
        $hold = Hold::create(['id' => Str::uuid(), 'product_id' => $product->id, 'qty' => 1, 'expires_at' => now()->addMinute(), 'token' => 'x']);
        $order = Order::create(['id' => Str::uuid(), 'hold_id' => $hold->id, 'status' => 'pending']);

        $payload = [
            'payload' => ['order_id' => $order->id, 'status' => 'success'],
            'idempotency_key' => 'tx_unique_123'
        ];

        // 1. First Webhook Call
        $this->postJson('/api/payments/webhook', $payload)->assertStatus(200);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);

        // 2. Duplicate Webhook Call (Same Key)
        $response = $this->postJson('/api/payments/webhook', $payload);

        // Should still succeed but not change anything
        $response->assertStatus(200);
        $this->assertDatabaseCount('orders', 1); // No new orders created
    }
}
