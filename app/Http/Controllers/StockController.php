<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function stockIn(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'description' => 'required|string',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Update stock
        $product->increaseStock($validated['quantity']);

        // Create stock log
        StockLog::create([
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => $validated['quantity'],
            'description' => $validated['description'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Stok berhasil ditambahkan',
            'data' => [
                'product' => $product,
                'new_stock' => $product->stock
            ]
        ]);
    }

    public function stockOut(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'description' => 'required|string',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Check stock availability
        if ($product->stock < $validated['quantity']) {
            return response()->json([
                'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $product->stock
            ], 422);
        }

        // Update stock
        $product->decreaseStock($validated['quantity']);

        // Create stock log
        StockLog::create([
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => $validated['quantity'],
            'description' => $validated['description'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Stok berhasil dikurangi',
            'data' => [
                'product' => $product,
                'new_stock' => $product->stock
            ]
        ]);
    }

    public function stockLogs(Request $request)
    {
        $query = StockLog::with(['product', 'user']);

        // Filter by product
        if ($request->has('product_id') && $request->product_id != '') {
            $query->where('product_id', $request->product_id);
        }

        // Filter by type
        if ($request->has('type') && $request->type != '') {
            $query->where('type', $request->type);
        }

        // Filter by date
        if ($request->has('date') && $request->date != '') {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
            ]
        ]);
    }
}