<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Order;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->searchable()->placeholder('—'),
                TextColumn::make('matched_orders_count')
                    ->label('Orders')
                    ->badge()
                    ->color('primary')
                    ->state(fn (User $record) => Order::forCustomer($record->id, $record->email, $record->phone)->count()),
                TextColumn::make('delivered_orders_count')
                    ->label('Delivered')
                    ->badge()
                    ->color('success')
                    ->state(fn (User $record) => Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', Order::STATUS_DELIVERED)->count()),
                TextColumn::make('cancelled_orders_count')
                    ->label('Cancelled')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                    ->state(fn (User $record) => Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', Order::STATUS_CANCELLED)->count()),
                TextColumn::make('lifetime_spend')
                    ->label('Lifetime Spend')
                    ->state(fn (User $record) => 'PKR ' . number_format((int) Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr'))),
                IconColumn::make('is_admin')->boolean()->label('Admin'),
                TextColumn::make('created_at')->label('Joined')->date('d M Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('View History'),
            ]);
    }
}
