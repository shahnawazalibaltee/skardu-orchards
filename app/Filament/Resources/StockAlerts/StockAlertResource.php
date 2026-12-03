<?php

namespace App\Filament\Resources\StockAlerts;

use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Mail\BackInStockMail;
use App\Models\StockAlert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

class StockAlertResource extends Resource
{
    protected static ?string $model = StockAlert::class;

    protected static ?string $recordTitleAttribute = 'email';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog & Inventory';
    protected static ?int $navigationSort = 4;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';
    protected static ?string $navigationLabel = 'Back-in-Stock Waitlist';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('variant.product');
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = StockAlert::whereNull('notified_at')->count();
        return $waiting > 0 ? "{$waiting} Waiting" : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('variant.product.name')
                    ->label('Harvest Lot')
                    ->searchable()
                    ->description(fn (StockAlert $r) => $r->variant ? "{$r->variant->weight_label} · SKU {$r->variant->sku}" : 'Removed'),
                TextColumn::make('variant.stock_quantity')
                    ->label('Live Stock')
                    ->badge()
                    ->color(fn ($state) => (int) $state > 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => (int) $state > 0 ? "{$state} in stock" : 'Sold out'),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('notified_at')
                    ->label('Alert Status')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => $state ? 'Notified' : 'Waiting'),
                TextColumn::make('created_at')->since()->label('Requested'),
            ])
            ->filters([
                TernaryFilter::make('notified')
                    ->label('Notification Sent')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('notified_at'),
                        false: fn (Builder $query) => $query->whereNull('notified_at'),
                    ),
            ])
            ->recordActions([
                Action::make('notify_now')
                    ->label('Send Restock Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (StockAlert $r) => $r->notified_at === null && $r->variant !== null)
                    ->action(function (StockAlert $record): void {
                        try {
                            Mail::to($record->email)->send(new BackInStockMail($record->variant));
                            $record->update(['notified_at' => now()]);
                            Notification::make()->title("Back-in-stock email sent to {$record->email}.")->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title("Failed to send email: {$e->getMessage()}")->danger()->send();
                        }
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockAlerts::route('/'),
        ];
    }
}
