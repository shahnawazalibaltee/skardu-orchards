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
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'corporate_gift' => 'Corporate Gift',
                        'wholesale' => 'Wholesale',
                        default => 'Contact',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'wholesale' => 'primary',
                        'corporate_gift' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (Inquiry $r) => $r->organization ?: $r->topic),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'warning',
                        'replied' => 'success',
                        'reviewed' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y, H:i')->sortable(),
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
                Action::make('reply_email')
                    ->label('Reply')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('gray')
                    ->url(fn (Inquiry $r) => 'mailto:' . $r->email . '?subject=' . rawurlencode('Re: SKARDU ORCHARDS Inquiry — ' . ($r->topic ?: ucwords(str_replace('_', ' ', (string) $r->type))))),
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
