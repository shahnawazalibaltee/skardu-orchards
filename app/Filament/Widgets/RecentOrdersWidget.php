<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrdersWidget extends TableWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Recent Harvest Orders';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest('placed_at')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('order_number')->label('Order #')->weight('bold'),
                TextColumn::make('customer_name')->label('Customer'),
                TextColumn::make('shipping_city')->label('City'),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Order::paymentStatusLabels()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Order::PAYMENT_PAID => 'success',
                        Order::PAYMENT_AWAITING_VERIFICATION => 'warning',
                        Order::PAYMENT_REFUNDED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('order_status')
                    ->label('Fulfillment')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Order::orderStatusLabels()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Order::STATUS_DELIVERED => 'success',
                        Order::STATUS_DISPATCHED, Order::STATUS_CONFIRMED => 'info',
                        Order::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('total_pkr')->label('Total')->money('PKR', divideBy: 1),
                TextColumn::make('placed_at')->label('Placed')->since(),
            ])
            ->recordActions([
                Action::make('manage')
                    ->label('Manage')
                    ->icon('heroicon-o-arrow-right')
                    ->url(fn (Order $record) => "/admin/orders/{$record->id}/edit"),
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon('heroicon-o-printer')
                    ->url(fn (Order $record) => route('admin.orders.invoice', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
