<?php

namespace App\Filament\Widgets;

use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Inventory Watch — Lowest Stock Variants';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductVariant::query()->with('product')->where('is_active', true)->orderBy('stock_quantity')->limit(6))
            ->paginated(false)
            ->columns([
                ImageColumn::make('product_thumb')
                    ->label('')
                    ->state(fn (ProductVariant $r) => $r->product ? url($r->product->primary_image_url) : null)
                    ->square()
                    ->imageSize(40),
                TextColumn::make('sku')->label('SKU')->weight('bold')->copyable(),
                TextColumn::make('product.name')
                    ->label('Harvest Lot')
                    ->description(fn (ProductVariant $r) => $r->product?->origin),
                TextColumn::make('weight_label')->label('Pack Size')->badge()->color('gray'),
                TextColumn::make('price_pkr')->label('Price')->money('PKR', divideBy: 1),
                TextColumn::make('stock_quantity')
                    ->label('In Stock')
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
