<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Laptop', 'price' => 45000, 'stock' => 20],
            ['name' => 'Keyboard', 'price' => 1500, 'stock' => 50],
            ['name' => 'Mouse', 'price' => 700, 'stock' => 80],
            ['name' => 'Monitor', 'price' => 9000, 'stock' => 25],
            ['name' => 'Headphones', 'price' => 2500, 'stock' => 40],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                ['price' => $product['price'], 'stock' => $product['stock']]
            );
        }
    }
}
