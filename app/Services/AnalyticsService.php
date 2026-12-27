<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getKpiSummary(): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();
        $futureEnd = $today->copy()->addDays(7)->toDateString();

        $month = DB::selectOne(
            'SELECT COALESCE(SUM(CASE WHEN status != ? THEN total_amount ELSE 0 END), 0) revenue,
                    COALESCE(SUM(CASE WHEN status != ? THEN total_hpp ELSE 0 END), 0) hpp,
                    COUNT(CASE WHEN status != ? THEN 1 ELSE NULL END) order_count
             FROM orders WHERE event_date BETWEEN ? AND ?',
            ['cancelled', 'cancelled', 'cancelled', $monthStart, $monthEnd]
        );
        $revenue = number_format((float) $month->revenue, 2, '.', '');
        $hpp = number_format((float) $month->hpp, 2, '.', '');
        $profit = bcsub($revenue, $hpp, 2);
        $margin = $this->calculateMargin($profit, $revenue);

        $active = DB::selectOne(
            'SELECT COUNT(*) value FROM orders WHERE status IN (?, ?, ?, ?, ?)',
            ['pending', 'confirmed', 'prepping', 'quality_check', 'ready']
        );
        $critical = DB::selectOne(
            'SELECT COUNT(*) value FROM ingredients WHERE stock_qty <= min_stock'
        );
        $portions = DB::selectOne(
            'SELECT COALESCE(SUM(oi.quantity), 0) value
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.event_date BETWEEN ? AND ? AND o.status != ?',
            [$today->toDateString(), $futureEnd, 'cancelled']
        );

        return [
            'revenue_month' => $revenue,
            'hpp_month' => $hpp,
            'gross_profit' => $profit,
            'margin_pct' => $margin,
            'active_orders' => (int) $active->value,
            'critical_ingredients' => (int) $critical->value,
            'future_portions' => (int) $portions->value,
        ];
    }

    public function getRevenueAndProfitTrend(int $days = 14): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $start = $today->copy()->subDays($days - 1)->toDateString();
        $rows = DB::select(
            'SELECT event_date, COALESCE(SUM(CASE WHEN status != ? THEN total_amount ELSE 0 END), 0) revenue,
                    COALESCE(SUM(CASE WHEN status != ? THEN total_hpp ELSE 0 END), 0) hpp,
                    COUNT(CASE WHEN status != ? THEN 1 ELSE NULL END) order_count
             FROM orders WHERE event_date BETWEEN ? AND ?
             GROUP BY event_date',
            ['cancelled', 'cancelled', 'cancelled', $start, $today->toDateString()]
        );
        $map = [];
        foreach ($rows as $row) {
            $date = substr((string) $row->event_date, 0, 10);
            $map[$date] = $row;
        }

        $labels = [];
        $revenue = [];
        $hpp = [];
        $profit = [];
        $orderCount = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i)->toDateString();
            $labels[] = $date;
            $row = $map[$date] ?? null;
            $r = number_format((float) ($row->revenue ?? 0), 2, '.', '');
            $h = number_format((float) ($row->hpp ?? 0), 2, '.', '');
            $labels[$date === $today->toDateString() ? count($labels) - 1 : count($labels) - 1] = $date;
            $revenue[] = (float) $r;
            $hpp[] = (float) $h;
            $profit[] = (float) bcsub($r, $h, 2);
            $orderCount[] = (int) ($row->order_count ?? 0);
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'hpp' => $hpp,
            'profit' => $profit,
            'order_count' => $orderCount,
        ];
    }

    public function getOrderStatusBreakdown(): array
    {
        $rows = DB::select(
            'SELECT status, COUNT(*) value FROM orders GROUP BY status'
        );
        $data = [];
        foreach ($rows as $row) {
            $data[$row->status] = (int) $row->value;
        }

        return $data;
    }

    public function getCapacityBottlenecks(int $daysAhead = 7): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $end = $today->copy()->addDays($daysAhead - 1)->toDateString();
        $rows = DB::select(
            'SELECT o.event_date, COALESCE(SUM(oi.quantity), 0) total_portions
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.event_date BETWEEN ? AND ? AND o.status != ?
             GROUP BY o.event_date ORDER BY o.event_date',
            [$today->toDateString(), $end, 'cancelled']
        );
        $capacity = (int) config('dapurflow.daily_capacity_portions');
        $result = [];
        foreach ($rows as $row) {
            $portions = (int) $row->total_portions;
            $status = $portions > $capacity ? 'overload' : ($portions > ($capacity * 0.8) ? 'padat' : 'aman');
            $result[] = [
                'event_date' => substr((string) $row->event_date, 0, 10),
                'total_portions' => $portions,
                'capacity' => $capacity,
                'status' => $status,
                'utilization_pct' => $capacity > 0 ? round($portions / $capacity * 100, 1) : 0,
            ];
        }

        return $result;
    }

    public function getMenuProfitabilityMatrix(?string $from = null, ?string $to = null): array
    {
        $params = ['cancelled'];
        $where = 'o.status != ?';
        if ($from) {
            $where .= ' AND o.event_date >= ?';
            $params[] = $from;
        }
        if ($to) {
            $where .= ' AND o.event_date <= ?';
            $params[] = $to;
        }
        $rows = DB::select(
            'SELECT m.id, m.name, COALESCE(SUM(oi.quantity), 0) total_qty,
                    COALESCE(SUM(oi.subtotal), 0) total_revenue,
                    COALESCE(SUM(oi.subtotal_hpp), 0) total_hpp
             FROM menu_items m JOIN order_items oi ON oi.menu_item_id = m.id
             JOIN orders o ON o.id = oi.order_id
             WHERE '.$where.'
             GROUP BY m.id, m.name',
            $params
        );
        $data = [];
        $margins = [];
        foreach ($rows as $row) {
            $revenue = number_format((float) $row->total_revenue, 2, '.', '');
            $hpp = number_format((float) $row->total_hpp, 2, '.', '');
            $profit = bcsub($revenue, $hpp, 2);
            $margin = $this->calculateMargin($profit, $revenue);
            $margins[] = (float) $margin;
            $data[] = [
                'menu_item_id' => (int) $row->id,
                'name' => $row->name,
                'total_qty' => (int) $row->total_qty,
                'total_revenue' => $revenue,
                'total_hpp' => $hpp,
                'gross_profit' => $profit,
                'margin_pct' => $margin,
            ];
        }
        $medianVolume = $this->median(array_column($data, 'total_qty'));
        $medianMargin = $this->median($margins);
        foreach ($data as &$row) {
            $highVolume = $row['total_qty'] >= $medianVolume;
            $highMargin = (float) $row['margin_pct'] >= $medianMargin;
            $row['quadrant'] = $highVolume && $highMargin ? 'Bintang' : ($highVolume ? 'Andalan Volume' : ($highMargin ? 'Margin Tinggi' : 'Evaluasi'));
        }

        return $data;
    }

    private function calculateMargin(string $profit, string $revenue): string
    {
        if (bccomp($revenue, '0', 2) <= 0) {
            return '0.00';
        }

        $percentage = bcmul(bcdiv($profit, $revenue, 10), '100', 10);
        $adjustment = bccomp($percentage, '0', 10) < 0 ? '-0.005' : '0.005';

        return bcadd($percentage, $adjustment, 2);
    }

    public function getWmaIngredientForecast(int $horizonDays = 7): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $buckets = [
            $today->copy()->subDays(6), $today->copy()->subDays(13),
            $today->copy()->subDays(20), $today->copy()->subDays(27),
        ];
        $params = [
            $today->copy()->subDays(6)->toDateString(), $today->toDateString(),
            $today->copy()->subDays(13)->toDateString(), $today->copy()->subDays(7)->toDateString(),
            $today->copy()->subDays(20)->toDateString(), $today->copy()->subDays(14)->toDateString(),
            $today->copy()->subDays(27)->toDateString(), $today->copy()->subDays(21)->toDateString(),
        ];
        $rows = DB::select(
            'SELECT i.id, i.code, i.name, i.unit, i.stock_qty, i.unit_cost,
                    COALESCE(SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END), 0) w1,
                    COALESCE(SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END), 0) w2,
                    COALESCE(SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END), 0) w3,
                    COALESCE(SUM(CASE WHEN o.event_date BETWEEN ? AND ? THEN oi.quantity * ri.qty_per_portion ELSE 0 END), 0) w4
             FROM ingredients i
             JOIN recipe_ingredients ri ON ri.ingredient_id = i.id
             JOIN order_items oi ON oi.menu_item_id = ri.menu_item_id
             JOIN orders o ON o.id = oi.order_id
             WHERE o.status != ?
             GROUP BY i.id, i.code, i.name, i.unit, i.stock_qty, i.unit_cost',
            [...$params, 'cancelled']
        );

        $scale = $horizonDays === 7 ? '1' : ((string) ($horizonDays / 7));
        $scheduled = DB::select(
            'SELECT ri.ingredient_id, COALESCE(SUM(oi.quantity * ri.qty_per_portion), 0) qty
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             JOIN recipe_ingredients ri ON ri.menu_item_id = oi.menu_item_id
             WHERE o.status IN (?, ?) AND o.stock_deducted_at IS NULL
             GROUP BY ri.ingredient_id',
            ['pending', 'confirmed']
        );
        $scheduledMap = [];
        foreach ($scheduled as $row) {
            $scheduledMap[(int) $row->ingredient_id] = (string) $row->qty;
        }

        $result = [];
        foreach ($rows as $row) {
            $wma = bcadd(
                bcadd(bcmul((string) $row->w1, '0.4', 6), bcmul((string) $row->w2, '0.3', 6), 6),
                bcadd(bcmul((string) $row->w3, '0.2', 6), bcmul((string) $row->w4, '0.1', 6), 6),
                6
            );
            $forecast = bcmul($wma, $scale, 3);
            $scheduledQty = $scheduledMap[(int) $row->id] ?? '0';
            $projected = (float) $forecast >= (float) $scheduledQty ? $forecast : $scheduledQty;
            $gap = bcsub((string) $row->stock_qty, $projected, 3);
            $recommended = (float) $gap < 0 ? bcsub('0', $gap, 3) : '0.000';
            $cost = bcmul($recommended, (string) $row->unit_cost, 2);
            $result[] = [
                'ingredient_id' => (int) $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'unit' => $row->unit,
                'forecast_qty' => number_format((float) $forecast, 3, '.', ''),
                'scheduled_qty' => number_format((float) $scheduledQty, 3, '.', ''),
                'current_stock' => number_format((float) $row->stock_qty, 3, '.', ''),
                'projected_need' => number_format((float) $projected, 3, '.', ''),
                'gap_qty' => number_format((float) $gap, 3, '.', ''),
                'recommended_buy' => number_format((float) $recommended, 3, '.', ''),
                'estimated_cost' => number_format((float) $cost, 2, '.', ''),
            ];
        }

        return $result;
    }

    public function getCriticalIngredients(): Collection
    {
        $rows = DB::select(
            'SELECT id, code, name, unit, stock_qty, min_stock, unit_cost
             FROM ingredients WHERE stock_qty <= min_stock'
        );

        return collect($rows)->sortBy(function ($row) {
            return (float) $row->min_stock > 0 ? (float) $row->stock_qty / (float) $row->min_stock : 999;
        })->values();
    }

    private function median(array $values)
    {
        if ($values === []) {
            return 0;
        }
        sort($values, SORT_NUMERIC);
        $count = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }
}
