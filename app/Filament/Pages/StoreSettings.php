<?php

namespace App\Filament\Pages;

use App\Services\SettingService;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * Dynamic Storefront, Contact, Invoice & Payment Settings Page.
 */
class StoreSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Store Settings';

    protected static ?string $title = 'Store Settings';

    protected static string|UnitEnum|null $navigationGroup = 'Store Configuration';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'store-settings';

    protected string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SettingService::all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Contact, Phone & Dispatch Identity')
                    ->description('Updates your live storefront header/footer, Contact & Wholesale pages, confirmation emails, SEO schema, and printable Dispatch Packing Slips.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')
                            ->label('Customer Care Email')
                            ->email()
                            ->required()
                            ->maxLength(160)
                            ->placeholder('hello@skarduorchards.com'),
                        TextInput::make('trade_email')
                            ->label('Wholesale / Trade Email')
                            ->email()
                            ->required()
                            ->maxLength(160)
                            ->placeholder('trade@skarduorchards.com'),
                        TextInput::make('phone')
                            ->label('Primary Phone / WhatsApp Number')
                            ->required()
                            ->maxLength(40)
                            ->placeholder('+92 349 5362692')
                            ->helperText('Shown on Packing Slips, Contact page, Footer, and Google SEO.'),
                        TextInput::make('whatsapp_number')
                            ->label('Dedicated WhatsApp Number (Optional)')
                            ->maxLength(40)
                            ->placeholder('Leave blank to use Primary Phone'),
                        TextInput::make('business_hours')
                            ->label('Customer Care Hours')
                            ->maxLength(120)
                            ->placeholder('Monday – Saturday · 9:00 AM – 6:00 PM PKT'),
                        TextInput::make('origin_address')
                            ->label('Origin / Dispatch Address')
                            ->required()
                            ->maxLength(180)
                            ->placeholder('Skardu, Gilgit-Baltistan, Pakistan'),
                        TextInput::make('coordinates')
                            ->label('Geographic Coordinates & Elevation')
                            ->maxLength(80)
                            ->placeholder('35°17′N 75°38′E · 2,228m')
                            ->columnSpanFull(),
                    ]),

                Section::make('Payments, Bank / IBFT / Raast & Shipping')
                    ->description('Shown on Checkout, Order Confirmation receipts, and printable Dispatch Invoices.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('free_shipping_threshold_pkr')
                            ->label('Free Pakistan Delivery Threshold (PKR)')
                            ->numeric()
                            ->required()
                            ->prefix('PKR')
                            ->helperText('Shown in the top announcement bar and shopping bag progress note.'),
                        Textarea::make('invoice_footer_note')
                            ->label('Printable Packing Slip Footer Note')
                            ->rows(2)
                            ->maxLength(300),
                        Textarea::make('bank_transfer_instructions')
                            ->label('Bank Transfer / IBFT / Raast Instructions')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull()
                            ->placeholder('Bank Name: Meezan Bank | Account Title: SKARDU ORCHARDS | IBAN: PK... | Raast ID: 03XX-XXXXXXX'),
                        Textarea::make('cod_instructions')
                            ->label('Cash on Delivery (COD) Customer Instructions')
                            ->rows(2)
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Storefront Announcement Bar & Social Channels')
                    ->columns(2)
                    ->schema([
                        TextInput::make('announcement_primary')
                            ->label('Announcement Bar — Primary Line (Mobile & Desktop)')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('announcement_secondary')
                            ->label('Announcement Bar — Secondary Line (Desktop)')
                            ->maxLength(120),
                        TextInput::make('instagram_url')
                            ->label('Instagram Profile URL (Optional)')
                            ->url()
                            ->maxLength(200)
                            ->placeholder('https://instagram.com/skarduorchards'),
                        TextInput::make('facebook_url')
                            ->label('Facebook Page URL (Optional)')
                            ->url()
                            ->maxLength(200)
                            ->placeholder('https://facebook.com/skarduorchards'),
                        Toggle::make('whatsapp_concierge_enabled')
                            ->label('Show Floating Quiet WhatsApp Concierge Button on Storefront')
                            ->default(true),
                        TextInput::make('whatsapp_concierge_greeting')
                            ->label('WhatsApp Concierge Pre-Filled Greeting')
                            ->maxLength(240),
                    ]),

                Section::make('Google Search Console & Analytics (SEO)')
                    ->description('Connect Google Search Console for instant indexing and Google Analytics 4 (GA4) to monitor organic search growth.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('google_site_verification')
                            ->label('Google Search Console Verification Code')
                            ->maxLength(160)
                            ->placeholder('Paste the content="..." token from Search Console HTML tag')
                            ->helperText('Emits <meta name="google-site-verification" content="..."> automatically on every page.'),
                        TextInput::make('google_analytics_id')
                            ->label('Google Analytics 4 Measurement ID (Optional)')
                            ->maxLength(32)
                            ->placeholder('G-XXXXXXXXXX')
                            ->helperText('Loads gtag.js asynchronously only when a valid G-XXXXXXX ID is entered.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        SettingService::setMany($state);

        Notification::make()
            ->title('Store settings saved')
            ->body('Your contact details, bank instructions, and invoice details are now live across the entire website.')
            ->success()
            ->send();
    }
}
