<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(protected DashboardMetricsService $metricsService)
    {
    }

    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $data = $this->metricsService->getDashboardData(
            $user,
            (string) $request->query('period', 'all'),
            $request->query('outlet_id')
        );

        return view('backend.dashboard', $data);
    }
}
