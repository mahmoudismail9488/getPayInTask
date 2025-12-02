<?php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Pool;

// BOOTSTRAP LARAVEL (To use Http Client)
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "--- STARTING CONCURRENCY TEST ---\n";

// 1. Reset Product Stock to exactly 5
$product = \App\Models\Product::first();
$product->update(['stock' => 5]);
echo "Initial Stock: " . $product->stock . "\n";

// 2. Send 10 concurrent requests (trying to buy 1 item each)
// Since we only have 5 items, 5 requests should SUCCEED and 5 should FAIL.
$responses = Http::pool(fn(Pool $pool) => [
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
    $pool->post('http://127.0.0.1:8000/api/holds', ['product_id' => $product->id, 'qty' => 1]),
]);

// 3. Analyze Results
$success = 0;
$fail = 0;

echo "\n--- DEBUGGING RESPONSES ---\n";
foreach ($responses as $index => $response) {
    $status = $response->status();
    echo $response . "\n";
    if ($status === 201) {
        $success++;
    } elseif ($status === 409) {
        $fail++;
    } else {
        // THIS IS THE PROBLEM: Print the unexpected error!
        echo "Request #$index returned Status: $status\n";
        echo "Body: " . substr($response->body(), 0, 200) . "...\n"; // Print first 200 chars of error
    }
}
echo "---------------------------\n";

echo "Successful Holds: $success\n";
echo "Failed Requests: $fail\n";
