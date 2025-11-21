<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function createTransaction($data, $userId)
    {
        return DB::transaction(function () use ($data, $userId) {
            // Create transaction
            $transaction = Transaction::create([
                'user_id' => $userId,
                'total_amount' => $data['total_amount'],
                'cash_amount' => $data['cash_amount'],
                'change_amount' => $data['change_amount'],
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Create transaction items and update stock
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Create transaction item
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->sell_price,
                    'total_price' => $item['quantity'] * $product->sell_price,
                ]);

                // Update product stock
                $product->decreaseStock($item['quantity']);

                // Create stock log
                StockLog::create([
                    'product_id' => $product->id,
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'description' => 'Penjualan - ' . $transaction->transaction_code,
                    'user_id' => $userId,
                ]);
            }

            return $transaction->load('items.product');
        });
    }
}