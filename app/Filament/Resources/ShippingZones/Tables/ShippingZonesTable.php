<?php

namespace App\Filament\Resources\ShippingZones\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShippingZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('code')->badge(),
                TextColumn::make('name')->searchable()->weight('medium'),
                TextColumn::make('estimated_days')->label('Transit'),
                TextColumn::make('rate_pkr')->label('Rate')->money('PKR', divideBy: 1),
                TextColumn::make('free_shipping_threshold_pkr')->label('Free Over')->money('PKR', divideBy: 1),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
