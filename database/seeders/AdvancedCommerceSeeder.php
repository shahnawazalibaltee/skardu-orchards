<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\JournalPost;
use App\Models\Product;
use Illuminate\Database\Seeder;

class AdvancedCommerceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Starter Promotional Codes (Manageable in Filament Admin -> Promo Codes)
        $coupons = [
            [
                'code' => 'WELCOME10',
                'description' => '10% welcome privilege on first Skardu Orchards order (min. PKR 2,500, cap PKR 2,000)',
                'type' => Coupon::TYPE_PERCENTAGE,
                'value' => 10,
                'min_order_pkr' => 2500,
                'max_discount_pkr' => 2000,
                'usage_limit' => null,
                'is_active' => true,
            ],
            [
                'code' => 'FREESHIP',
                'description' => 'Complimentary insured courier delivery anywhere in Pakistan on orders over PKR 3,000',
                'type' => Coupon::TYPE_FREE_SHIPPING,
                'value' => 0,
                'min_order_pkr' => 3000,
                'max_discount_pkr' => null,
                'usage_limit' => null,
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $c) {
            Coupon::firstOrCreate(['code' => $c['code']], $c);
        }

        // 2. Server-Backed Bespoke Gift Box Product for /build-a-box Studio
        $giftCategory = Category::where('slug', 'gift-collections')->first();
        if ($giftCategory) {
            $customBox = Product::firstOrCreate(
                ['slug' => 'custom-baltistan-gift-box'],
                [
                    'category_id' => $giftCategory->id,
                    'name' => 'Bespoke Baltistan Gift Chest',
                    'local_name' => 'Custom Curated Presentation',
                    'origin' => 'Skardu, Shigar, Kharmang & Khaplu Valleys',
                    'harvest_season' => 'Composed Fresh to Order',
                    'tasting_notes' => 'Your personal choice of four or six single-valley Baltistan harvests',
                    'badge' => 'Build Your Own',
                    'attributes' => ['Linen Bookcloth Chest', 'Custom Compartments', 'Handwritten Card'],
                    'short_description' => 'A warm-ivory linen presentation chest filled to order with your chosen Baltistan apricots, walnuts, mulberries, and cherries.',
                    'full_description' => 'Compose your own heirloom presentation box using our Build-a-Box Studio. Each selected harvest compartment is freshly sealed from current-season orchard lots, tucked inside our rigid ivory bookcloth chest, finished with deep-burgundy grosgrain ribbon, and paired with your complimentary stationery card.',
                    'ingredients' => '100% pure single-valley Baltistan harvests according to your compartment selection. Zero sulfur or artificial glazes.',
                    'storage_instructions' => 'Each compartment lot is freshly sealed; keep cool and dry once opened.',
                    'pairing_notes' => 'Pair whole Halman apricots with hand-cracked mountain walnuts and garnet sour cherries for a complete tasting arc.',
                    'primary_image' => 'assets/images/prod-tasting-chest.jpg',
                    'gallery_images' => ['assets/images/prod-tasting-chest.jpg', 'assets/images/cat-gift-collections.jpg'],
                    'image_alt' => 'Bespoke warm-ivory linen Skardu Orchards presentation gift chest',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 14,
                ]
            );

            $customVariants = [
                [
                    'sku' => 'SO-BOX-4C',
                    'weight_label' => '4-Compartment Classic Box (1kg)',
                    'weight_grams' => 1000,
                    'price_pkr' => 7200,
                    'stock_quantity' => 40,
                    'sort_order' => 1,
                ],
                [
                    'sku' => 'SO-BOX-6C',
                    'weight_label' => '6-Compartment Grand Chest (1.5kg)',
                    'weight_grams' => 1500,
                    'price_pkr' => 10800,
                    'stock_quantity' => 25,
                    'sort_order' => 2,
                ],
            ];

            foreach ($customVariants as $v) {
                $customBox->variants()->firstOrCreate(['sku' => $v['sku']], $v);
            }
        }

        // 3. Inaugural Orchard Journal Editorial Articles (SEO + Provenance Authority)
        $posts = [
            [
                'slug' => 'why-unsulfured-baltistan-apricots-are-never-bright-orange',
                'title' => 'Why True Unsulfured Baltistan Apricots Are Never Bright Orange',
                'subtitle' => 'Understanding natural sun-curing, caramelised mountain sugars, and how to tell genuine Halman khubani apart from chemically gassed fruit.',
                'category' => 'Orchard Notes',
                'excerpt' => 'Walk through any commercial market and dried apricots glow neon tangerine. On the stone drying roofs of Shigar and Skardu, real unsulfured fruit cures to warm honey-amber and burnt mahogany.',
                'body' => <<<'TEXT'
In Baltistan, late July arrives with dry afternoon wind off the Karakoram snowfields and intensely clear mountain sunlight. Along the dry-stone terraces of Shigar, Kharmang, and Skardu Valley, families spread freshly hand-pitted Halman apricots across woven willow and reed mats — nothing added, nothing sprayed, nothing hurried.

## What Sulfur Dioxide Actually Does

Bright neon-orange dried apricots found in conventional supermarkets owe their colour to sulfur dioxide (SO2) fumigation. Industrial packers expose fruit to sulfur gas before dehydration so the pigments never oxidise and the apricots can be sold with artificially inflated moisture content and long warehouse shelf lives.

While visually loud, sulfur fumigation leaves a sharp, metallic aftertaste on the palate and strips away the delicate wildflower-honey aromatics that make heirloom Baltistan fruit extraordinary.

## Reading the Colour of Natural Sun-Curing

When an apricot ripens fully on an orchard branch at 2,350 metres and cures gently in clean alpine air, its natural sugars caramelise slowly in the sun. The result is a spectrum of honest orchard tones: deep golden amber, warm copper, and burnished russet. No two pieces look factory-identical — and that quiet variation is your clearest guarantee of purity.

## How to Taste and Store Unsulfured Halman Khubani

Take a whole Halman apricot and tear it open cleanly. You should smell warm apricot nectar and meadow honey rather than sharp vinegar or chemical fumes. Because our lots contain zero synthetic preservatives, keep your resealable pouch in a cool dry pantry during winter, or refrigerate during humid monsoon months in Karachi and Lahore to preserve its tender chew for months.
TEXT,
                'cover_image' => 'assets/images/process-sun-drying.jpg',
                'cover_alt' => 'Naturally sun-dried Baltistan apricots curing on traditional woven reed mats in Skardu sunlight',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 4,
                'meta_title' => 'Why Unsulfured Baltistan Apricots Are Never Bright Orange | SKARDU ORCHARDS',
                'meta_description' => 'Learn why genuine unsulfured Halman apricots from Skardu cure naturally to deep honey-amber and how to identify pure sun-dried fruit in Pakistan.',
                'is_published' => true,
                'published_at' => now()->subDays(14),
            ],
            [
                'slug' => 'skardu-paper-shell-walnuts-altitude-terroir',
                'title' => 'High-Altitude Oil & Sweet Skin: The Story of Skardu Paper-Shell Walnuts',
                'subtitle' => 'Why walnuts harvested above 2,500 metres in Khaplu and Kharmang taste creamy and clean, with almost none of the bitter tannin bite of lowland nuts.',
                'category' => 'Provenance',
                'excerpt' => 'Across the Indus and Shyok gorges, century-old kaghazi walnut trees drink glacial snowmelt and mature slowly through crisp mountain nights — yielding pale, buttery halves prized across Pakistan.',
                'body' => <<<'TEXT'
Most people assume walnuts are supposed to taste slightly bitter and leave a dry, chalky film on the tongue. That sharpness usually comes from two things: lowland heat stress during kernel development, and nuts sitting shelled in warm wholesale warehouses for months until their delicate omega oils oxidise.

## What Altitude Changes Inside the Shell

In the upper valleys of Khaplu (2,600m) and Kharmang (2,500m), walnut trees emerge late into spring and spend summer under intense UV light paired with cool nights. That wide diurnal temperature swing allows the kernel to accumulate rich, sweet natural oils slowly while keeping the papery inner pellicle remarkably mild.

## Hand-Cracked Shortly Before Dispatch

Once October frosts split the green outer husks, our partner orchard families cure whole paper-shell (kaghazi) walnuts in the shell — nature's own protective vault. Rather than buying bulk factory-cracked kernels months ahead, SKARDU ORCHARDS cracks our kernel lots manually in small runs shortly before sealing and courier dispatch.

## The Classic Baltistan Table Pairing

In Skardu homes, guests are almost never served walnuts alone. Tuck a crisp, pale walnut half directly inside the hollow of a whole sun-dried Halman apricot and serve beside lightly steeped green cardamom kahwa. The honeyed chew of the apricot and the creamy snap of high-valley walnut create one of the purest flavour pairings in the Karakoram.
TEXT,
                'cover_image' => 'assets/images/cat-walnuts.jpg',
                'cover_alt' => 'Heirloom thin-shelled Skardu mountain walnuts and pale hand-cracked halves on linen',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 4,
                'meta_title' => 'Skardu Paper-Shell Mountain Walnuts (Kaghazi Akhrot) Guide | SKARDU ORCHARDS',
                'meta_description' => 'Discover why high-altitude Khaplu and Kharmang paper-shell walnuts yield pale, sweet, zero-bitterness kernels hand-cracked shortly before dispatch.',
                'is_published' => true,
                'published_at' => now()->subDays(9),
            ],
            [
                'slug' => 'thoughtful-mountain-gifting-linen-chests-pakistan',
                'title' => 'The Art of Thoughtful Mountain Gifting: From Linen Chests to Harvest Notes',
                'subtitle' => 'How single-valley Baltistan harvests presented in warm-ivory bookcloth became an enduring alternative to forgettable hampers for Eid, weddings, and diplomatic tables.',
                'category' => 'Gifting Guide',
                'excerpt' => 'Luxury gifting should feel quiet, rooted in real place, and genuinely savoured long after the ribbon is untied. Here is how to compose a meaningful Karakoram harvest gift.',
                'body' => <<<'TEXT'
Every Eid, wedding season, and corporate milestone brings the same flood of cellophane-wrapped baskets filled with mass-market sweets and glossy artificial fillers. They look loud for five minutes and rarely leave a lasting impression.

## Provenance Over Ornamentation

At SKARDU ORCHARDS, we designed our gifting studio around a simpler conviction: let the valleys speak. Each rigid box is wrapped in tactile warm-ivory bookcloth linen, tied with deep-burgundy woven grosgrain ribbon, and accompanied by a printed origin card naming the exact elevation and valley behind every compartment.

## Balancing Four Flavours in a Bespoke Chest

When composing your own 4-compartment or 6-compartment box in our Build-a-Box Studio, aim for contrast across texture and sweetness:

- Pair soft, honeyed Whole Halman Apricots with crisp Hand-Cracked Mountain Walnuts.
- Add early-summer White Mulberries from Kachura for delicate toasted-vanilla notes beside tea.
- Anchor the tasting arc with deep-garnet Satpara Sour Cherries for vivid natural acidity.

## Nationwide White-Glove Delivery Across Pakistan

Whether sending a single personal gesture to Islamabad, Lahore, or Karachi, or coordinating forty custom-sleeved executive chests for an annual board gathering, every box travels in crush-resistant protective transit packaging with your complimentary printed stationery message tucked beneath the ribbon.
TEXT,
                'cover_image' => 'assets/images/cat-gift-collections.jpg',
                'cover_alt' => 'Warm-ivory linen Skardu Orchards gift box displaying curated Baltistan harvests',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 3,
                'meta_title' => 'Luxury Dried Fruit & Eid Gifting Guide Pakistan | SKARDU ORCHARDS',
                'meta_description' => 'How to compose bespoke warm-ivory linen gift chests of Baltistan dried apricots, walnuts, mulberries, and cherries for Eid, weddings, and corporate gifting.',
                'is_published' => true,
                'published_at' => now()->subDays(4),
            ],
            [
                'slug' => 'pure-himalayan-shilajit-skardu-purity-guide-pakistan',
                'title' => 'Pure Himalayan Shilajit (Salajeet) from Skardu: Golden vs. Aftabi & 3 Home Purity Tests',
                'subtitle' => 'How high-altitude Karakoram Shilajit is purified with mountain spring water in Baltistan—and how Pakistani buyers can verify authentic resin at home.',
                'category' => 'Wellness & Purity',
                'excerpt' => 'Online markets in Pakistan are flooded with diluted tar and synthetic fillers sold as Salajeet. Learn the real difference between sun-cured Aftabi and Himalayan Golden Shilajit from Skardu.',
                'body' => <<<'TEXT'
High above the river valleys of Skardu, Kharmang, and Shigar—between 3,500 and 4,800 metres in the Karakoram and Himalayan ridges—warm summer sun coaxes mineral-rich organic resin from ancient rock crevices. Locally known for centuries as Salajeet, raw Shilajit is gathered cautiously during brief high-mountain windows and brought down to Baltistan workshops for patient spring-water filtration.

## Aftabi (Sun-Cured) vs. Himalayan Golden Shilajit

Two traditional grades anchor our Himalayan Shilajit collection:

- **Aftabi (Sun-Cured) Shilajit:** After multi-stage spring-water extraction to remove rock grit and sediment, the purified liquor is evaporated gently in open mountain sunlight over several weeks. Aftabi retains deep, earthy alpine notes cherished by traditional patrons.
- **Himalayan Golden Grade Shilajit:** Sourced from select high-elevation mineral veins and refined for clean, glossy resin clarity and high fulvic mineral density—prized by buyers across Islamabad, Lahore, and Karachi seeking consistent daily dissolution.

## Three Reliable Ways to Test Shilajit Purity at Home

Before taking any Shilajit resin bought online in Pakistan, run three simple checks:

1. **Warm Water Solubility Test:** Drop a pea-sized portion into lukewarm water or warm milk. Authentic spring-filtered Shilajit dissolves completely into a smooth golden-brown amber infusion within a few minutes, leaving zero sandy residue at the bottom of the glass.
2. **Temperature Pliability Test:** Genuine resin responds immediately to temperature—softening smoothly between warm fingertips and turning crisp and firm when chilled in the refrigerator.
3. **Clean Aroma & Consistency:** Pure Karakoram Salajeet carries a clean, smoky-mineral alpine scent rather than harsh chemical kerosene odours or sugary syrup stickiness.

## Everyday Dosage & Storage Care

Dissolve a grain-of-rice to pea-sized serving (roughly 250mg–400mg) in warm water, milk, or herbal kahwa once daily, ideally in the morning. Always use a clean dry spoon and keep your amber glass jar tightly sealed at cool room temperature away from direct sunlight.
TEXT,
                'cover_image' => 'assets/images/prod-shilajit-golden.jpg',
                'cover_alt' => 'Pure Himalayan Golden Shilajit resin in an amber glass apothecary jar from Skardu, Baltistan',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 5,
                'meta_title' => 'Pure Himalayan Shilajit (Salajeet) Skardu Purity & Price Guide Pakistan | SKARDU ORCHARDS',
                'meta_description' => 'Learn the difference between Himalayan Golden and sun-cured Aftabi Shilajit from Skardu, plus 3 home purity tests before buying Salajeet online in Pakistan.',
                'is_published' => true,
                'published_at' => now()->subDays(3),
            ],
            [
                'slug' => 'chalghoza-pine-nuts-pakistan-fresh-harvest-guide',
                'title' => 'Kabuli & Baltistan Chalghoza (Pine Nuts): How to Spot Fresh, Oil-Rich Harvests in Pakistan',
                'subtitle' => 'Why genuine current-season Chilgoza commands premium value—and how to tell sweet, buttery mountain pine nuts apart from stale, old-crop stock.',
                'category' => 'Harvest Guide',
                'excerpt' => 'Few winter delicacies in Pakistan rival freshly roasted Chalghoza pine nuts. Here is how our Skardu grading desk selects plump, oil-sweet Kabuli VIP and highland lots.',
                'body' => <<<'TEXT'
Every autumn as crisp mountain cold settles across northern Pakistan, Chalghoza (Chilgoza pine nuts) returns to winter hospitality tables from Peshawar and Islamabad to Lahore and Karachi. Yet because pine nuts are among the rarest wild-harvested tree nuts on earth, knowing how to judge kernel freshness makes all the difference.

## What Distinguishes VIP Grade Chalghoza

Wild Pinus gerardiana cones grow slowly across high dry mountain forests and must be harvested and hand-extracted with great labour. When grading Kabuli VIP and highland Chalghoza lots at SKARDU ORCHARDS, we look for three hallmarks:

- **Uniform Slender Shells with Clean Luster:** Freshly roasted shells crack cleanly between the fingers without crumbling into dusty fragments.
- **Plump Ivory Kernels:** Inside the shell, current-season kernels are creamy ivory and rich in delicate pine-nut oil rather than shrivelled, yellow, or hollow.
- **Clean, Sweet Resinous Finish:** Fresh Chalghoza tastes gently buttery with zero sharp rancidity or musty warehouse aftertaste.

## In-Shell vs. Peeled Pine Nut Kernels

Whole in-shell Chalghoza stays naturally shielded inside its thin shell, making it ideal for leisurely winter evenings beside green kahwa or black tea. Peeled pine nut kernels (Chalghoza Giri) offer immediate culinary versatility—scattered over saffron rice pilafs, folded into traditional halwa, or paired with unsulfured Halman apricots and Skardu walnuts.

## Protecting Natural Pine-Nut Oils at Home

Because pine nuts carry high concentrations of delicate polyunsaturated oils, avoid leaving open bags near kitchen heat. Transfer opened pouches into an airtight glass jar and keep chilled during warmer months to lock in their fresh mountain crunch.
TEXT,
                'cover_image' => 'assets/images/prod-pine-nuts.jpg',
                'cover_alt' => 'Fresh Kabuli VIP Chalghoza pine nuts in slender shells beside ivory kernels',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 4,
                'meta_title' => 'Buy Fresh Chalghoza (Pine Nuts) Online in Pakistan — Grading Guide | SKARDU ORCHARDS',
                'meta_description' => 'How to identify fresh, oil-rich Kabuli VIP and highland Chalghoza pine nuts in Pakistan, compare in-shell vs peeled kernels, and store them properly.',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'slug' => 'cold-pressed-apricot-oil-raw-himalayan-honey-skardu',
                'title' => 'The Baltistan Wellness Pantry: Cold-Pressed Apricot Oil, Raw Mountain Honey & Wild Tumburuk Tea',
                'subtitle' => 'Beyond dried fruit—how high-altitude Skardu households press bitter and sweet apricot kernels, harvest wildflower honey, and steep alpine thyme.',
                'category' => 'Baltistan Pantry',
                'excerpt' => 'In Skardu, nothing from the orchard goes to waste. Discover the traditional mountain craft behind cold-pressed apricot kernel oil, raw Himalayan honey, and wild Tumburuk herbal tea.',
                'body' => <<<'TEXT'
In Baltistan’s mountain economy, an apricot tree feeds a household in more ways than one. Long after summer fruit has been hand-pitted and sun-dried into amber Halman khubani, families crack the saved orchard stones to release delicate inner kernels—pressing them slowly without heat into golden Baltistan apricot oil.

## Cold-Pressed Apricot Kernel, Walnut & Sea Buckthorn Oils

Industrial seed oils rely on high-temperature refining and chemical solvents that strip away natural aroma and vitamin E. Our small-batch Skardu oils—including sweet and bitter apricot kernel oil, walnut oil, and vivid orange sea buckthorn berry oil—are mechanically cold-pressed and packed in protective bottles to preserve their authentic botanical profile for culinary finishing, skin nourishment, and traditional winter wellness.

## Why Real Raw Himalayan Honey Crystallizes

Shoppers across Pakistan often worry when a jar of raw mountain honey turns thick or creamy-solid in December. In truth, natural crystallization is one of the clearest signs that your honey was harvested raw from high-valley blossoms and wild flora without overheating or ultra-filtration. To restore a clear liquid pour, simply rest the sealed glass jar in warm (never boiling) water for a few minutes.

## Steeping Wild Tumburuk Mountain Tea

Foraged from rocky alpine slopes across Skardu and Baltistan, wild Tumburuk (Himalayan mountain thyme) has warmed Karakoram travellers for generations. Steep a pinch of whole shade-dried blossoms in freshly boiled water for four minutes, finish with a spoonful of raw mountain honey, and enjoy alongside traditional walnut-stuffed Balti Kilawo.
TEXT,
                'cover_image' => 'assets/images/prod-apricot-oil.jpg',
                'cover_alt' => 'Cold-pressed golden Baltistan apricot kernel oil beside orchard kernels on natural stone',
                'author_name' => 'Skardu Orchards Editorial',
                'read_time_minutes' => 4,
                'meta_title' => 'Cold-Pressed Skardu Apricot Oil, Raw Himalayan Honey & Tumburuk Tea | SKARDU ORCHARDS',
                'meta_description' => 'Explore authentic cold-pressed Skardu apricot kernel and sea buckthorn oils, raw crystallized mountain honey, and wild Baltistan Tumburuk tea across Pakistan.',
                'is_published' => true,
                'published_at' => now()->subDay(),
            ],
        ];

        foreach ($posts as $post) {
            JournalPost::firstOrCreate(['slug' => $post['slug']], $post);
        }
    }
}
