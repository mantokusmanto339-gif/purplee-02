<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialReportController extends Controller
{
    public function index(Request $request)
    {
        $range = $request->string('range', 'today');
        $from = $this->resolveFrom($range, $request);
        $to = $this->resolveTo($range, $request);

        $metrics = $this->calculateMetrics($from, $to);

        return view('admin.financial-report', array_merge($metrics, [
            'range' => $range,
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
        ]));
    }

    public function export(Request $request)
    {
        $range = $request->string('range', 'today');
        $from = $this->resolveFrom($range, $request);
        $to = $this->resolveTo($range, $request);

        $rows = $this->fetchLineRows($from, $to);
        $totals = $this->calculateTotalsFromRows($rows);

        $filename = 'financial-report_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        return response()->streamDownload(function () use ($rows, $totals) {
            $out = fopen('php://output', 'w');

            // Summary header
            fputcsv($out, ['REPORT GENERATED AT', now()->toISOString()]);
            fputcsv($out, ['GMV (completed orders) TOTAL', $totals['gmv']]);
            fputcsv($out, ['NET PROFIT PLATFORM TOTAL (commissions.platform) TOTAL', $totals['platform_profit']]);
            fputcsv($out, ['DRIVER EARNINGS TOTAL (commissions.driver) TOTAL', $totals['driver_earnings']]);
            fputcsv($out, ['VENDOR EARNINGS TOTAL (commissions.vendor) TOTAL', $totals['vendor_earnings']]);

            fputcsv($out, []);
            // Columns
            fputcsv($out, [
                'order_id',
                'order_type',
                'order_status',
                'order_created_at',
                'gmv_total_price',
                'platform_commission',
                'payment_status',
                'driver_commission_amount',
                'vendor_commission_amount',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->order_id,
                    $row->type,
                    $row->status,
                    optional($row->created_at)->toISOString(),
                    $row->gmv_total_price,
                    $row->platform_commission,
                    $row->payment_status,
                    $row->driver_commission_amount,
                    $row->vendor_commission_amount,
                ]);
            }

            fclose($out);
        }, $filename, $headers);
    }

    private function resolveFrom(string $range, Request $request): ?Carbon
    {
        return match ($range) {
            'today' => Carbon::today(),
            'this_week' => Carbon::now()->startOfWeek(),
            'this_month' => Carbon::now()->startOfMonth(),
            'custom' => $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null,
            default => Carbon::today(),
        };
    }

    private function resolveTo(string $range, Request $request): ?Carbon
    {
        return match ($range) {
            'today' => Carbon::today()->endOfDay(),
            'this_week' => Carbon::now()->endOfWeek(),
            'this_month' => Carbon::now()->endOfMonth(),
            'custom' => $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : null,
            default => Carbon::today()->endOfDay(),
        };
    }

    private function calculateMetrics(?Carbon $from, ?Carbon $to): array
    {
        if (!$from || !$to) {
            $from = Carbon::today();
            $to = Carbon::today()->endOfDay();
        }

        $gmv = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_price');

        $platformProfit = Commission::query()
            ->where('recipient_role', 'platform')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        $driverEarnings = Commission::query()
            ->where('recipient_role', 'driver')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        $vendorEarnings = Commission::query()
            ->where('recipient_role', 'vendor')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount');

        return [
            'gmv' => (float) $gmv,
            'platform_profit' => (float) $platformProfit,
            'driver_earnings' => (float) $driverEarnings,
            'vendor_earnings' => (float) $vendorEarnings,
        ];
    }

    private function fetchLineRows(?Carbon $from, ?Carbon $to)
    {
        if (!$from || !$to) {
            $from = Carbon::today();
            $to = Carbon::today()->endOfDay();
        }

        // One row per order (completed orders only), plus commission sums.
        return DB::table('orders')
            ->leftJoin('commissions', 'orders.id', '=', 'commissions.order_id')
            ->select([
                'orders.id as order_id',
                'orders.type',
                'orders.status',
                'orders.created_at',
                'orders.total_price as gmv_total_price',
                'orders.platform_commission',
                'orders.payment_status',
                DB::raw("SUM(CASE WHEN commissions.recipient_role = 'driver' THEN commissions.amount ELSE 0 END) as driver_commission_amount"),
                DB::raw("SUM(CASE WHEN commissions.recipient_role = 'vendor' THEN commissions.amount ELSE 0 END) as vendor_commission_amount"),
            ])
            ->where('orders.status', 'completed')
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy([
                'orders.id',
                'orders.type',
                'orders.status',
                'orders.created_at',
                'orders.total_price',
                'orders.platform_commission',
                'orders.payment_status',
            ])
            ->orderBy('orders.created_at', 'desc')
            ->get();
    }

    private function calculateTotalsFromRows($rows): array
    {
        $gmv = 0.0;
        $platformProfit = 0.0;
        $driverEarnings = 0.0;
        $vendorEarnings = 0.0;

        foreach ($rows as $row) {
            $gmv += (float) $row->gmv_total_price;
            $platformProfit += (float) $row->platform_commission;
            $driverEarnings += (float) $row->driver_commission_amount;
            $vendorEarnings += (float) $row->vendor_commission_amount;
        }

        return [
            'gmv' => round($gmv, 2),
            'platform_profit' => round($platformProfit, 2),
            'driver_earnings' => round($driverEarnings, 2),
            'vendor_earnings' => round($vendorEarnings, 2),
        ];
    }
}

