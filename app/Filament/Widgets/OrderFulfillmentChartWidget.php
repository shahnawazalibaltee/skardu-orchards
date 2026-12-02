<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrderFulfillmentChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Fulfillment Pipeline Breakdown';

    protected ?string $description = 'Live distribution of harvest orders across fulfillment stages.';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $counts = Order::query()
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->all();

        $statuses = [
            Order::STATUS_PENDING => ['Pending', '#C28B44'],
            Order::STATUS_CONFIRMED => ['Confirmed', '#4E6270'],
            Order::STATUS_PACKING => ['Packing', '#6A3737'],
            Order::STATUS_DISPATCHED => ['Dispatched', '#2E5B75'],
            Order::STATUS_DELIVERED => ['Delivered', '#4A5A46'],
            Order::STATUS_CANCELLED => ['Cancelled', '#A89F95'],
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($statuses as $key => [$label, $hex]) {
            $val = (int) ($counts[$key] ?? 0);
            if ($val > 0 || empty($counts)) {
                $labels[] = $label;
                $data[] = $val;
                $colors[] = $hex;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Orders',
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderColor' => '#FCFBF8',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
