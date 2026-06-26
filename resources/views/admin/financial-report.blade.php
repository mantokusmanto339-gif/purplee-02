<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Financial Report Dashboard</title>

    <!-- Bootstrap 5 (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .card-metric { background: #fff; border: 1px solid rgba(0,0,0,.06); }
        .metric-value { font-size: 1.9rem; font-weight: 700; }
        .table-wrap { overflow: auto; }
        .table thead th { white-space: nowrap; }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">Financial Report Dashboard</h1>
            <div class="text-muted" style="font-size: 0.95rem;">
                Range: <strong>{{ $range }}</strong> ({{ $from }} → {{ $to }})
            </div>
        </div>

        <div class="text-muted" style="font-size: 0.9rem;">
            <div>Tip: gunakan tombol Export CSV untuk rekap.</div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ url('/admin/financial-report') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label">Range</label>
                    <select name="range" onchange="this.form.submit()" class="form-select">
                        <option value="today" @selected($range==='today')>Today</option>
                        <option value="this_week" @selected($range==='this_week')>This Week</option>
                        <option value="this_month" @selected($range==='this_month')>This Month</option>
                        <option value="custom" @selected($range==='custom')>Custom</option>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ request('from') }}"
                           class="form-control" {{ $range==='custom' ? '' : 'disabled' }}>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ request('to') }}"
                           class="form-control" {{ $range==='custom' ? '' : 'disabled' }}>
                </div>

                <div class="col-12 col-md-3 d-grid gap-2">
                    <button type="submit" class="btn btn-dark">Apply</button>
                    <a class="btn btn-outline-secondary"
                       href="{{ url('/admin/financial-report/export') }}?range={{ urlencode($range) }}&from={{ urlencode(request('from') ?? '') }}&to={{ urlencode(request('to') ?? '') }}">
                        Export CSV
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-3">
            <div class="card card-metric h-100">
                <div class="card-body">
                    <div class="text-muted" style="font-size: 0.9rem;">GMV (completed orders)</div>
                    <div class="metric-value">{{ number_format($gmv, 2, '.', ',') }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-3">
            <div class="card card-metric h-100">
                <div class="card-body">
                    <div class="text-muted" style="font-size: 0.9rem;">Net Profit Platform (commissions.platform)</div>
                    <div class="metric-value">{{ number_format($platform_profit, 2, '.', ',') }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-3">
            <div class="card card-metric h-100">
                <div class="card-body">
                    <div class="text-muted" style="font-size: 0.9rem;">Driver Earnings (commissions.driver)</div>
                    <div class="metric-value">{{ number_format($driver_earnings, 2, '.', ',') }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-3">
            <div class="card card-metric h-100">
                <div class="card-body">
                    <div class="text-muted" style="font-size: 0.9rem;">Vendor Earnings (commissions.vendor)</div>
                    <div class="metric-value">{{ number_format($vendor_earnings, 2, '.', ',') }}</div>
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-2">Order Breakdown</h2>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-wrap">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-light">
                    <tr>
                        <th>Order ID</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th class="text-end">GMV</th>
                        <th class="text-end">Platform Commission</th>
                        <th>Payment Status</th>
                        <th class="text-end">Driver Commission</th>
                        <th class="text-end">Vendor Commission</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        // Re-fetch a small table for preview; production can paginate.
                        $fromDate = isset($from) ? \Carbon\Carbon::parse($from.' 00:00:00') : now();
                        $toDate = isset($to) ? \Carbon\Carbon::parse($to.' 23:59:59') : now();
                        $rows = DB::table('orders')
                            ->leftJoin('commissions','orders.id','=','commissions.order_id')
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
                            ->where('orders.status','completed')
                            ->whereBetween('orders.created_at', [$fromDate, $toDate])
                            ->groupBy([
                                'orders.id','orders.type','orders.status','orders.created_at','orders.total_price','orders.platform_commission','orders.payment_status'
                            ])
                            ->orderBy('orders.created_at','desc')
                            ->limit(50)
                            ->get();
                    @endphp

                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->order_id }}</td>
                            <td>{{ $row->type }}</td>
                            <td>{{ $row->status }}</td>
                            <td>{{ optional($row->created_at)->toDateTimeString() }}</td>
                            <td class="text-end">{{ number_format((float)$row->gmv_total_price, 2, '.', ',') }}</td>
                            <td class="text-end">{{ number_format((float)$row->platform_commission, 2, '.', ',') }}</td>
                            <td>{{ $row->payment_status }}</td>
                            <td class="text-end">{{ number_format((float)$row->driver_commission_amount, 2, '.', ',') }}</td>
                            <td class="text-end">{{ number_format((float)$row->vendor_commission_amount, 2, '.', ',') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-muted py-4">
                                No completed orders found in the selected date range.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

