<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // Create users
        User::create([
            'name' => 'Admin SmartPOS',
            'email' => 'admin@smartpos.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Kasir Toko',
            'email' => 'kasir@smartpos.com',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
        ]);

        User::create([
            'name' => 'Manager Toko',
            'email' => 'manager@smartpos.com',
            'password' => Hash::make('password123'),
            'role' => 'manager',
        ]);

        // Create categories
        $categories = [
            ['name' => 'Makanan', 'description' => 'Produk makanan'],
            ['name' => 'Minuman', 'description' => 'Produk minuman'],
            ['name' => 'ATK', 'description' => 'Alat tulis kantor'],
            ['name' => 'Elektronik', 'description' => 'Produk elektronik'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create sample products
        $products = [
            [
                'name' => 'Indomie Goreng',
                'description' => 'Mie instan goreng',
                'barcode' => '8998866600011',
                'buy_price' => 2500,
                'sell_price' => 3500,
                'stock' => 100,
                'category_id' => 1,
            ],
            [
                'name' => 'Aqua 600ml',
                'description' => 'Air mineral',
                'barcode' => '8999999000012',
                'buy_price' => 2000,
                'sell_price' => 3000,
                'stock' => 50,
                'category_id' => 2,
            ],
            [
                'name' => 'Pulpen Standard',
                'description' => 'Pulpen biru',
                'barcode' => '8991122334455',
                'buy_price' => 1500,
                'sell_price' => 2500,
                'stock' => 30,
                'category_id' => 3,
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}