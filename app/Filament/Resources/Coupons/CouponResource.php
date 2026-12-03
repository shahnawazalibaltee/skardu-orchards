<?php

namespace App\Filament\Resources\Coupons;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Fulfillment';
    protected static ?int $navigationSort = 3;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';
    protected static ?string $navigationLabel = 'Promo Codes';

    public static function getNavigationBadge(): ?string
    {
        $active = Coupon::where('is_active', true)->count();
        return $active > 0 ? (string) $active : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Promo Code Configuration')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Coupon Code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(40)
                        ->placeholder('WELCOME10')
                        ->helperText('Automatically stored in UPPERCASE.'),
                    Select::make('type')
                        ->label('Discount Type')
                        ->options(Coupon::typeLabels())
                        ->default(Coupon::TYPE_PERCENTAGE)
                        ->required()
                        ->live(),
                    TextInput::make('value')
                        ->label('Discount Value')
                        ->numeric()
                        ->default(10)
                        ->required()
                        ->helperText('Enter percentage (e.g. 10 for 10%) or fixed PKR amount. Use 0 for Free Shipping.'),
                    TextInput::make('min_order_pkr')
                        ->label('Minimum Order (PKR)')
                        ->numeric()
                        ->default(0)
                        ->prefix('PKR')
                        ->required(),
                    TextInput::make('max_discount_pkr')
                        ->label('Maximum Discount Cap (PKR)')
                        ->numeric()
                        ->prefix('PKR')
                        ->nullable()
                        ->helperText('Optional ceiling for percentage coupons (leave blank for no cap).'),
                    TextInput::make('usage_limit')
                        ->label('Total Redemption Limit')
                        ->numeric()
                        ->nullable()
                        ->helperText('Leave blank for unlimited uses.'),
                    TextInput::make('description')
                        ->label('Internal Note / Offer Label')
                        ->maxLength(255)
                        ->placeholder('10% welcome privilege on first harvest order')
                        ->columnSpanFull(),
                ]),

            Section::make('Schedule & Status')
                ->columns(3)
                ->schema([
                    DateTimePicker::make('starts_at')->label('Starts At')->nullable(),
                    DateTimePicker::make('expires_at')->label('Expires At')->nullable(),
                    Toggle::make('is_active')->label('Active on Storefront')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->copyable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('type')
                    ->label('Benefit')
                    ->formatStateUsing(fn (Coupon $r) => match ($r->type) {
                        Coupon::TYPE_PERCENTAGE => "{$r->value}% Off" . ($r->max_discount_pkr ? ' (cap PKR ' . number_format($r->max_discount_pkr) . ')' : ''),
                        Coupon::TYPE_FIXED_PKR => 'PKR ' . number_format($r->value) . ' Off',
                        Coupon::TYPE_FREE_SHIPPING => 'Free Delivery',
                        default => $r->type,
                    }),
                TextColumn::make('min_order_pkr')
                    ->label('Min. Order')
                    ->formatStateUsing(fn ($state) => $state > 0 ? 'PKR ' . number_format((int) $state) : 'None')
                    ->sortable(),
                TextColumn::make('used_count')
                    ->label('Redemptions')
                    ->formatStateUsing(fn (Coupon $r) => $r->usage_limit ? "{$r->used_count} / {$r->usage_limit}" : "{$r->used_count} / ∞")
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->date('d M Y')
                    ->placeholder('No expiry')
                    ->sortable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('type')->options(Coupon::typeLabels()),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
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
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
