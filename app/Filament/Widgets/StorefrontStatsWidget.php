<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StorefrontStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $actionRequired = Order::whereIn('order_status', [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_PACKING,
        ])->count();
        $inTransit = Order::where('order_status', Order::STATUS_DISPATCHED)->count();

        $activeOrders = Order::where('order_status', '!=', Order::STATUS_CANCELLED);
        $activeCount = (clone $activeOrders)->count();
        $grossOrderValue = (int) (clone $activeOrders)->sum('total_pkr');
        $paidRevenue = (int) Order::where('payment_status', Order::PAYMENT_PAID)
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_pkr');
        $avgOrder = $activeCount > 0 ? (int) round($grossOrderValue / $activeCount) : 0;

        $activeVariants = ProductVariant::where('is_active', true)->count();
        $lowStockCount = ProductVariant::where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        $openInquiries = Inquiry::where('status', 'new')->count();
        $subscribers = NewsletterSubscriber::where('is_active', true)->count();

        return [
            Stat::make('Orders to Fulfill', (string) $actionRequired)
                ->description("{$inTransit} dispatched · {$activeCount} total active")
                ->descriptionIcon('heroicon-m-truck')
                ->color($actionRequired > 0 ? 'warning' : 'success')
                ->url('/admin/orders'),

            Stat::make('Gross Harvest Revenue', 'PKR ' . number_format($grossOrderValue))
                ->description('PKR ' . number_format($paidRevenue) . ' paid · Avg PKR ' . number_format($avgOrder))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->url('/admin/orders'),

            Stat::make('Inventory Alerts', $lowStockCount > 0 ? "{$lowStockCount} Low" : 'All Healthy')
                ->description("{$activeVariants} active harvest SKUs monitored")
                ->descriptionIcon($lowStockCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-badge')
                ->color($lowStockCount > 0 ? 'danger' : 'success')
                ->url('/admin/products'),

            Stat::make('Inquiries & Ledger', (string) $openInquiries . ' New')
                ->description("{$subscribers} active newsletter subscribers")
                ->descriptionIcon('heroicon-m-envelope')
                ->color($openInquiries > 0 ? 'warning' : 'success')
                ->url('/admin/inquiries'),
        ];
    }
}
