<?php

namespace App\Filament\Resources\JournalPosts;

use App\Filament\Resources\JournalPosts\Pages\CreateJournalPost;
use App\Filament\Resources\JournalPosts\Pages\EditJournalPost;
use App\Filament\Resources\JournalPosts\Pages\ListJournalPosts;
use App\Models\JournalPost;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class JournalPostResource extends Resource
{
    protected static ?string $model = JournalPost::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog & Inventory';
    protected static ?int $navigationSort = 3;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationLabel = 'Orchard Journal';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Editorial Article')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(180),
                    TextInput::make('subtitle')
                        ->maxLength(220)
                        ->columnSpanFull(),
                    Select::make('category')
                        ->options([
                            'Orchard Notes' => 'Orchard Notes',
                            'Provenance' => 'Provenance',
                            'Gifting Guide' => 'Gifting Guide',
                            'Baltistan Craft' => 'Baltistan Craft',
                            'Nutrition & Tasting' => 'Nutrition & Tasting',
                        ])
                        ->default('Orchard Notes')
                        ->required(),
                    TextInput::make('author_name')
                        ->default('Skardu Orchards Editorial')
                        ->maxLength(120),
                    TextInput::make('read_time_minutes')
                        ->label('Read Time (mins)')
                        ->numeric()
                        ->default(4)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published Date')
                        ->default(now()),
                    Textarea::make('excerpt')
                        ->required()
                        ->rows(3)
                        ->maxLength(400)
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Article Body')
                        ->required()
                        ->rows(16)
                        ->helperText('Separate paragraphs with a blank line. Prefix section subheadings with "## " (e.g. "## Why Unsulfured Apricots Darken Naturally").')
                        ->columnSpanFull(),
                ]),

            Section::make('Cover Photography & Publishing')
                ->columns(2)
                ->schema([
                    FileUpload::make('cover_image')
                        ->label('Cover Photograph')
                        ->disk(config('skardu.media.disk', 'public'))
                        ->directory('journal')
                        ->image(),
                    TextInput::make('cover_alt')
                        ->label('Cover Alt Text')
                        ->maxLength(220),
                    Toggle::make('is_published')
                        ->label('Published on /journal & Sitemap')
                        ->default(true),
                ]),

            Section::make('Search Engine Optimization (SEO)')
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')->maxLength(80),
                    Textarea::make('meta_description')->rows(2)->maxLength(180),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('thumb')
                    ->label('')
                    ->state(fn (JournalPost $r) => url($r->cover_image_url))
                    ->square()
                    ->imageSize(48),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(44)
                    ->description(fn (JournalPost $r) => $r->category),
                TextColumn::make('read_time_minutes')
                    ->label('Read')
                    ->suffix(' min'),
                IconColumn::make('is_published')->boolean()->label('Published'),
                TextColumn::make('published_at')->date('d M Y')->label('Date')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Published'),
            ])
            ->recordActions([
                Action::make('view_article')
                    ->label('Read')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (JournalPost $r) => url("/journal/{$r->slug}"))
                    ->openUrlInNewTab(),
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
            'index' => ListJournalPosts::route('/'),
            'create' => CreateJournalPost::route('/create'),
            'edit' => EditJournalPost::route('/{record}/edit'),
        ];
    }
}
