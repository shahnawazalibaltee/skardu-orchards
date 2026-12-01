# SKARDU ORCHARDS — Full-Stack E-Commerce Platform

**Stack:** Laravel 12 · Vue 3 · Inertia.js · Tailwind CSS v4 · MySQL · Filament v5 · Redis · S3/Cloudinary · Nginx

## Architecture Overview
- **Modular Monolith (Zero Overengineering):** Domain models (`Category`, `Product`, `ProductVariant`, `ShippingZone`, `Order`, `OrderItem`, `CustomerAddress`, `Inquiry`, `NewsletterSubscriber`) paired with four focused services (`CatalogService`, `CartService`, `OrderService`, `MediaService`).
- **Exact Approved Editorial Design:** Every brand token (`#542C2C` Deep Burgundy, `#F7F5F0` Warm Ivory, `#EBE4D8` Natural Cream, `Cormorant Garamond` + `DM Sans`) and unaltered original logo asset preserved faithfully across all 19 Vue 3 Inertia SPA pages.
- **Inventory & Atomic Fulfillment:** Server-side session cart recomputes prices/stock directly from MySQL; checkout executes inside `DB::transaction()` with `lockForUpdate()` to prevent overselling.
- **Pakistani Launch + International Scale:** Native support for Cash on Delivery (COD) and Direct Bank Transfer / IBFT / Raast with configurable regional shipping zones and free-shipping thresholds.
- **Filament Admin (`/admin`):** Manage Categories, Products & Pack Variants/Inventory, Orders (status, payment verification, courier tracking), Shipping Zones, Customers, Inquiries, and Newsletter Subscribers.

## Local Setup & MySQL Configuration
1. Copy `.env.example` to `.env` and configure your MySQL database (`DB_CONNECTION=mysql`, `DB_DATABASE=skardu_orchards`).
2. Run migrations and seed the complete Baltistan catalog + admin account:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
3. Build frontend assets (or run `npm run dev` during active development):
   ```bash
   npm run build
   ```
4. Start the local server:
   ```bash
   php artisan serve
   ```
   - **Storefront:** `http://127.0.0.1:8000`
   - **Filament Admin:** `http://127.0.0.1:8000/admin`
   - **Default Admin Login (change immediately in production):** `admin@skarduorchards.com` / `Skardu@2026!`

## Production Checklist
- **Redis Caching & Sessions:** Set `CACHE_STORE=redis` and `SESSION_DRIVER=redis` in `.env` (uses bundled `predis/predis`). Catalog caches flush automatically on admin edits.
- **Image Management (S3 / Cloudflare R2 / Cloudinary):** Set `SKARDU_MEDIA_DISK=s3` (with `AWS_*` keys) or `SKARDU_MEDIA_DISK=cloudinary` (with `CLOUDINARY_CLOUD_NAME`).
- **Nginx:** Deploy using `deploy/nginx/skardu-orchards.conf` with PHP 8.4-FPM and HTTPS TLS.
- **Optimization:** Run `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`, `event:cache`) and `npm run build` on deploy.
