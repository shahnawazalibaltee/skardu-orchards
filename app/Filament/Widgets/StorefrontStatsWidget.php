<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use App\Models\Order;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StorefrontStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $actionRequired = Order::whereIn('order_status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PACKING])->count();
        $inTransit = Order::where('order_status', Order::STATUS_DISPATCHED)->count();
        $paidRevenue = (int) Order::where('payment_status', Order::PAYMENT_PAID)->where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr');
        $grossOrderValue = (int) Order::where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr');
        $lowStockCount = ProductVariant::where('is_active', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $openInquiries = Inquiry::where('status', 'new')->count();

        return [
            Stat::make('Orders to Fulfill', (string) $actionRequired)
                ->description("{$inTransit} currently dispatched in transit")
                ->color($actionRequired > 0 ? 'warning' : 'success'),
            Stat::make('Gross Order Value', 'PKR ' . number_format($grossOrderValue))
                ->description('PKR ' . number_format($paidRevenue) . ' verified paid'),
            Stat::make('Low Stock Variants', (string) $lowStockCount)
                ->description('SKUs at or below restock alert')
                ->color($lowStockCount > 0 ? 'danger' : 'success'),
            Stat::make('Unread Inquiries', (string) $openInquiries)
                ->description('Contact, Corporate Gifts & Wholesale')
                ->color($openInquiries > 0 ? 'warning' : 'success'),
        ];
    }
}
