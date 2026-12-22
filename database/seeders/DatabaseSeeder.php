<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Known products, so a demo always has the same data. Tax rates are samples.
        $products = [
            // name, code, price, tax %, stock
            ['Colgate Toothpaste', 'COL-100', 50, 8, 60],
            ['Parle-G Biscuit', 'PAR-010', 10, 8, 120],
            ['Bread', 'BRD-001', 45, 0, 4],
            ['Milk 1L', 'MLK-001', 62, 0, 9],
            ['Eggs (12)', 'EGG-012', 84, 0, 2],
            ['Aachi Sambar Powder', 'ACH-200', 95.50, 5, 35],
            ['Ponni Rice 5kg', 'RIC-005', 380, 5, 25],
            ['Sunflower Oil 1L', 'OIL-001', 145, 5, 40],
            ['Lifebuoy Soap', 'LFB-125', 38, 18, 75],
            ['Filter Coffee 200g', 'COF-200', 130, 5, 18],
        ];

        foreach ($products as [$name, $code, $price, $tax, $stock]) {
            Product::factory()->create([
                'name' => $name, 'code' => $code, 'price' => $price,
                'tax_percentage' => $tax, 'stock' => $stock,
            ]);
        }

        Customer::factory()->create(['name' => 'Thomas', 'email' => 'thomas@example.com']);
        Customer::factory()->count(5)->create();
    }
}
