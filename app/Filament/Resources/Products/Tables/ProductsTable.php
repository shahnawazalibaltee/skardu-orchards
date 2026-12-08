<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Services\CatalogService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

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
                ToggleColumn::make('is_featured')
                    ->label('Featured')
                    ->sortable()
                    ->afterStateUpdated(function (Product $record, bool $state): void {
                        CatalogService::flushCache();
                        Notification::make()
                            ->title($state ? "{$record->name} marked Featured" : "{$record->name} removed from Featured")
                            ->success()
                            ->send();
                    }),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->sortable()
                    ->afterStateUpdated(function (Product $record, bool $state): void {
                        CatalogService::flushCache();
                        $notice = Notification::make()
                            ->title($state ? "{$record->name} is now Active on store" : "{$record->name} set to Inactive (hidden from store)");
                        ($state ? $notice->success() : $notice->warning())->send();
                    }),
            ])
            ->filters([
                SelectFilter::make('category_id')->relationship('category', 'name')->label('Category'),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All Products')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
                TernaryFilter::make('is_featured')->label('Featured'),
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
                    BulkAction::make('bulk_activate')
                        ->label('Set Selected Active')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (Collection $records): void {
                            $count = 0;
                            foreach ($records as $product) {
                                $product->update(['is_active' => true]);
                                $count++;
                            }
                            CatalogService::flushCache();
                            Notification::make()->title("Activated {$count} product(s)")->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_deactivate')
                        ->label('Set Selected Inactive')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            $count = 0;
                            foreach ($records as $product) {
                                $product->update(['is_active' => false]);
                                $count++;
                            }
                            CatalogService::flushCache();
                            Notification::make()->title("Set {$count} product(s) to Inactive")->warning()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
