<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic Storefront & Operations Settings Service.
 * Backed by the site_settings table with caching and graceful fallback to config/skardu.php.
 */
class SettingService
{
    private const CACHE_KEY = 'skardu.site_settings';
    private const TTL_SECONDS = 3600;

    public static function defaults(): array
    {
        return [
            'brand_name' => (string) config('skardu.brand_name', 'SKARDU ORCHARDS'),
            'tagline' => (string) config('skardu.tagline', 'From the High Valleys of Baltistan'),
            'contact_email' => (string) config('skardu.contact_email', 'hello@skarduorchards.com'),
            'trade_email' => (string) config('skardu.trade_email', 'trade@skarduorchards.com'),
            'phone' => (string) config('skardu.phone', '+92 (0) 300 000 0000'),
            'whatsapp_number' => '',
            'business_hours' => (string) config('skardu.hours', 'Monday – Saturday · 9:00 AM – 6:00 PM PKT'),
            'origin_address' => (string) config('skardu.origin', 'Skardu, Gilgit-Baltistan, Pakistan'),
            'coordinates' => (string) config('skardu.coordinates', '35°17′N 75°38′E · 2,228m'),
            'free_shipping_threshold_pkr' => (int) config('skardu.shipping.free_threshold_pkr', 6000),
            'cod_instructions' => (string) config('skardu.payments.cod.instructions', ''),
            'bank_transfer_instructions' => (string) config('skardu.payments.bank_transfer.instructions', ''),
            'announcement_primary' => 'Direct from Skardu, Gilgit-Baltistan',
            'announcement_secondary' => 'Naturally Sun-Dried · Unsulfured Harvests',
            'instagram_url' => '',
            'facebook_url' => '',
            'whatsapp_concierge_enabled' => '1',
            'whatsapp_concierge_greeting' => 'Assalam-o-Alaikum SKARDU ORCHARDS, I would like guidance selecting a seasonal harvest or curated gift box.',
            'invoice_footer_note' => 'Thank you for choosing SKARDU ORCHARDS. For freshness care or parcel assistance within 48 hours of delivery, contact our Skardu care desk.',
            'google_site_verification' => (string) env('SKARDU_GOOGLE_SITE_VERIFICATION', 'O-s9RNWfeNTMUCTovZwHR6qKDWbUo91TZnjnhBa3hCM'),
            'google_analytics_id' => '',
        ];
    }

    public static function all(): array
    {
        $defaults = self::defaults();

        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, function () use ($defaults) {
            try {
                if (!Schema::hasTable('site_settings')) {
                    return $defaults;
                }

                $stored = SiteSetting::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return $defaults;
            }

            $merged = $defaults;
            foreach ($defaults as $key => $defaultValue) {
                if (array_key_exists($key, $stored) && $stored[$key] !== null) {
                    $merged[$key] = is_int($defaultValue)
                        ? (int) $stored[$key]
                        : (string) $stored[$key];
                }
            }

            return $merged;
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== '') {
            return $all[$key];
        }

        return $default ?? ($all[$key] ?? null);
    }

    public static function setMany(array $values): void
    {
        $allowedKeys = array_keys(self::defaults());

        foreach ($values as $key => $value) {
            if (!in_array($key, $allowedKeys, true)) {
                continue;
            }
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => is_null($value) ? '' : (string) $value]
            );
        }

        self::flushCache();
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
