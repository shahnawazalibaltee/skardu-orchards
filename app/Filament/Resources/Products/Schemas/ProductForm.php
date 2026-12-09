<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Harvest Identity & Provenance')
                ->columns(2)
                ->schema([
                    Select::make('category_id')
                        ->relationship('category', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    TextInput::make('badge')->placeholder('Signature Harvest / Small Lot')->maxLength(64),
                    TextInput::make('name')
                        ->required()
                        ->maxLength(160)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(160),
                    TextInput::make('local_name')->label('Balti / Local Name')->maxLength(120),
                    TextInput::make('origin')->required()->placeholder('Shigar & Skardu Terraces · 2,350m')->maxLength(160),
                    TextInput::make('harvest_season')->placeholder('Late July Harvest')->maxLength(120),
                    TextInput::make('tasting_notes')->required()->placeholder('Wildflower honey · Soft caramel · Clean finish')->maxLength(255),
                    TagsInput::make('attributes')->placeholder('Unsulfured, Sun-Dried, Hand-Pitted')->columnSpanFull(),
                    Textarea::make('short_description')->required()->rows(2)->columnSpanFull(),
                    Textarea::make('full_description')->required()->rows(4)->columnSpanFull(),
                    Textarea::make('ingredients')->rows(2),
                    Textarea::make('pairing_notes')->rows(2),
                    Textarea::make('storage_instructions')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Pack Variants, PKR Pricing & Inventory')
                ->schema([
                    Repeater::make('variants')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->columns(3)
                        ->schema([
                            TextInput::make('sku')->label('SKU')->required()->maxLength(64),
                            TextInput::make('weight_label')->label('Pack Size')->required()->placeholder('250g'),
                            TextInput::make('weight_grams')->label('Grams')->numeric()->required()->default(250),
                            TextInput::make('price_pkr')->label('Price (PKR)')->numeric()->required()->prefix('PKR'),
                            TextInput::make('stock_quantity')->label('Stock')->numeric()->required()->default(50),
                            Toggle::make('is_active')->label('Active')->default(true),
                        ])
                        ->defaultItems(1)
                        ->addActionLabel('Add Pack Size Variant'),
                ]),

            Section::make('Editorial Media & Visibility')
                ->columns(2)
                ->schema([
                    FileUpload::make('primary_image')
                        ->label('Primary Photograph')
                        ->disk(config('skardu.media.disk', 'public'))
                        ->directory('products')
                        ->image()
                        ->required(),
                    FileUpload::make('gallery_images')
                        ->label('Additional Gallery Photos')
                        ->disk(config('skardu.media.disk', 'public'))
                        ->directory('products/gallery')
                        ->image()
                        ->multiple()
                        ->reorderable(),
                    TextInput::make('image_alt')->label('Accessible Alt Text')->maxLength(255),
                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(fn () => ((int) \App\Models\Product::max('sort_order')) + 1),
                    Toggle::make('is_featured')->label('Feature on Homepage'),
                    Toggle::make('is_active')->label('Published')->default(true),
                ]),

            Section::make('Search Engine Optimization (SEO)')
                ->description('Customize how this harvest appears on Google Search and WhatsApp/social link shares.')
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')
                        ->label('SEO Title (Ideal: 50–60 chars)')
                        ->maxLength(70)
                        ->placeholder('e.g., Buy Whole Sun-Dried Halman Apricots from Skardu | SKARDU ORCHARDS'),
                    Textarea::make('meta_description')
                        ->label('Meta Description (Ideal: 140–160 chars)')
                        ->rows(2)
                        ->maxLength(170),
                ]),
        ]);
    }
}
