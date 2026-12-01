<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone'),
                TextColumn::make('orders_count')->counts('orders')->label('Orders')->sortable(),
                IconColumn::make('is_admin')->boolean()->label('Admin'),
                TextColumn::make('created_at')->date('d M Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
