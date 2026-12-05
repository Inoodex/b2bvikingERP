<?php

namespace App\Services\Reports;

use App\Models\GeneralSetting;
use App\Models\Order;
use Illuminate\Http\Request;

class TopCustomersReportService
{
    /**
     * Fetch paginated Top Customers rankings, grand totals, and available filter years.
     *
     * @return array<string, mixed>
     */
    public function getReportData(Request $request): array
    {
        $baseQuery = Order::where('status', 'completed')->has('user');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $baseQuery->whereHas('user', function ($userQuery) use ($term) {
                $userQuery->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', '%' . $term . '%')
                        ->orWhere('outlet_name', 'like', '%' . $term . '%')
                        ->orWhere('email', 'like', '%' . $term . '%')
                        ->orWhere('cvr_number', 'like', '%' . $term . '%')
                        ->orWhereHas('company', fn ($cq) => $cq->where('vat_number', 'like', '%' . $term . '%'));
                });
            });
        }

        if ($request->filled('year')) {
            $baseQuery->whereYear('placed_at', (int) $request->input('year'));
        }
        if ($request->filled('month')) {
            $baseQuery->whereMonth('placed_at', (int) $request->input('month'));
        }

        $grandTotals = (clone $baseQuery)->selectRaw('
            COUNT(DISTINCT user_id) as total_customers,
            COUNT(*) as grand_total_orders,
            COALESCE(SUM(total_amount), 0) as grand_total_value
        ')->first();

        $customers = (clone $baseQuery)
            ->selectRaw('
                user_id,
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_value
            ')
            ->with([
                'user:id,name,outlet_name,email,cvr_number,company_id',
                'user.company:id,vat_number',
            ])
            ->groupBy('user_id')
            ->orderByDesc('total_value')
            ->paginate(30)
            ->withQueryString();

        $availableYears = Order::where('status', 'completed')
            ->whereNotNull('placed_at')
            ->selectRaw('YEAR(placed_at) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $settings = GeneralSetting::first();
        $monthlyTrend = collect();

        return compact('customers', 'grandTotals', 'settings', 'monthlyTrend', 'availableYears');
    }
}

