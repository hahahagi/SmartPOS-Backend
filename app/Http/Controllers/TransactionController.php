<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'items.product']);

        // Filter by date
        if ($request->has('date') && $request->date != '') {
            $query->whereDate('created_at', $request->date);
        }

        // Filter by payment method
        if ($request->has('payment_method') && $request->payment_method != '') {
            $query->where('payment_method', $request->payment_method);
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'total' => $transactions->total(),
                'per_page' => $transactions->perPage(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'total_amount' => 'required|numeric|min:0',
            'cash_amount' => 'required|numeric|min:0',
            'change_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,qris,debit',
            'notes' => 'nullable|string',
        ]);

        // Validate stock availability
        foreach ($validated['items'] as $item) {
            $product = \App\Models\Product::find($item['product_id']);
            if ($product->stock < $item['quantity']) {
                return response()->json([
                    'message' => "Stok produk {$product->name} tidak mencukupi. Stok tersedia: {$product->stock}"
                ], 422);
            }
        }

        $transaction = $this->transactionService->createTransaction($validated, $request->user()->id);

        return response()->json([
            'message' => 'Transaksi berhasil dibuat',
            'data' => $transaction
        ], 201);
    }

    public function show($id)
    {
        $transaction = Transaction::with(['user', 'items.product.category'])->findOrFail($id);

        return response()->json([
            'data' => $transaction
        ]);
    }

    public function todayTransactions(Request $request)
    {
        $transactions = Transaction::with(['user', 'items.product'])
            ->today()
            ->orderBy('created_at', 'desc')
            ->get();

        $totalToday = Transaction::today()->sum('total_amount');

        return response()->json([
            'data' => $transactions,
            'summary' => [
                'total_transactions' => $transactions->count(),
                'total_amount' => $totalToday,
            ]
        ]);
    }
}