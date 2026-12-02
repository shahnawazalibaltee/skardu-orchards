<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Order;
use App\Models\User;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer Order Activity Summary')
                ->columns(4)
                ->visible(fn (?User $record) => $record !== null)
                ->schema([
                    Placeholder::make('total_orders_stat')
                        ->label('Total Orders')
                        ->content(fn (User $record) => (string) Order::forCustomer($record->id, $record->email, $record->phone)->count()),
                    Placeholder::make('delivered_orders_stat')
                        ->label('Delivered')
                        ->content(fn (User $record) => (string) Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', Order::STATUS_DELIVERED)->count()),
                    Placeholder::make('cancelled_orders_stat')
                        ->label('Cancelled')
                        ->content(fn (User $record) => (string) Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', Order::STATUS_CANCELLED)->count()),
                    Placeholder::make('lifetime_spend_stat')
                        ->label('Lifetime Spend')
                        ->content(fn (User $record) => 'PKR ' . number_format((int) Order::forCustomer($record->id, $record->email, $record->phone)->where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr'))),
                ]),

            Section::make('Customer / Staff Profile')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                    TextInput::make('phone')->maxLength(32),
                    TextInput::make('password')
                        ->password()
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create'),
                    Toggle::make('is_admin')->label('Administrator Access'),
                ]),
        ]);
    }
}
