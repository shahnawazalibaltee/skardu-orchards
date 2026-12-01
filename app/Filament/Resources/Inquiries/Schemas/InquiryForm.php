<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inquiry Details')
                ->columns(2)
                ->schema([
                    Select::make('type')
                        ->options([
                            'contact' => 'Customer Care Contact',
                            'corporate_gift' => 'Corporate / Eid Gifting',
                            'wholesale' => 'Wholesale & Partnerships',
                        ])
                        ->required(),
                    Select::make('status')
                        ->options([
                            'new' => 'New',
                            'reviewed' => 'Reviewed',
                            'replied' => 'Replied',
                            'archived' => 'Archived',
                        ])
                        ->required(),
                    TextInput::make('name')->required(),
                    TextInput::make('organization'),
                    TextInput::make('email')->email()->required(),
                    TextInput::make('phone'),
                    TextInput::make('location'),
                    TextInput::make('topic'),
                    TextInput::make('estimated_quantity')->numeric(),
                    Textarea::make('message')->rows(4)->columnSpanFull()->required(),
                    Textarea::make('admin_notes')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }
}
