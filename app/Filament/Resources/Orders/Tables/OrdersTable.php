<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('order_number')->searchable()->sortable()->weight('bold'),
                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('shipping_city')->label('City')->searchable(),
                TextColumn::make('payment_method')->label('Payment')->badge(),
                TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Order::PAYMENT_PAID => 'success',
                        Order::PAYMENT_AWAITING_VERIFICATION => 'warning',
                        Order::PAYMENT_REFUNDED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('order_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Order::STATUS_DELIVERED => 'success',
                        Order::STATUS_DISPATCHED, Order::STATUS_CONFIRMED => 'info',
                        Order::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('total_pkr')->label('Total')->money('PKR', divideBy: 1)->sortable(),
                TextColumn::make('placed_at')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('order_status')->options(Order::orderStatusLabels()),
                SelectFilter::make('payment_status')->options(Order::paymentStatusLabels()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
