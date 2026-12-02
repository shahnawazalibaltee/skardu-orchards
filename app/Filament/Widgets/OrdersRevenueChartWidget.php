<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class OrdersRevenueChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Harvest Revenue (Last 14 Days)';

    protected ?string $description = 'Daily gross order value in PKR (excluding cancelled orders).';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $start = now()->subDays(13)->startOfDay();
        $orders = Order::query()
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->where('placed_at', '>=', $start)
            ->get(['placed_at', 'total_pkr']);

        $buckets = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            $buckets[$day->format('Y-m-d')] = [
                'label' => $day->format('d M'),
                'total' => 0,
            ];
        }

        foreach ($orders as $order) {
            if (!$order->placed_at) {
                continue;
            }
            $key = Carbon::parse($order->placed_at)->format('Y-m-d');
            if (isset($buckets[$key])) {
                $buckets[$key]['total'] += (int) $order->total_pkr;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Order Value (PKR)',
                    'data' => array_values(array_map(fn ($b) => $b['total'], $buckets)),
                    'backgroundColor' => 'rgba(84, 44, 44, 0.85)',
                    'hoverBackgroundColor' => '#3B1D1D',
                    'borderColor' => '#542C2C',
                    'borderWidth' => 1,
                    'borderRadius' => 3,
                ],
            ],
            'labels' => array_values(array_map(fn ($b) => $b['label'], $buckets)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
