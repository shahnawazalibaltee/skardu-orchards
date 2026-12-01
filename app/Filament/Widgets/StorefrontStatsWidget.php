<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use App\Models\Order;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StorefrontStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalOrders = Order::count();
        $totalRevenue = (int) Order::where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr');
        $lowStockCount = ProductVariant::whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $openInquiries = Inquiry::where('status', 'new')->count();

        return [
            Stat::make('Total Harvest Orders', number_format($totalOrders))
                ->description('Direct & account orders'),
            Stat::make('Gross Order Value', 'PKR ' . number_format($totalRevenue))
                ->description('Excluding cancelled orders'),
            Stat::make('Low Stock Variants', (string) $lowStockCount)
                ->description('At or below alert threshold')
                ->color($lowStockCount > 0 ? 'danger' : 'success'),
            Stat::make('New Inquiries', (string) $openInquiries)
                ->description('Contact, Gifting & Wholesale')
                ->color($openInquiries > 0 ? 'warning' : 'success'),
        ];
    }
}
