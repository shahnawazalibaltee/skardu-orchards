<?php

namespace App\Filament\Resources\ProductReviews;

use App\Filament\Resources\ProductReviews\Pages\CreateProductReview;
use App\Filament\Resources\ProductReviews\Pages\EditProductReview;
use App\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Models\ProductReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ProductReviewResource extends Resource
{
    protected static ?string $model = ProductReview::class;

    protected static ?string $recordTitleAttribute = 'reviewer_name';

    protected static string|UnitEnum|null $navigationGroup = 'Customers & Communications';
    protected static ?int $navigationSort = 3;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static ?string $navigationLabel = 'Customer Reviews';

    public static function getNavigationBadge(): ?string
    {
        $pending = ProductReview::where('is_approved', false)->count();
        return $pending > 0 ? "{$pending} Pending" : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tasting Review Details')
                ->columns(2)
                ->schema([
                    Select::make('product_id')
                        ->relationship('product', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Select::make('rating')
                        ->options([
                            5 => '★★★★★ — 5 / 5 (Exceptional)',
                            4 => '★★★★☆ — 4 / 5 (Very Good)',
                            3 => '★★★☆☆ — 3 / 5 (Good)',
                            2 => '★★☆☆☆ — 2 / 5 (Fair)',
                            1 => '★☆☆☆☆ — 1 / 5 (Poor)',
                        ])
                        ->default(5)
                        ->required(),
                    TextInput::make('reviewer_name')->required()->maxLength(120),
                    TextInput::make('reviewer_city')->placeholder('Islamabad / Lahore / Karachi')->maxLength(80),
                    TextInput::make('reviewer_email')->email()->maxLength(160),
                    TextInput::make('title')->label('Headline')->maxLength(160),
                    Textarea::make('body')->label('Review Notes')->required()->rows(4)->columnSpanFull(),
                    Toggle::make('is_verified_purchase')->label('Verified Buyer Badge'),
                    Toggle::make('is_approved')->label('Approved & Live on Storefront (Emits Google Rating Schema)'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Harvest')
                    ->searchable()
                    ->sortable()
                    ->limit(28),
                TextColumn::make('reviewer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (ProductReview $r) => $r->reviewer_city ?: $r->reviewer_email),
                TextColumn::make('rating')
                    ->badge()
                    ->color(fn (int $state) => $state >= 4 ? 'success' : ($state === 3 ? 'warning' : 'danger'))
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state) . str_repeat('☆', max(0, 5 - $state)))
                    ->sortable(),
                TextColumn::make('body')
                    ->label('Review')
                    ->limit(55)
                    ->description(fn (ProductReview $r) => $r->title ?: null),
                IconColumn::make('is_verified_purchase')->boolean()->label('Verified'),
                IconColumn::make('is_approved')->boolean()->label('Published'),
                TextColumn::make('created_at')->since()->label('Submitted')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')->label('Approval Status'),
                SelectFilter::make('product_id')->relationship('product', 'name')->label('Product'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProductReview $r) => !$r->is_approved)
                    ->action(function (ProductReview $record): void {
                        $record->update(['is_approved' => true]);
                        Notification::make()->title('Review published on storefront & Google JSON-LD updated.')->success()->send();
                    }),
                Action::make('unpublish')
                    ->label('Hide')
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->visible(fn (ProductReview $r) => $r->is_approved)
                    ->action(function (ProductReview $record): void {
                        $record->update(['is_approved' => false]);
                        Notification::make()->title('Review hidden from storefront.')->warning()->send();
                    }),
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
            'index' => ListProductReviews::route('/'),
            'create' => CreateProductReview::route('/create'),
            'edit' => EditProductReview::route('/{record}/edit'),
        ];
    }
}
