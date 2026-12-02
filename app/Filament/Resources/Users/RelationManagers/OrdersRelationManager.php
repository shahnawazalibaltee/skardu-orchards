<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Customer Order History (Account + Matched Email / Phone)';

    public function table(Table $table): Table
    {
        /** @var User $owner */
        $owner = $this->getOwnerRecord();

        return $table
            ->query(
                Order::query()
                    ->withCount('items')
                    ->forCustomer($owner->id, $owner->email, $owner->phone)
                    ->latest('placed_at')
            )
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->weight('bold')
                    ->copyable(),
                TextColumn::make('items_count')
                    ->label('Lots')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('shipping_city')->label('City')->searchable(),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'bank_transfer' ? 'Bank / IBFT' : 'COD')
                    ->color(fn (string $state) => $state === 'bank_transfer' ? 'info' : 'gray'),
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
                        Order::STATUS_DISPATCHED => 'info',
                        Order::STATUS_PACKING => 'primary',
                        Order::STATUS_CONFIRMED => 'info',
                        Order::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('courier_name')
                    ->label('Courier / Tracking')
                    ->placeholder('Unassigned')
                    ->description(fn (Order $record) => $record->tracking_number ?: null),
                TextColumn::make('total_pkr')
                    ->label('Total')
                    ->money('PKR', divideBy: 1)
                    ->weight('medium'),
                TextColumn::make('placed_at')
                    ->label('Placed')
                    ->dateTime('d M Y, H:i'),
            ])
            ->recordActions([
                Action::make('manage_order')
                    ->label('Manage')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (Order $record) => "/admin/orders/{$record->id}/edit"),
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $record) => route('admin.orders.invoice', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
