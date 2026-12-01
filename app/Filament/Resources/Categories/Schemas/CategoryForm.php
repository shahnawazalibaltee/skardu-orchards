<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category Identity')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(120),
                    TextInput::make('local_name')->label('Balti / Local Name')->maxLength(120),
                    TextInput::make('harvest_window')->placeholder('e.g., July – August')->maxLength(100),
                    TextInput::make('elevation')->placeholder('e.g., 2,250m – 2,500m')->maxLength(100),
                    TextInput::make('sort_order')->numeric()->default(0),
                    TextInput::make('tagline')->required()->maxLength(255)->columnSpanFull(),
                    Textarea::make('editorial_intro')->rows(4)->columnSpanFull(),
                    Textarea::make('storage_note')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Media & Visibility')
                ->columns(2)
                ->schema([
                    FileUpload::make('image_path')
                        ->label('Category Photograph')
                        ->disk(config('skardu.media.disk', 'public'))
                        ->directory('categories')
                        ->image()
                        ->required(),
                    TextInput::make('image_alt')->label('Accessible Alt Text')->maxLength(255),
                    Toggle::make('is_active')->default(true),
                ]),
            Section::make('Search Engine Optimization (SEO)')
                ->description('Optional custom Google search title & meta description. Smart Baltistan origin defaults apply if left empty.')
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')
                        ->label('SEO Title (Ideal: 50–60 chars)')
                        ->maxLength(70)
                        ->placeholder('e.g., Unsulfured Dried Apricots from Skardu | SKARDU ORCHARDS'),
                    Textarea::make('meta_description')
                        ->label('Meta Description (Ideal: 140–160 chars)')
                        ->rows(2)
                        ->maxLength(170),
                ]),
        ]);
    }
}
