<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Shipping Zone Rules')
                ->columns(2)
                ->schema([
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(32),
                    TextInput::make('name')->required()->maxLength(150),
                    TextInput::make('estimated_days')->required()->placeholder('3 – 5 working days'),
                    TextInput::make('rate_pkr')->numeric()->required()->prefix('PKR'),
                    TextInput::make('free_shipping_threshold_pkr')->numeric()->required()->prefix('PKR')->default(6000),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_active')->default(true),
                ]),
        ]);
    }
}
