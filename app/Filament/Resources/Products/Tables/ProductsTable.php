<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('thumb')
                    ->label('')
                    ->state(fn (Product $r) => url($r->primary_image_url))
                    ->square()
                    ->imageSize(48),
                TextColumn::make('name')
                    ->searchable(['name', 'local_name'])
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Product $r) => $r->local_name ?: null),
                TextColumn::make('category.name')->label('Category')->badge()->color('gray')->sortable(),
                TextColumn::make('origin')->limit(32)->toggleable(),
                TextColumn::make('variants_min_price_pkr')
                    ->min('variants', 'price_pkr')
                    ->label('From')
                    ->money('PKR', divideBy: 1)
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('variants_sum_stock_quantity')
                    ->sum('variants', 'stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn ($state) => $state <= 10 ? 'danger' : 'success')
                    ->sortable(),
                IconColumn::make('is_featured')->boolean()->label('Featured'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('category_id')->relationship('category', 'name')->label('Category'),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_active')->label('Published'),
            ])
            ->recordActions([
                Action::make('view_storefront')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Product $r) => url("/products/{$r->slug}"))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
