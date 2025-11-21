<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dailyReport(Request $request)
    {
        $date = $request->get('date', today()->toDateString());

        $transactions = Transaction::with(['user', 'items.product'])
            ->whereDate('created_at', $date)
            ->orderBy('created_at', 'desc')
            ->get();

        $summary = Transaction::whereDate('created_at', $date)
            ->select(
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('SUM(total_amount) as total_amount'),
                DB::raw('AVG(total_amount) as average_transaction')
            )
            ->first();

        $paymentMethods = Transaction::whereDate('created_at', $date)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total_amount) as amount'))
            ->groupBy('payment_method')
            ->get();

        return response()->json([
            'date' => $date,
            'summary' => $summary,
            'payment_methods' => $paymentMethods,
            'transactions' => $transactions
        ]);
    }

    public function monthlyReport(Request $request)
    {
        $year = $request->get('year', date('Y'));
        $month = $request->get('month', date('m'));

        $transactions = Transaction::with(['user', 'items.product'])
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('created_at', 'desc')
            ->get();

        $dailySummary = Transaction::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        $monthlySummary = Transaction::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->select(
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('SUM(total_amount) as total_amount'),
                DB::raw('AVG(total_amount) as average_transaction')
            )
            ->first();

        return response()->json([
            'period' => "{$year}-{$month}",
            'monthly_summary' => $monthlySummary,
            'daily_summary' => $dailySummary,
            'transactions' => $transactions
        ]);
    }

    public function bestsellerReport(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->endOfMonth()->toDateString());

        $bestsellers = DB::table('transaction_items')
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->whereBetween('transactions.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select(
                'products.id',
                'products.name',
                'products.barcode',
                DB::raw('SUM(transaction_items.quantity) as total_sold'),
                DB::raw('SUM(transaction_items.total_price) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.barcode')
            ->orderBy('total_sold', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'period' => "{$startDate} to {$endDate}",
            'bestsellers' => $bestsellers
        ]);
    }
}