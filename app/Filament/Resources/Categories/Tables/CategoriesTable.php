<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('thumb')
                    ->label('')
                    ->state(fn (Category $r) => url($r->image_url))
                    ->square()
                    ->imageSize(48),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Category $r) => $r->local_name ?: null),
                TextColumn::make('harvest_window')->label('Harvest Window'),
                TextColumn::make('elevation')->label('Elevation'),
                TextColumn::make('products_count')->counts('products')->label('Lots')->badge()->color('gray')->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->sortable()
                    ->afterStateUpdated(function (Category $record, bool $state): void {
                        CatalogService::flushCache();
                        $notice = Notification::make()
                            ->title($state ? "{$record->name} is now Active" : "{$record->name} set to Inactive");
                        ($state ? $notice->success() : $notice->warning())->send();
                    }),
                TextColumn::make('sort_order')->sortable()->label('Order'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All Categories')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
            ])
            ->recordActions([
                Action::make('view_storefront')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Category $r) => url($r->slug === 'gift-collections' ? '/gifts' : "/collections/{$r->slug}"))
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
                            foreach ($records as $cat) {
                                $cat->update(['is_active' => true]);
                            }
                            CatalogService::flushCache();
                            Notification::make()->title('Selected categories set to Active')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulk_deactivate')
                        ->label('Set Selected Inactive')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            foreach ($records as $cat) {
                                $cat->update(['is_active' => false]);
                            }
                            CatalogService::flushCache();
                            Notification::make()->title('Selected categories set to Inactive')->warning()->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
