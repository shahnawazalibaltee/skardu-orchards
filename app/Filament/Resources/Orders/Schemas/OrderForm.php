<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order & Fulfillment Status')
                ->columns(3)
                ->schema([
                    TextInput::make('order_number')->disabled(),
                    Select::make('order_status')
                        ->options(Order::orderStatusLabels())
                        ->required(),
                    Select::make('payment_status')
                        ->options(Order::paymentStatusLabels())
                        ->required(),
                    TextInput::make('payment_method')->disabled(),
                    TextInput::make('payment_reference')->label('IBFT / Raast Slip Reference'),
                    TextInput::make('courier_name')->placeholder('TCS / Leopards / PostEx'),
                    TextInput::make('tracking_number')->placeholder('Courier Tracking ID'),
                    TextInput::make('subtotal_pkr')->numeric()->prefix('PKR')->disabled(),
                    TextInput::make('shipping_pkr')->numeric()->prefix('PKR')->disabled(),
                    TextInput::make('total_pkr')->numeric()->prefix('PKR')->disabled(),
                ]),

            Section::make('Recipient & Pakistan Delivery Details')
                ->columns(2)
                ->schema([
                    TextInput::make('customer_name')->required(),
                    TextInput::make('customer_email')->email()->required(),
                    TextInput::make('customer_phone')->required(),
                    TextInput::make('shipping_zone_label')->disabled(),
                    TextInput::make('shipping_address')->required()->columnSpanFull(),
                    TextInput::make('shipping_city')->required(),
                    TextInput::make('shipping_province')->required(),
                    Textarea::make('gift_note')->rows(2)->columnSpanFull(),
                    Textarea::make('admin_notes')->rows(3)->columnSpanFull(),
                ]),

            Section::make('Ordered Harvest Lots')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            TextInput::make('product_name')->disabled(),
                            TextInput::make('weight_label')->disabled(),
                            TextInput::make('quantity')->numeric()->disabled(),
                            TextInput::make('line_total_pkr')->prefix('PKR')->disabled(),
                        ])
                        ->addable(false)
                        ->deletable(false),
                ]),
        ]);
    }
}
