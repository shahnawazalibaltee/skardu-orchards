<?php

namespace App\Filament\Widgets;

use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Inventory Watch — Lowest Stock Variants';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductVariant::query()->with('product')->where('is_active', true)->orderBy('stock_quantity')->limit(6))
            ->paginated(false)
            ->columns([
                TextColumn::make('sku')->label('SKU')->weight('bold'),
                TextColumn::make('product.name')->label('Harvest Lot'),
                TextColumn::make('weight_label')->label('Pack Size'),
                TextColumn::make('price_pkr')->label('Price')->money('PKR', divideBy: 1),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (int $state, ProductVariant $r) => $state <= $r->low_stock_threshold ? 'danger' : 'success'),
            ])
            ->recordActions([
                Action::make('restock')
                    ->label('Add Stock')
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->form([
                        TextInput::make('add_qty')
                            ->label('Units to Add to Inventory')
                            ->numeric()
                            ->minValue(1)
                            ->default(25)
                            ->required(),
                    ])
                    ->action(function (ProductVariant $record, array $data) {
                        $record->increment('stock_quantity', (int) $data['add_qty']);
                        Notification::make()
                            ->title("Added {$data['add_qty']} units to {$record->sku}")
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
