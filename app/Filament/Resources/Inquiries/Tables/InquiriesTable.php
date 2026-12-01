<?php

namespace App\Filament\Resources\Inquiries\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('name')->searchable()->weight('medium'),
                TextColumn::make('organization')->searchable()->toggleable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'replied' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->options([
                    'contact' => 'Contact',
                    'corporate_gift' => 'Corporate Gifting',
                    'wholesale' => 'Wholesale',
                ]),
                SelectFilter::make('status')->options([
                    'new' => 'New',
                    'reviewed' => 'Reviewed',
                    'replied' => 'Replied',
                    'archived' => 'Archived',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
