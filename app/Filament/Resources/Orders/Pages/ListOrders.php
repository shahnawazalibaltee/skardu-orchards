<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_all_csv')
                ->label('Export Courier CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action(fn () => OrdersTable::streamOrdersCsv(
                    Order::with('items')->latest('placed_at')->get()
                )),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Orders')
                ->badge(Order::count()),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_PENDING))
                ->badge(Order::where('order_status', Order::STATUS_PENDING)->count())
                ->badgeColor('warning'),
            'confirmed' => Tab::make('Confirmed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_CONFIRMED))
                ->badge(Order::where('order_status', Order::STATUS_CONFIRMED)->count())
                ->badgeColor('info'),
            'packing' => Tab::make('Packing')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_PACKING))
                ->badge(Order::where('order_status', Order::STATUS_PACKING)->count())
                ->badgeColor('primary'),
            'dispatched' => Tab::make('Dispatched')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_DISPATCHED))
                ->badge(Order::where('order_status', Order::STATUS_DISPATCHED)->count())
                ->badgeColor('info'),
            'delivered' => Tab::make('Delivered')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_DELIVERED))
                ->badge(Order::where('order_status', Order::STATUS_DELIVERED)->count())
                ->badgeColor('success'),
            'unpaid' => Tab::make('Awaiting Payment')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('payment_status', [Order::PAYMENT_PENDING, Order::PAYMENT_AWAITING_VERIFICATION])->where('order_status', '!=', Order::STATUS_CANCELLED))
                ->badge(Order::whereIn('payment_status', [Order::PAYMENT_PENDING, Order::PAYMENT_AWAITING_VERIFICATION])->where('order_status', '!=', Order::STATUS_CANCELLED)->count())
                ->badgeColor('danger'),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('order_status', Order::STATUS_CANCELLED))
                ->badge(Order::where('order_status', Order::STATUS_CANCELLED)->count())
                ->badgeColor('gray'),
        ];
    }
}
