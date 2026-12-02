<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Order # copied'),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(['customer_name', 'customer_phone', 'customer_email'])
                    ->description(fn (Order $r) => $r->customer_phone),
                TextColumn::make('items_count')
                    ->label('Lots')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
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
                    ->searchable(['courier_name', 'tracking_number'])
                    ->placeholder('Unassigned')
                    ->description(fn (Order $r) => $r->tracking_number ?: null)
                    ->copyable(fn (Order $r) => filled($r->tracking_number))
                    ->copyableState(fn (Order $r) => $r->tracking_number)
                    ->toggleable(),
                TextColumn::make('total_pkr')->label('Total')->money('PKR', divideBy: 1)->sortable()->weight('medium'),
                TextColumn::make('placed_at')->label('Placed')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('order_status')->label('Fulfillment Status')->options(Order::orderStatusLabels()),
                SelectFilter::make('payment_status')->label('Payment Status')->options(Order::paymentStatusLabels()),
                SelectFilter::make('payment_method')->label('Payment Method')->options([
                    'cod' => 'Cash on Delivery (COD)',
                    'bank_transfer' => 'Bank Transfer / IBFT / Raast',
                ]),
            ])
            ->recordActions([
                Action::make('quick_invoice')
                    ->label('')
                    ->tooltip('Print Invoice / Packing Slip')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Order $record) => route('admin.orders.invoice', $record))
                    ->openUrlInNewTab(),

                ActionGroup::make([
                    Action::make('whatsapp_confirm')
                        ->label('Send WhatsApp Confirmation')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->color('warning')
                        ->visible(fn (Order $r) => $r->order_status === Order::STATUS_PENDING && filled($r->whatsappConfirmationUrl()))
                        ->url(fn (Order $r) => $r->whatsappConfirmationUrl())
                        ->openUrlInNewTab(),

                    Action::make('mark_confirmed')
                        ->label('Confirm Order')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->visible(fn (Order $r) => $r->order_status === Order::STATUS_PENDING)
                        ->action(function (Order $record) {
                            app(OrderService::class)->transitionStatus($record, Order::STATUS_CONFIRMED, auth()->user(), 'Verified & confirmed by admin before packing');
                            Notification::make()->title("Order {$record->order_number} confirmed")->success()->send();
                        }),

                    Action::make('mark_packing')
                        ->label('Start Packing')
                        ->icon('heroicon-o-cube')
                        ->color('primary')
                        ->visible(fn (Order $r) => $r->order_status === Order::STATUS_CONFIRMED)
                        ->action(function (Order $record) {
                            app(OrderService::class)->transitionStatus($record, Order::STATUS_PACKING, auth()->user(), 'Hand-graded & moved to packing bench');
                            Notification::make()->title("Order {$record->order_number} moved to Packing")->success()->send();
                        }),

                    Action::make('dispatch')
                        ->label('Dispatch / Add Tracking')
                        ->icon('heroicon-o-truck')
                        ->color('info')
                        ->visible(fn (Order $r) => in_array($r->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PACKING], true))
                        ->form([
                            Select::make('courier_name')->label('Courier Partner')->options(Order::courierOptions())->required()->default('TCS'),
                            TextInput::make('tracking_number')->label('Tracking Number')->required()->placeholder('e.g., 77401928371'),
                            Textarea::make('note')->label('Dispatch Note')->rows(2),
                        ])
                        ->action(function (Order $record, array $data) {
                            app(OrderService::class)->dispatchOrder($record, $data['courier_name'], $data['tracking_number'], auth()->user(), $data['note'] ?? null);
                            Notification::make()->title("Order {$record->order_number} dispatched via {$data['courier_name']}")->success()->send();
                        }),

                    Action::make('deliver')
                        ->label('Mark Delivered')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Order $r) => $r->order_status === Order::STATUS_DISPATCHED)
                        ->form([
                            Toggle::make('mark_paid')
                                ->label('Also mark payment as Paid / Collected')
                                ->default(fn (Order $r) => $r->payment_status !== Order::PAYMENT_PAID),
                            Textarea::make('note')->label('Delivery Note')->rows(2),
                        ])
                        ->action(function (Order $record, array $data) {
                            app(OrderService::class)->markDelivered($record, auth()->user(), (bool) ($data['mark_paid'] ?? false), $data['note'] ?? null);
                            Notification::make()->title("Order {$record->order_number} delivered")->success()->send();
                        }),

                    Action::make('verify_payment')
                        ->label('Verify / Mark Payment Paid')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn (Order $r) => $r->order_status !== Order::STATUS_CANCELLED && $r->payment_status !== Order::PAYMENT_PAID)
                        ->form([
                            Select::make('payment_status')->label('Payment Status')->options(Order::paymentStatusLabels())->default(Order::PAYMENT_PAID)->required(),
                            TextInput::make('payment_reference')->label('Bank / IBFT / Raast / COD Ref')->placeholder('e.g., IBFT-884210'),
                            Toggle::make('auto_confirm')->label('Auto-confirm order if pending')->default(true),
                            Textarea::make('note')->label('Note')->rows(2),
                        ])
                        ->action(function (Order $record, array $data) {
                            app(OrderService::class)->recordPayment($record, $data['payment_status'], auth()->user(), $data['payment_reference'] ?? null, $data['note'] ?? null, (bool) ($data['auto_confirm'] ?? true));
                            Notification::make()->title("Payment updated for {$record->order_number}")->success()->send();
                        }),

                    Action::make('customer_history')
                        ->label('Customer History')
                        ->icon('heroicon-o-user-circle')
                        ->color('primary')
                        ->modalHeading(fn (Order $r) => "Customer Order History — {$r->customer_name}")
                        ->modalWidth('4xl')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalContent(fn (Order $record) => view('filament.orders.customer-history-modal', ['order' => $record])),

                    Action::make('whatsapp_customer')
                        ->label('Message on WhatsApp')
                        ->icon('heroicon-o-chat-bubble-left-ellipsis')
                        ->color('success')
                        ->visible(fn (Order $r) => filled($r->whatsappUrl()))
                        ->url(fn (Order $r) => $r->whatsappUrl())
                        ->openUrlInNewTab(),

                    Action::make('invoice')
                        ->label('Print Invoice / Packing Slip')
                        ->icon('heroicon-o-printer')
                        ->url(fn (Order $record) => route('admin.orders.invoice', $record))
                        ->openUrlInNewTab(),

                    EditAction::make()->label('Manage Full Order'),

                    Action::make('cancel')
                        ->label('Cancel & Restore Stock')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Order $r) => !in_array($r->order_status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true))
                        ->form([
                            Textarea::make('reason')->label('Cancellation Reason')->required()->rows(2),
                            Toggle::make('restock')->label('Restore deducted stock to inventory')->default(true),
                        ])
                        ->action(function (Order $record, array $data) {
                            app(OrderService::class)->cancelAndRestock($record, auth()->user(), $data['reason'], (bool) ($data['restock'] ?? true));
                            Notification::make()->title("Order {$record->order_number} cancelled & stock updated")->warning()->send();
                        }),
                ])
                    ->label('Actions')
                    ->color('primary')
                    ->button()
                    ->size('sm'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_confirm')
                        ->label('Confirm Selected Orders')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->action(function (Collection $records) {
                            $service = app(OrderService::class);
                            $count = 0;
                            foreach ($records as $order) {
                                if ($order->order_status === Order::STATUS_PENDING) {
                                    $service->transitionStatus($order, Order::STATUS_CONFIRMED, auth()->user(), 'Bulk confirmed by admin');
                                    $count++;
                                }
                            }
                            Notification::make()->title("Confirmed {$count} pending order(s)")->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_packing')
                        ->label('Move Selected to Packing')
                        ->icon('heroicon-o-cube')
                        ->color('primary')
                        ->action(function (Collection $records) {
                            $service = app(OrderService::class);
                            $count = 0;
                            foreach ($records as $order) {
                                if (in_array($order->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
                                    $service->transitionStatus($order, Order::STATUS_PACKING, auth()->user(), 'Moved to packing bench (bulk)');
                                    $count++;
                                }
                            }
                            Notification::make()->title("Moved {$count} order(s) to Packing")->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('export_csv')
                        ->label('Export Selected to Courier CSV')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('gray')
                        ->action(fn (Collection $records) => self::streamOrdersCsv($records->load('items'))),
                ]),
            ]);
    }

    public static function streamOrdersCsv($orders): StreamedResponse
    {
        $filename = 'skardu-orchards-orders-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Order #', 'Placed At', 'Customer Name', 'Phone', 'Email',
                'Address', 'City', 'Province', 'Items Summary',
                'Payment Method', 'Payment Status', 'COD Amount (PKR)',
                'Subtotal (PKR)', 'Shipping (PKR)', 'Total (PKR)',
                'Fulfillment Status', 'Courier', 'Tracking #', 'Gift Note',
            ]);

            foreach ($orders as $order) {
                $itemsSummary = $order->items
                    ->map(fn ($i) => "{$i->quantity}x {$i->product_name} ({$i->weight_label})")
                    ->implode(' | ');
                $codCollect = ($order->payment_method === 'cod' && $order->payment_status !== Order::PAYMENT_PAID)
                    ? $order->total_pkr
                    : 0;

                fputcsv($out, [
                    $order->order_number,
                    $order->placed_at?->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->customer_phone,
                    $order->customer_email,
                    $order->shipping_address,
                    $order->shipping_city,
                    $order->shipping_province,
                    $itemsSummary,
                    strtoupper((string) $order->payment_method),
                    Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status,
                    $codCollect,
                    $order->subtotal_pkr,
                    $order->shipping_pkr,
                    $order->total_pkr,
                    Order::orderStatusLabels()[$order->order_status] ?? $order->order_status,
                    $order->courier_name ?? '',
                    $order->tracking_number ?? '',
                    $order->gift_note ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
