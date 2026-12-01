<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Unified Image & Media URL Resolver.
 * Supports local brand assets, S3-compatible storage (AWS S3 / Cloudflare R2 / Spaces),
 * and Cloudinary transformation URLs without coupling frontend views to any vendor.
 */
class MediaService
{
    public static function url(?string $path, array $transforms = []): string
    {
        if (empty($path)) {
            return '/assets/images/hero-orchard-table.jpg';
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        // Bundled brand/campaign assets inside public/assets
        if (Str::startsWith($path, ['assets/', '/assets/'])) {
            return '/' . ltrim($path, '/');
        }

        // Cloudinary CDN mode (when CLOUDINARY_CLOUD_NAME is configured)
        $cloudName = config('skardu.media.cloudinary_cloud_name');
        if (!empty($cloudName) && config('skardu.media.disk') === 'cloudinary') {
            $base = rtrim(
                config('skardu.media.cloudinary_base_url') ?: "https://res.cloudinary.com/{$cloudName}/image/upload",
                '/'
            );
            $transformString = $transforms['cloudinary'] ?? 'f_auto,q_auto';
            return "{$base}/{$transformString}/" . ltrim($path, '/');
        }

        // S3-compatible or local Laravel storage disk
        $disk = config('skardu.media.disk', 'public');
        try {
            return Storage::disk($disk)->url($path);
        } catch (\Throwable) {
            return '/storage/' . ltrim($path, '/');
        }
    }
}
