<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\DateTimePicker;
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
            Section::make('Order Lifecycle & Payment Control')
                ->description('Use the top action buttons to Record Payment, Dispatch with Courier Tracking, Mark Delivered, or Cancel & Restock with automatic audit logging.')
                ->columns(3)
                ->schema([
                    TextInput::make('order_number')->label('Order #')->disabled(),
                    Select::make('order_status')
                        ->label('Fulfillment Status')
                        ->options(Order::orderStatusLabels())
                        ->required(),
                    Select::make('payment_status')
                        ->label('Payment Status')
                        ->options(Order::paymentStatusLabels())
                        ->required(),
                    Select::make('payment_method')
                        ->label('Payment Method')
                        ->options([
                            'cod' => 'Cash on Delivery (COD)',
                            'bank_transfer' => 'Direct Bank Transfer / IBFT / Raast',
                        ])
                        ->disabled(),
                    TextInput::make('payment_reference')->label('IBFT / Raast / Receipt Ref'),
                    DateTimePicker::make('paid_at')->label('Paid At')->disabled(),
                    Select::make('courier_name')
                        ->label('Courier Partner')
                        ->options(Order::courierOptions())
                        ->searchable(),
                    TextInput::make('tracking_number')->label('Tracking Number'),
                    DateTimePicker::make('dispatched_at')->label('Dispatched At')->disabled(),
                    DateTimePicker::make('delivered_at')->label('Delivered At')->disabled(),
                    TextInput::make('subtotal_pkr')->label('Subtotal')->numeric()->prefix('PKR')->disabled(),
                    TextInput::make('coupon_code')->label('Promo Code')->placeholder('—')->disabled(),
                    TextInput::make('discount_pkr')->label('Promo Discount')->numeric()->prefix('PKR')->disabled(),
                    TextInput::make('shipping_pkr')->label('Shipping')->numeric()->prefix('PKR')->disabled(),
                    TextInput::make('total_pkr')->label('Grand Total')->numeric()->prefix('PKR')->disabled(),
                ]),

            Section::make('Recipient & Pakistan Delivery Details')
                ->columns(2)
                ->schema([
                    TextInput::make('customer_name')->required(),
                    TextInput::make('customer_email')->email()->required(),
                    TextInput::make('customer_phone')->required(),
                    TextInput::make('shipping_zone_label')->label('Shipping Region')->disabled(),
                    TextInput::make('shipping_address')->required()->columnSpanFull(),
                    TextInput::make('shipping_city')->required(),
                    TextInput::make('shipping_province')->required(),
                    Textarea::make('gift_note')->label('Customer Gift Card Note')->rows(2)->columnSpanFull(),
                    Textarea::make('cancellation_reason')->label('Cancellation Reason')->rows(2)->visible(fn ($record) => filled($record?->cancellation_reason))->columnSpanFull(),
                    Textarea::make('admin_notes')->label('Internal Operations Notes')->rows(3)->columnSpanFull(),
                ]),

            Section::make('Ordered Harvest Lots')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->columns(5)
                        ->schema([
                            TextInput::make('sku')->label('SKU')->disabled(),
                            TextInput::make('product_name')->label('Product')->disabled(),
                            TextInput::make('weight_label')->label('Pack')->disabled(),
                            TextInput::make('quantity')->numeric()->disabled(),
                            TextInput::make('line_total_pkr')->label('Line Total')->prefix('PKR')->disabled(),
                            TextInput::make('custom_details')
                                ->label('Custom Box Selection')
                                ->disabled()
                                ->visible(fn ($state) => filled($state))
                                ->columnSpanFull(),
                        ])
                        ->addable(false)
                        ->deletable(false),
                ]),

            Section::make('Fulfillment & Payment Activity Log')
                ->collapsible()
                ->schema([
                    Repeater::make('statusLogs')
                        ->label('Audit Timeline')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            TextInput::make('event_type')->label('Event')->disabled(),
                            TextInput::make('to_status')->label('New Status')->disabled(),
                            TextInput::make('note')->label('Details')->disabled()->columnSpan(2),
                        ])
                        ->addable(false)
                        ->deletable(false),
                ]),
        ]);
    }
}
