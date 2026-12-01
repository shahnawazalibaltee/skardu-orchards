<?php

namespace App\Filament\Resources\Inquiries\Tables;

use App\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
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
                Action::make('mark_replied')
                    ->label('Mark Replied')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Inquiry $r) => $r->status !== 'replied')
                    ->action(function (Inquiry $record) {
                        $record->update(['status' => 'replied']);
                        Notification::make()->title('Inquiry marked as Replied')->success()->send();
                    }),
                EditAction::make(),
            ]);
    }
}
