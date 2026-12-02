<?php

return [
    'brand_name' => 'SKARDU ORCHARDS',
    'tagline' => 'From the High Valleys of Baltistan',
    'origin' => 'Skardu, Gilgit-Baltistan, Pakistan',
    'coordinates' => '35°17′N 75°38′E · 2,228m',
    'contact_email' => env('SKARDU_CONTACT_EMAIL', 'hello@skarduorchards.com'),
    'trade_email' => env('SKARDU_TRADE_EMAIL', 'trade@skarduorchards.com'),
    'phone' => env('SKARDU_PHONE', '+92 (0) 300 000 0000'),
    'hours' => 'Monday – Saturday · 9:00 AM – 6:00 PM PKT',

    'currency' => [
        'code' => env('SKARDU_CURRENCY', 'PKR'),
        'symbol' => 'PKR',
    ],

    /* Image storage disk: public (local), s3 (AWS S3 / Cloudflare R2 / Spaces), or cloudinary */
    'media' => [
        'disk' => env('SKARDU_MEDIA_DISK', env('FILESYSTEM_DISK', 'public')),
        'cloudinary_cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'cloudinary_base_url' => env('CLOUDINARY_BASE_URL'),
    ],

    'shipping' => [
        'free_threshold_pkr' => (int) env('SKARDU_FREE_SHIPPING_PKR', 6000),
        'provinces' => [
            'Islamabad Capital Territory',
            'Punjab',
            'Sindh',
            'Khyber Pakhtunkhwa',
            'Gilgit-Baltistan',
            'Balochistan',
            'Azad Jammu & Kashmir',
        ],
    ],

    /* Supported Pakistani payment arrangements (zero invented gateway integrations) */
    'payments' => [
        'cod' => [
            'id' => 'cod',
            'name' => 'Cash on Delivery (COD)',
            'badge' => 'Available Nationwide',
            'summary' => 'Pay in cash to the courier upon receiving your sealed SKARDU ORCHARDS parcel anywhere in Pakistan.',
            'instructions' => 'Please keep the exact PKR amount ready upon courier arrival. Our dispatch desk confirms COD orders via phone or SMS prior to handover.',
        ],
        'bank_transfer' => [
            'id' => 'bank_transfer',
            'name' => 'Direct Bank Transfer / IBFT / Raast',
            'badge' => 'Recommended for Gift Orders',
            'summary' => 'Transfer directly via Pakistani mobile banking (IBFT or Raast) quoting your assigned Order Number.',
            'instructions' => env(
                'SKARDU_BANK_INSTRUCTIONS',
                'Account Title: SKARDU ORCHARDS. Our dispatch desk will share official IBFT / Raast transfer details via WhatsApp or email upon order verification. Quote your assigned Order Number on your transfer slip for priority dispatch.'
            ),
        ],
    ],
];
