<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $grossNetCollected = (float) Payment::where('TransactionType', '!=', 'Refund')->sum('Amount')
            - (float) Payment::where('TransactionType', 'Refund')->sum('Amount');

        $grammar = DB::connection()->getQueryGrammar();
        $colTxType = $grammar->wrap('p.TransactionType');
        $colAmount = $grammar->wrap('p.Amount');
        $colRentalId = $grammar->wrap('r.RentalID');
        $colTotalAmount = $grammar->wrap('r.TotalAmount');

        $openRentalDeposits = DB::table('Rentals as r')
            ->join('Payments as p', 'p.RentalID', '=', 'r.RentalID')
            ->whereIn('r.RentalStatus', ['Reserved', 'Active'])
            ->groupBy('r.RentalID')
            ->selectRaw("
                SUM(CASE WHEN {$colTxType} = 'Deposit' THEN {$colAmount} ELSE 0 END) AS deposit_sum,
                SUM(CASE WHEN {$colTxType} = 'Refund' THEN {$colAmount} ELSE 0 END) AS refund_sum
            ")
            ->get();

        $depositsHeld = 0.0;
        $depositsHeldCount = 0;
        foreach ($openRentalDeposits as $row) {
            $held = max(0.0, (float) $row->deposit_sum - (float) $row->refund_sum);
            if ($held > 0) {
                $depositsHeld += $held;
                $depositsHeldCount++;
            }
        }

        $totalRevenue = $grossNetCollected - $depositsHeld;

        $fleetByBranch = Location::withCount('vehicles')
            ->orderBy('LocationID')
            ->get(['LocationID', 'BranchName', 'City']);

        $revenueByCategory = DB::table('VehicleCategories as vc')
            ->leftJoin('Vehicles as v', 'v.CategoryID', '=', 'vc.CategoryID')
            ->leftJoin('Rentals as r', function ($join) {
                $join->on('r.VehicleID', '=', 'v.VehicleID')
                    ->whereNotIn('r.RentalStatus', ['Cancelled', 'NoShow']);
            })
            ->groupBy('vc.CategoryID', 'vc.CategoryName')
            ->select(
                'vc.CategoryID',
                'vc.CategoryName',
                DB::raw("COUNT(DISTINCT {$colRentalId}) as rental_count"),
                DB::raw("COALESCE(SUM({$colTotalAmount}), 0) as total_amount")
            )
            ->orderByDesc('total_amount')
            ->get();

        $recentRentals = Rental::with(['customer', 'vehicle.category', 'pickupLocation'])
            ->orderByDesc('RentalID')
            ->limit(8)
            ->get();

        return response()->json([
            'kpis' => [
                'total_vehicles' => Vehicle::count(),
                'available_vehicles' => Vehicle::where('Status', 'Available')->count(),
                'rented_vehicles' => Vehicle::where('Status', 'Rented')->count(),
                'maintenance_vehicles' => Vehicle::where('Status', 'Maintenance')->count(),
                'total_customers' => Customer::count(),
                'reserved_rentals' => Rental::where('RentalStatus', 'Reserved')->count(),
                'active_rentals' => Rental::where('RentalStatus', 'Active')->count(),
                'completed_rentals' => Rental::where('RentalStatus', 'Completed')->count(),
                'total_revenue' => round($totalRevenue, 2),
                'deposits_held' => round($depositsHeld, 2),
                'deposits_held_count' => $depositsHeldCount,
            ],
            'fleet_by_branch' => $fleetByBranch,
            'revenue_by_category' => $revenueByCategory,
            'recent_rentals' => $recentRentals,
        ]);
    }
}