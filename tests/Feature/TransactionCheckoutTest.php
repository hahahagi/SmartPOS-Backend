<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_checkout_processes_transaction_and_updates_stock(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $category = Category::create([
            'name' => 'Makanan',
            'description' => 'Kategori test',
        ]);

        $product = Product::create([
            'name' => 'Indomie',
            'description' => 'Mie instan',
            'barcode' => '8998866600011',
            'buy_price' => 2500,
            'sell_price' => 3500,
            'stock' => 10,
            'category_id' => $category->id,
        ]);

        $payload = [
            'local_id' => (string) Str::uuid(),
            'payment_method' => 'cash',
            'cash_received' => 20000,
            'total_amount' => 10500,
            'cash_amount' => 20000,
            'change_amount' => 9500,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                ],
            ],
        ];

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Transaksi berhasil dibuat')
            ->assertJsonPath('data.payment_method', 'cash')
            ->assertJsonPath('data.items.0.product_id', $product->id);

        $product->refresh();

        $this->assertEquals(7, $product->stock, 'Stok produk harus berkurang sesuai qty.');
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    public function test_qris_checkout_uses_exact_amount_without_change(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $category = Category::create([
            'name' => 'Minuman',
            'description' => 'Kategori test',
        ]);

        $product = Product::create([
            'name' => 'Aqua 600ml',
            'description' => 'Air mineral',
            'barcode' => '8999999000012',
            'buy_price' => 2000,
            'sell_price' => 3000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $payload = [
            'local_id' => (string) Str::uuid(),
            'payment_method' => 'qris',
            'cash_received' => null,
            'total_amount' => 6000,
            'cash_amount' => 6000,
            'change_amount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ];

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.payment_method', 'qris')
            ->assertJsonPath('data.total_amount', '6000.00');

        $product->refresh();

        $this->assertEquals(3, $product->stock);
        $this->assertDatabaseCount('transactions', 1);
    }
}
