<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {

        DB::table('products')->insert([
            'name'       => 'Limited Edition Sneakers',
            'price'      => 15000.00, // Storing cents ($150.00) is standard practice
            'stock'      => 10,    // Finite stock as requested
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
