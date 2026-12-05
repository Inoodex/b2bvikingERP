<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\InventoryStock;
use App\Models\JournalEntryLine;
use App\Models\LetterOfCredit;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Models\StockTransfer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * Build all executive dashboard KPIs, period growth metrics, trends, and lists.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user, string $selectedPeriod = 'all', mixed $selectedOutletId = null): array
    {
        $window = $this->resolvePeriodWindow($selectedPeriod);
        $startDate = $window['current_start'];
        $endDate = $window['current_end'];

        $outlets = Outlet::where('status', 1)->orderBy('name')->get();
        if ($outlets->isEmpty()) {
            $outlets = User::role(['Outlet User', 'User'])->where('status', 1)->orderBy('name')->get(['id', 'name', 'outlet_name']);
        }

        $outletUserIds = null;
        if ($selectedOutletId) {
            $outletUserIds = User::where('outlet_id', $selectedOutletId)->pluck('id');
        }

        // 1. Core Financial Health Metrics + Period-over-Period Gross Profit Growth
        $currentFinancials = $this->computeRevenueAndCogs($startDate, $endDate, $outletUserIds);
        $totalRevenue = $currentFinancials['revenue'];
        $cogs = $currentFinancials['cogs'];
        $grossProfit = max(0.0, $totalRevenue - $cogs);
        $grossMarginPct = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;

        $previousGrossProfit = null;
        $grossProfitGrowthPct = null;
        $grossProfitDelta = null;

        if ($window['previous_start'] && $window['previous_end']) {
            $prevFinancials = $this->computeRevenueAndCogs(
                $window['previous_start'],
                $window['previous_end'],
                $outletUserIds
            );
            $previousGrossProfit = max(0.0, $prevFinancials['revenue'] - $prevFinancials['cogs']);
            $grossProfitDelta = round($grossProfit - $previousGrossProfit, 2);

            if ($previousGrossProfit > 0) {
                $grossProfitGrowthPct = round((($grossProfit - $previousGrossProfit) / $previousGrossProfit) * 100, 1);
            } elseif ($grossProfit > 0) {
                $grossProfitGrowthPct = 100.0;
            } else {
                $grossProfitGrowthPct = 0.0;
            }
        }

        // Accounts Receivable (AR) — Customer & Outlet Dues (GL 1030)
        $arQuery = Order::whereIn('status', ['approved', 'processing', 'completed']);
        if ($outletUserIds && $outletUserIds->isNotEmpty()) {
            $arQuery->whereIn('user_id', $outletUserIds);
        }
        $invoiceAR = (float) SalesInvoice::whereIn('status', ['posted', 'partial'])->sum('due_amount');
        $orderAR = (float) $arQuery->sum('due_amount');
        $accountsReceivable = max($invoiceAR, $orderAR);

        // Accounts Payable (AP) — Total Liabilities & Supplier Bills (GL 2010)
        $accountsPayable = (float) Purchase::where('status', 1)->sum('due_amount');
        if ($accountsPayable <= 0) {
            $accountsPayable = (float) Purchase::where('status', 1)->sum('total_amount');
        }

        // Total Inventory Valuation (Asset 1040 / 1050)
        $invValuationQuery = InventoryStock::join('products', 'inventory_stocks.product_id', '=', 'products.id');
        if ($selectedOutletId) {
            $invValuationQuery->where('inventory_stocks.outlet_id', $selectedOutletId);
        }
        $inventoryValuation = (float) $invValuationQuery->sum(
            DB::raw('inventory_stocks.quantity * COALESCE(NULLIF(products.purchase_price, 0), products.price, 0)')
        );

        // 2. Operational Velocity KPIs
        $ordersInPipeline = Order::whereIn('status', ['pending', 'approved', 'processing'])->count();
        $pendingApprovals = class_exists(Approval::class) ? Approval::where('status', 'pending')->count() : 0;
        if ($pendingApprovals === 0) {
            $pendingApprovals = Order::where('status', 'pending')->count();
        }

        $lowStockCount = Product::where('status', 1)
            ->withSum('inventoryStocks', 'quantity')
            ->havingRaw('inventory_stocks_sum_quantity <= 10 OR inventory_stocks_sum_quantity IS NULL')
            ->count();

        $activeOutlets = Outlet::where('status', 1)->count();
        if ($activeOutlets === 0) {
            $activeOutlets = User::role('Outlet User')->count();
        }

        $inTransitTransfers = StockTransfer::where('status', 'dispatched')->count();
        $totalCatalogProducts = Product::count();
        $totalProducts = Product::where('status', 1)->count();
        $totalActiveProducts = $totalProducts;
        $totalInactiveProducts = Product::where('status', 0)->count();
        $totalInventoryUnits = (float) InventoryStock::sum('quantity');
        $totalPurchaseOrders = Purchase::count();
        $activeLcs = LetterOfCredit::count();
        $totalGrns = GoodsReceipt::count();
        $totalDeliveryOrders = DeliveryOrder::count();
        $totalSalesInvoices = SalesInvoice::count();
        $totalIssues = $totalDeliveryOrders;
        $pendingRequests = Order::where('status', 'pending')->count();
        $totalPurchaseValue = $accountsPayable;

        // 3. Best Seller Products (SQL-scoped, batch stock lookup)
        $bestSellerProducts = $this->getBestSellerProducts($startDate, $selectedOutletId, $outletUserIds);

        // 4. Top Customers & Outlets (batch due calculation)
        $topCustomers = $this->getTopCustomers();

        // 5. 12-Month Sales & Revenue Trend
        $trend = $this->getMonthlySalesTrend();

        // 6. Sales by Category Breakdown
        $categoryData = $this->getCategorySalesBreakdown($startDate, $selectedOutletId, $outletUserIds);

        // Legacy chart compatibility
        $issueLabels = collect($trend['salesMonths']);
        $issueData = collect($trend['salesRevenueTrend']);
        $statusData = [
            Order::where('status', 'pending')->count(),
            Order::whereIn('status', ['approved', 'completed'])->count(),
            Order::whereIn('status', ['cancelled', 'rejected'])->count(),
        ];

        // 7. Recent Commercial Orders Stream
        $recentOrders = Order::with('user:id,name,outlet_name')
            ->orderByDesc('id')
            ->take(6)
            ->get(['id', 'order_no', 'user_id', 'total_amount', 'due_amount', 'status', 'created_at']);
        $recentRequests = $recentOrders;

        // Outlet user fallback stats
        $myTotalRequests = 0;
        $myPendingRequests = 0;
        $myTotalSpent = 0;
        if (!$user->can('Manage Reports')) {
            $myTotalRequests = Order::where('user_id', $user->id)->count();
            $myPendingRequests = Order::where('user_id', $user->id)->where('status', 'pending')->count();
            $myTotalSpent = Order::where('user_id', $user->id)->whereIn('status', ['approved', 'completed'])->sum('total_amount');
        }

        return array_merge([
            'totalRevenue' => $totalRevenue,
            'cogs' => $cogs,
            'accountsReceivable' => $accountsReceivable,
            'accountsPayable' => $accountsPayable,
            'inventoryValuation' => $inventoryValuation,
            'grossProfit' => $grossProfit,
            'grossMarginPct' => $grossMarginPct,
            'previousGrossProfit' => $previousGrossProfit,
            'grossProfitGrowthPct' => $grossProfitGrowthPct,
            'grossProfitDelta' => $grossProfitDelta,
            'growthPeriodLabel' => $window['growth_label'],
            'currentPeriodRangeLabel' => $window['current_range_label'],
            'previousPeriodRangeLabel' => $window['previous_range_label'],
            'selectedPeriod' => $selectedPeriod,
            'ordersInPipeline' => $ordersInPipeline,
            'pendingApprovals' => $pendingApprovals,
            'lowStockCount' => $lowStockCount,
            'activeOutlets' => $activeOutlets,
            'inTransitTransfers' => $inTransitTransfers,
            'totalCatalogProducts' => $totalCatalogProducts,
            'totalProducts' => $totalProducts,
            'totalActiveProducts' => $totalActiveProducts,
            'totalInactiveProducts' => $totalInactiveProducts,
            'totalInventoryUnits' => $totalInventoryUnits,
            'totalPurchaseOrders' => $totalPurchaseOrders,
            'activeLcs' => $activeLcs,
            'totalGrns' => $totalGrns,
            'totalPurchaseValue' => $totalPurchaseValue,
            'totalDeliveryOrders' => $totalDeliveryOrders,
            'totalSalesInvoices' => $totalSalesInvoices,
            'totalIssues' => $totalIssues,
            'pendingRequests' => $pendingRequests,
            'myTotalRequests' => $myTotalRequests,
            'myPendingRequests' => $myPendingRequests,
            'myTotalSpent' => $myTotalSpent,
            'bestSellerProducts' => $bestSellerProducts,
            'topCustomers' => $topCustomers,
            'issueLabels' => $issueLabels,
            'issueData' => $issueData,
            'statusData' => $statusData,
            'recentOrders' => $recentOrders,
            'recentRequests' => $recentRequests,
            'outlets' => $outlets,
            'selectedOutletId' => $selectedOutletId,
        ], $trend, $categoryData);
    }

    /**
     * Resolve current and prior-equivalent date windows for period growth comparison.
     *
     * @return array{
     *     current_start: ?Carbon,
     *     current_end: ?Carbon,
     *     previous_start: ?Carbon,
     *     previous_end: ?Carbon,
     *     growth_label: string,
     *     current_range_label: string,
     *     previous_range_label: string
     * }
     */
    public function resolvePeriodWindow(string $selectedPeriod): array
    {
        $now = now();

        return match ($selectedPeriod) {
            'today' => [
                'current_start' => $now->copy()->startOfDay(),
                'current_end' => $now->copy()->endOfDay(),
                'previous_start' => $now->copy()->subDay()->startOfDay(),
                'previous_end' => $now->copy()->subDay()->endOfDay(),
                'growth_label' => 'vs Yesterday',
                'current_range_label' => $now->format('d M Y'),
                'previous_range_label' => $now->copy()->subDay()->format('d M Y'),
            ],
            'this_week' => [
                'current_start' => $now->copy()->startOfWeek(),
                'current_end' => $now->copy(),
                'previous_start' => $now->copy()->subWeek()->startOfWeek(),
                'previous_end' => $now->copy()->subWeek(),
                'growth_label' => 'vs Last Week',
                'current_range_label' => $now->copy()->startOfWeek()->format('d M') . ' – ' . $now->format('d M Y'),
                'previous_range_label' => $now->copy()->subWeek()->startOfWeek()->format('d M') . ' – ' . $now->copy()->subWeek()->format('d M Y'),
            ],
            'this_month' => [
                'current_start' => $now->copy()->startOfMonth(),
                'current_end' => $now->copy(),
                'previous_start' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                'previous_end' => $now->copy()->subMonthNoOverflow(),
                'growth_label' => 'vs Last Month',
                'current_range_label' => $now->copy()->startOfMonth()->format('d M') . ' – ' . $now->format('d M Y'),
                'previous_range_label' => $now->copy()->subMonthNoOverflow()->startOfMonth()->format('d M') . ' – ' . $now->copy()->subMonthNoOverflow()->format('d M Y'),
            ],
            'this_quarter' => [
                'current_start' => $now->copy()->firstOfQuarter(),
                'current_end' => $now->copy(),
                'previous_start' => $now->copy()->subQuarterNoOverflow()->firstOfQuarter(),
                'previous_end' => $now->copy()->subQuarterNoOverflow(),
                'growth_label' => 'vs Last Quarter',
                'current_range_label' => $now->copy()->firstOfQuarter()->format('d M') . ' – ' . $now->format('d M Y'),
                'previous_range_label' => $now->copy()->subQuarterNoOverflow()->firstOfQuarter()->format('d M') . ' – ' . $now->copy()->subQuarterNoOverflow()->format('d M Y'),
            ],
            'ytd' => [
                'current_start' => $now->copy()->startOfYear(),
                'current_end' => $now->copy(),
                'previous_start' => $now->copy()->subYear()->startOfYear(),
                'previous_end' => $now->copy()->subYear(),
                'growth_label' => 'vs Last YTD',
                'current_range_label' => $now->copy()->startOfYear()->format('d M Y') . ' – ' . $now->format('d M Y'),
                'previous_range_label' => $now->copy()->subYear()->startOfYear()->format('d M Y') . ' – ' . $now->copy()->subYear()->format('d M Y'),
            ],
            default => [
                'current_start' => null,
                'current_end' => null,
                'previous_start' => null,
                'previous_end' => null,
                'growth_label' => 'All-Time',
                'current_range_label' => 'All Time',
                'previous_range_label' => '',
            ],
        };
    }

    /**
     * Compute GL-aligned revenue and expense/COGS within an optional bounded window.
     *
     * @return array{revenue: float, cogs: float}
     */
    public function computeRevenueAndCogs(?Carbon $startDate, ?Carbon $endDate, ?Collection $outletUserIds = null): array
    {
        $revQuery = JournalEntryLine::whereHas('account', fn ($q) => $q->where('account_type', 'revenue'));
        $expQuery = JournalEntryLine::whereHas('account', fn ($q) => $q->where('account_type', 'expense'));

        if ($startDate || $endDate) {
            $revQuery->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                if ($startDate) {
                    $q->whereDate('entry_date', '>=', $startDate->toDateString());
                }
                if ($endDate) {
                    $q->whereDate('entry_date', '<=', $endDate->toDateString());
                }
            });
            $expQuery->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                if ($startDate) {
                    $q->whereDate('entry_date', '>=', $startDate->toDateString());
                }
                if ($endDate) {
                    $q->whereDate('entry_date', '<=', $endDate->toDateString());
                }
            });
        }

        $glRevenue = (float) ($revQuery->sum('credit') - $revQuery->sum('debit'));
        $glExpense = (float) ($expQuery->sum('debit') - $expQuery->sum('credit'));

        if ($glRevenue > 0) {
            return [
                'revenue' => $glRevenue,
                'cogs' => $glExpense,
            ];
        }

        $invoiceQuery = SalesInvoice::whereIn('status', ['posted', 'paid']);
        $orderQuery = Order::whereIn('status', ['approved', 'processing', 'completed']);

        if ($startDate) {
            $invoiceQuery->where('created_at', '>=', $startDate);
            $orderQuery->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $invoiceQuery->where('created_at', '<=', $endDate);
            $orderQuery->where('created_at', '<=', $endDate);
        }
        if ($outletUserIds && $outletUserIds->isNotEmpty()) {
            $orderQuery->whereIn('user_id', $outletUserIds);
        }

        $totalRevenue = max((float) $invoiceQuery->sum('total_amount'), (float) $orderQuery->sum('total_amount'));

        $cogsQuery = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('orders.status', ['completed', 'approved']);

        if ($startDate) {
            $cogsQuery->where('orders.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $cogsQuery->where('orders.created_at', '<=', $endDate);
        }
        if ($outletUserIds && $outletUserIds->isNotEmpty()) {
            $cogsQuery->whereIn('orders.user_id', $outletUserIds);
        }

        $cogs = (float) $cogsQuery->sum(
            DB::raw('order_items.quantity * COALESCE(NULLIF(products.purchase_price, 0), products.price * 0.6, 0)')
        );

        return [
            'revenue' => $totalRevenue,
            'cogs' => $cogs,
        ];
    }

    private function getBestSellerProducts(?Carbon $startDate, mixed $selectedOutletId, ?Collection $outletUserIds): Collection
    {
        $bestSellerQuery = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('orders.status', 'completed');

        if ($startDate) {
            $bestSellerQuery->where('orders.placed_at', '>=', $startDate);
        }
        if ($selectedOutletId && $outletUserIds && $outletUserIds->isNotEmpty()) {
            $bestSellerQuery->whereIn('orders.user_id', $outletUserIds);
        }

        $bestSellerProducts = (clone $bestSellerQuery)
            ->selectRaw('
                order_items.product_id,
                order_items.product_name,
                MAX(products.thumb_image) as image,
                COALESCE(MAX(categories.name), "General") as category,
                COUNT(*) as times_ordered,
                SUM(order_items.quantity) as total_qty,
                COALESCE(SUM(order_items.line_total), 0) as total_revenue
            ')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('times_ordered')
            ->take(5)
            ->get();

        // Fallback to all completed orders if period had no completed sales
        if ($bestSellerProducts->isEmpty() && $startDate) {
            $bestSellerProducts = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
                ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->where('orders.status', 'completed')
                ->selectRaw('
                    order_items.product_id,
                    order_items.product_name,
                    MAX(products.thumb_image) as image,
                    COALESCE(MAX(categories.name), "General") as category,
                    COUNT(*) as times_ordered,
                    SUM(order_items.quantity) as total_qty,
                    COALESCE(SUM(order_items.line_total), 0) as total_revenue
                ')
                ->groupBy('order_items.product_id', 'order_items.product_name')
                ->orderByDesc('times_ordered')
                ->take(5)
                ->get();
        }

        $productIds = $bestSellerProducts->pluck('product_id')->filter()->unique()->values();
        $stocksByProduct = $productIds->isNotEmpty()
            ? InventoryStock::whereIn('product_id', $productIds)
                ->selectRaw('product_id, COALESCE(SUM(quantity), 0) as total_stock')
                ->groupBy('product_id')
                ->pluck('total_stock', 'product_id')
            : collect();

        foreach ($bestSellerProducts as $bp) {
            $bp->current_stock = (float) ($stocksByProduct[$bp->product_id] ?? 0);
        }

        return $bestSellerProducts;
    }

    private function getTopCustomers(): Collection
    {
        $topCustomers = Order::whereIn('status', ['completed', 'approved'])
            ->has('user')
            ->selectRaw('
                user_id,
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_value
            ')
            ->with(['user:id,name,outlet_name,email,phone,image'])
            ->groupBy('user_id')
            ->orderByDesc('total_value')
            ->take(5)
            ->get();

        $userIds = $topCustomers->pluck('user_id')->filter()->unique()->values();
        $duesByUser = $userIds->isNotEmpty()
            ? Order::whereIn('user_id', $userIds)
                ->selectRaw('user_id, COALESCE(SUM(due_amount), 0) as total_due')
                ->groupBy('user_id')
                ->pluck('total_due', 'user_id')
            : collect();

        $maxSpend = $topCustomers->max('total_value') ?: 1;
        foreach ($topCustomers as $tc) {
            $tc->spend_pct = min(100, max(12, round(($tc->total_value / $maxSpend) * 100)));
            $tc->due_amount = (float) ($duesByUser[$tc->user_id] ?? 0);
        }

        return $topCustomers;
    }

    /**
     * @return array<string, mixed>
     */
    private function getMonthlySalesTrend(): array
    {
        $monthlySales = Order::whereIn('status', ['completed', 'approved'])
            ->selectRaw('
                DATE_FORMAT(placed_at, "%Y-%m") as month_key,
                DATE_FORMAT(placed_at, "%b %Y") as month_label,
                SUM(total_amount) as total_sales,
                COUNT(*) as total_orders
            ')
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy('month_key', 'month_label')
            ->orderBy('month_key', 'asc')
            ->get();

        if ($monthlySales->isEmpty()) {
            $monthlySales = Order::whereIn('status', ['completed', 'approved'])
                ->selectRaw('
                    DATE_FORMAT(created_at, "%Y-%m") as month_key,
                    DATE_FORMAT(created_at, "%b %Y") as month_label,
                    SUM(total_amount) as total_sales,
                    COUNT(*) as total_orders
                ')
                ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
                ->groupBy('month_key', 'month_label')
                ->orderBy('month_key', 'asc')
                ->get();
        }

        $salesMonths = $monthlySales->pluck('month_label')->toArray();
        $salesRevenueTrend = $monthlySales->pluck('total_sales')->map(fn ($v) => round((float) $v, 2))->toArray();
        $salesOrderCountTrend = $monthlySales->pluck('total_orders')->map(fn ($v) => (int) $v)->toArray();

        $peakMonthObj = $monthlySales->sortByDesc('total_sales')->first();
        $peakMonthLabel = $peakMonthObj ? $peakMonthObj->month_label : 'N/A';
        $peakMonthSales = $peakMonthObj ? (float) $peakMonthObj->total_sales : 0.0;
        $avgMonthlySales = $monthlySales->isNotEmpty() ? ($monthlySales->sum('total_sales') / $monthlySales->count()) : 0.0;

        return [
            'salesMonths' => $salesMonths,
            'salesRevenueTrend' => $salesRevenueTrend,
            'salesOrderCountTrend' => $salesOrderCountTrend,
            'peakMonthLabel' => $peakMonthLabel,
            'peakMonthSales' => $peakMonthSales,
            'avgMonthlySales' => $avgMonthlySales,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getCategorySalesBreakdown(?Carbon $startDate, mixed $selectedOutletId, ?Collection $outletUserIds): array
    {
        $catQuery = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereIn('orders.status', ['completed', 'approved']);

        if ($startDate) {
            $catQuery->where('orders.placed_at', '>=', $startDate);
        }
        if ($selectedOutletId && $outletUserIds && $outletUserIds->isNotEmpty()) {
            $catQuery->whereIn('orders.user_id', $outletUserIds);
        }

        $categorySales = (clone $catQuery)
            ->selectRaw('COALESCE(categories.name, order_items.category_name, "Uncategorized") as category, SUM(order_items.line_total) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        if ($categorySales->isEmpty() && $startDate) {
            $categorySales = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
                ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->whereIn('orders.status', ['completed', 'approved'])
                ->selectRaw('COALESCE(categories.name, order_items.category_name, "Uncategorized") as category, SUM(order_items.line_total) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->take(5)
                ->get();
        }

        $categoryColors = ['#4f46e5', '#06b6d4', '#f59e0b', '#10b981', '#ec4899'];
        $totalCatSales = $categorySales->sum('total') ?: 1;
        foreach ($categorySales as $idx => $cs) {
            $cs->percentage = round(($cs->total / $totalCatSales) * 100, 1);
            $cs->color = $categoryColors[$idx % count($categoryColors)];
        }

        return [
            'categorySales' => $categorySales,
            'totalCatSales' => $totalCatSales,
            'categoryLabels' => $categorySales->pluck('category')->toArray(),
            'categoryTotals' => $categorySales->pluck('total')->map(fn ($v) => round((float) $v, 2))->toArray(),
        ];
    }
}

