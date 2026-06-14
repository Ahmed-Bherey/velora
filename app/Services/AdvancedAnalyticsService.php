<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

class AdvancedAnalyticsService
{
    public function peakHours(int $restaurantId, string $fromDate, string $toDate): array
    {
        return Reservation::where('restaurant_id', $restaurantId)
            ->whereBetween('reservation_date', [$fromDate, $toDate])
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->get(['start_time'])
            ->groupBy(fn ($r) => (int) substr($r->start_time, 0, 2))
            ->map(fn ($group, $hour) => [
                'hour'  => sprintf('%02d:00 - %02d:00', $hour, $hour + 1),
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->toArray();
    }

    public function revenuePerTable(int $restaurantId, string $fromDate, string $toDate): array
    {
        return Order::where('restaurant_id', $restaurantId)
            ->whereBetween(DB::raw('DATE(created_at)'), [$fromDate, $toDate])
            ->where('status', 'completed')
            ->whereNotNull('table_id')
            ->selectRaw('table_id, SUM(total) as total_revenue, COUNT(*) as order_count')
            ->with('table:id,name')
            ->groupBy('table_id')
            ->orderByDesc('total_revenue')
            ->get()
            ->toArray();
    }

    public function revenuePerBranch(int $restaurantId, string $fromDate, string $toDate): array
    {
        return Order::where('restaurant_id', $restaurantId)
            ->whereBetween(DB::raw('DATE(created_at)'), [$fromDate, $toDate])
            ->where('status', 'completed')
            ->selectRaw('branch_id, SUM(total) as total_revenue, COUNT(*) as order_count')
            ->with('branch:id,name')
            ->groupBy('branch_id')
            ->orderByDesc('total_revenue')
            ->get()
            ->toArray();
    }

    public function averageDiningDuration(int $restaurantId): array
    {
        $reservations = Reservation::where('restaurant_id', $restaurantId)
            ->where('status', 'completed')
            ->get(['start_time', 'end_time']);

        if ($reservations->isEmpty()) {
            return ['average_minutes' => 0, 'sample_count' => 0];
        }

        $totalMinutes = $reservations->sum(function ($r) {
            [$sh, $sm] = array_pad(explode(':', $r->start_time), 2, '0');
            [$eh, $em] = array_pad(explode(':', $r->end_time), 2, '0');
            return ((int) $eh * 60 + (int) $em) - ((int) $sh * 60 + (int) $sm);
        });

        return [
            'average_minutes' => round($totalMinutes / $reservations->count()),
            'sample_count'    => $reservations->count(),
        ];
    }

    public function popularMenuItems(int $restaurantId, int $limit = 10): array
    {
        return OrderItem::whereHas('order', fn ($q) =>
                $q->where('restaurant_id', $restaurantId)->where('status', 'completed')
            )
            ->selectRaw('menu_item_id, SUM(quantity) as total_ordered, SUM(total_price) as total_revenue')
            ->with('menuItem:id,name,image,base_price')
            ->groupBy('menu_item_id')
            ->orderByDesc('total_ordered')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function popularTables(int $restaurantId, int $limit = 10): array
    {
        return Reservation::where('restaurant_id', $restaurantId)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->selectRaw('table_id, COUNT(*) as reservation_count')
            ->with('table:id,name,capacity,is_vip')
            ->groupBy('table_id')
            ->orderByDesc('reservation_count')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function repeatCustomers(int $restaurantId, int $minVisits = 2): array
    {
        return Reservation::where('restaurant_id', $restaurantId)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->selectRaw('customer_id, COUNT(*) as visit_count')
            ->with('customer:id,name,email')
            ->groupBy('customer_id')
            ->having('visit_count', '>=', $minVisits)
            ->orderByDesc('visit_count')
            ->limit(20)
            ->get()
            ->toArray();
    }

    public function customerRetentionRate(int $restaurantId, string $fromDate, string $toDate): array
    {
        $allCustomers = Reservation::where('restaurant_id', $restaurantId)
            ->whereBetween('reservation_date', [$fromDate, $toDate])
            ->distinct('customer_id')
            ->count('customer_id');

        $returningCustomers = Reservation::where('restaurant_id', $restaurantId)
            ->whereBetween('reservation_date', [$fromDate, $toDate])
            ->selectRaw('customer_id, COUNT(*) as visit_count')
            ->groupBy('customer_id')
            ->having('visit_count', '>', 1)
            ->get()
            ->count();

        $rate = $allCustomers > 0 ? round(($returningCustomers / $allCustomers) * 100, 2) : 0;

        return [
            'total_customers'     => $allCustomers,
            'returning_customers' => $returningCustomers,
            'retention_rate'      => $rate,
            'period'              => compact('fromDate', 'toDate'),
        ];
    }

    public function fullDashboard(int $restaurantId, string $fromDate, string $toDate): array
    {
        return [
            'peak_hours'            => $this->peakHours($restaurantId, $fromDate, $toDate),
            'revenue_per_branch'    => $this->revenuePerBranch($restaurantId, $fromDate, $toDate),
            'revenue_per_table'     => $this->revenuePerTable($restaurantId, $fromDate, $toDate),
            'avg_dining_duration'   => $this->averageDiningDuration($restaurantId),
            'popular_items'         => $this->popularMenuItems($restaurantId),
            'popular_tables'        => $this->popularTables($restaurantId),
            'repeat_customers'      => $this->repeatCustomers($restaurantId),
            'retention'             => $this->customerRetentionRate($restaurantId, $fromDate, $toDate),
        ];
    }
}
