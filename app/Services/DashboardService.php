<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getOverviewStats(): array
    {
        return [
            'total_restaurants' => Restaurant::count(),
            'total_branches'    => RestaurantBranch::count(),
            'total_tables'      => Table::count(),
            'total_reservations'=> Reservation::count(),
            'total_customers'   => User::role('customer')->count(),
            'reservations_today'=> Reservation::whereDate('reservation_date', today())->count(),
        ];
    }

    public function getReservationStats(array $filters = []): array
    {
        $query = Reservation::query();

        if (!empty($filters['from_date'])) {
            $query->where('reservation_date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('reservation_date', '<=', $filters['to_date']);
        }

        return [
            'by_status' => $query->clone()
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),

            'by_date' => $query->clone()
                ->select('reservation_date', DB::raw('count(*) as total'))
                ->groupBy('reservation_date')
                ->orderBy('reservation_date')
                ->limit(30)
                ->get(),

            'most_reserved_restaurants' => Reservation::select('restaurant_id', DB::raw('count(*) as total'))
                ->with('restaurant:id,name')
                ->groupBy('restaurant_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get(),

            'most_reserved_tables' => Reservation::select('table_id', DB::raw('count(*) as total'))
                ->with('table:id,name,hall_id')
                ->groupBy('table_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get(),
        ];
    }

    public function getRestaurantStats(): array
    {
        return [
            'by_status' => Restaurant::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),

            'top_rated' => Restaurant::orderByDesc('average_rating')
                ->limit(10)
                ->get(['id', 'name', 'average_rating']),

            'recently_added' => Restaurant::latest()
                ->limit(5)
                ->get(['id', 'name', 'created_at']),
        ];
    }

    public function getRevenueStats(array $filters = []): array
    {
        // Placeholder — revenue would depend on payment integration
        return [
            'message' => 'Revenue module requires payment gateway integration.',
            'reservations_completed' => Reservation::where('status', 'completed')->count(),
        ];
    }
}
