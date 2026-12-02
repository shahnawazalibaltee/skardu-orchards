<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('whatsapp_confirm')
                ->label('Send Confirmation (WhatsApp)')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('warning')
                ->visible(fn () => $this->record->order_status === Order::STATUS_PENDING && filled($this->record->whatsappConfirmationUrl()))
                ->url(fn () => $this->record->whatsappConfirmationUrl())
                ->openUrlInNewTab(),

            Action::make('customer_history')
                ->label('Customer History')
                ->icon('heroicon-o-user-circle')
                ->color('gray')
                ->modalHeading(fn () => "Customer Order History — {$this->record->customer_name}")
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(fn () => view('filament.orders.customer-history-modal', ['order' => $this->record])),

            Action::make('record_payment')
                ->label('Record / Verify Payment')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn () => $this->record->order_status !== Order::STATUS_CANCELLED)
                ->fillForm(fn () => [
                    'payment_status' => Order::PAYMENT_PAID,
                    'payment_reference' => $this->record->payment_reference,
                    'auto_confirm' => true,
                ])
                ->form([
                    Select::make('payment_status')
                        ->label('Payment Status')
                        ->options(Order::paymentStatusLabels())
                        ->required(),
                    TextInput::make('payment_reference')
                        ->label('Bank / IBFT / Raast / COD Receipt Reference')
                        ->placeholder('e.g., IBFT-884210 or TCS COD Settlement'),
                    Toggle::make('auto_confirm')
                        ->label('Automatically confirm order if pending')
                        ->default(true),
                    Textarea::make('note')->label('Internal Payment Note')->rows(2),
                ])
                ->action(function (array $data) {
                    app(OrderService::class)->recordPayment(
                        $this->record,
                        $data['payment_status'],
                        auth()->user(),
                        $data['payment_reference'] ?? null,
                        $data['note'] ?? null,
                        (bool) ($data['auto_confirm'] ?? true)
                    );
                    $this->refreshFormData(['payment_status', 'payment_reference', 'paid_at', 'order_status']);
                    Notification::make()->title('Payment status updated')->success()->send();
                }),

            Action::make('dispatch_order')
                ->label('Dispatch / Ship')
                ->icon('heroicon-o-truck')
                ->color('info')
                ->visible(fn () => in_array($this->record->order_status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PACKING], true))
                ->fillForm(fn () => [
                    'courier_name' => $this->record->courier_name ?: 'TCS',
                    'tracking_number' => $this->record->tracking_number,
                ])
                ->form([
                    Select::make('courier_name')
                        ->label('Courier Partner')
                        ->options(Order::courierOptions())
                        ->required()
                        ->searchable(),
                    TextInput::make('tracking_number')
                        ->label('Consignment / Tracking Number')
                        ->required()
                        ->placeholder('e.g., 77401928371'),
                    Textarea::make('note')->label('Dispatch Note (Optional)')->rows(2),
                ])
                ->action(function (array $data) {
                    app(OrderService::class)->dispatchOrder(
                        $this->record,
                        $data['courier_name'],
                        $data['tracking_number'],
                        auth()->user(),
                        $data['note'] ?? null
                    );
                    $this->refreshFormData(['order_status', 'courier_name', 'tracking_number', 'dispatched_at']);
                    Notification::make()->title('Order marked as Dispatched')->success()->send();
                }),

            Action::make('mark_delivered')
                ->label('Mark Delivered')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->record->order_status === Order::STATUS_DISPATCHED)
                ->form([
                    Toggle::make('mark_paid')
                        ->label('Also mark payment as Paid / COD Collected')
                        ->default(fn () => $this->record->payment_status !== Order::PAYMENT_PAID),
                    Textarea::make('note')->label('Delivery Note (Optional)')->rows(2),
                ])
                ->action(function (array $data) {
                    app(OrderService::class)->markDelivered(
                        $this->record,
                        auth()->user(),
                        (bool) ($data['mark_paid'] ?? false),
                        $data['note'] ?? null
                    );
                    $this->refreshFormData(['order_status', 'delivered_at', 'payment_status', 'paid_at']);
                    Notification::make()->title('Order marked as Delivered')->success()->send();
                }),

            Action::make('whatsapp_customer')
                ->label('WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('success')
                ->visible(fn () => filled($this->record->whatsappUrl()))
                ->url(fn () => $this->record->whatsappUrl())
                ->openUrlInNewTab(),

            Action::make('print_invoice')
                ->label('Print Invoice')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => route('admin.orders.invoice', $this->record))
                ->openUrlInNewTab(),

            Action::make('cancel_order')
                ->label('Cancel & Restock')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn () => !in_array($this->record->order_status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true))
                ->form([
                    Textarea::make('reason')->label('Cancellation Reason')->required()->rows(2),
                    Toggle::make('restock')->label('Restore deducted stock to product inventory')->default(true),
                ])
                ->action(function (array $data) {
                    app(OrderService::class)->cancelAndRestock(
                        $this->record,
                        auth()->user(),
                        $data['reason'],
                        (bool) ($data['restock'] ?? true)
                    );
                    $this->refreshFormData(['order_status', 'cancelled_at', 'cancellation_reason']);
                    Notification::make()->title('Order cancelled and inventory updated')->warning()->send();
                }),
        ];
    }
}
