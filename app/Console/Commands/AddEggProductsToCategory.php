<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Str;

class AddEggProductsToCategory extends Command
{
    protected $signature = 'products:add-eggs-simple';
    protected $description = 'Add all egg products to the Eggs category';

    public function handle()
    {
        $this->info('Adding all egg products...');

        // Get the Eggs category ID 71
        $eggsCategory = Category::find(71);
        
        if (!$eggsCategory) {
            $this->error('Eggs category (ID 71) not found. Please check your database.');
            return 1;
        }

        $this->info("Using Eggs category: {$eggsCategory->name} (ID: {$eggsCategory->id})");

        $products = [

            /* ===================== CHICKEN EGGS - VARIOUS QUANTITIES ===================== */
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 1 Egg',
                'sku' => 'EGG-CHK-001',
                'price' => 25,
                'discount' => 23,
                'qty' => 500,
                'min' => 50,
                'barcode' => '790001000001',
                'desc' => 'Single fresh kienyenji (free-range) chicken egg. Rich in protein and nutrients.',
                'img' => 'products/eggs/chicken-1.jpg',
                'gallery' => ['products/eggs/chicken-1-1.jpg'],
                'weight' => '60g',
                'unit' => 'piece',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 2 Eggs',
                'sku' => 'EGG-CHK-002',
                'price' => 48,
                'discount' => 45,
                'qty' => 400,
                'min' => 40,
                'barcode' => '790001000002',
                'desc' => 'Two fresh kienyenji chicken eggs. Perfect for breakfast.',
                'img' => 'products/eggs/chicken-2.jpg',
                'gallery' => [],
                'weight' => '120g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 3 Eggs',
                'sku' => 'EGG-CHK-003',
                'price' => 70,
                'discount' => 65,
                'qty' => 350,
                'min' => 35,
                'barcode' => '790001000003',
                'desc' => 'Three fresh kienyenji chicken eggs. Ideal for small meals.',
                'img' => 'products/eggs/chicken-3.jpg',
                'gallery' => [],
                'weight' => '180g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 4 Eggs',
                'sku' => 'EGG-CHK-004',
                'price' => 90,
                'discount' => 85,
                'qty' => 300,
                'min' => 30,
                'barcode' => '790001000004',
                'desc' => 'Four fresh kienyenji chicken eggs. Family pack.',
                'img' => 'products/eggs/chicken-4.jpg',
                'gallery' => [],
                'weight' => '240g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 5 Eggs',
                'sku' => 'EGG-CHK-005',
                'price' => 110,
                'discount' => 105,
                'qty' => 280,
                'min' => 28,
                'barcode' => '790001000005',
                'desc' => 'Five fresh kienyenji chicken eggs. Good value pack.',
                'img' => 'products/eggs/chicken-5.jpg',
                'gallery' => [],
                'weight' => '300g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 6 Eggs (Half Dozen)',
                'sku' => 'EGG-CHK-006',
                'price' => 130,
                'discount' => 125,
                'qty' => 250,
                'min' => 25,
                'barcode' => '790001000006',
                'desc' => 'Half dozen fresh kienyenji chicken eggs. Most popular pack.',
                'img' => 'products/eggs/chicken-6.jpg',
                'gallery' => [],
                'weight' => '360g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 7 Eggs',
                'sku' => 'EGG-CHK-007',
                'price' => 150,
                'discount' => 145,
                'qty' => 200,
                'min' => 20,
                'barcode' => '790001000007',
                'desc' => 'Seven fresh kienyenji chicken eggs. Unique quantity pack.',
                'img' => 'products/eggs/chicken-7.jpg',
                'gallery' => [],
                'weight' => '420g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 9 Eggs',
                'sku' => 'EGG-CHK-009',
                'price' => 190,
                'discount' => 185,
                'qty' => 180,
                'min' => 18,
                'barcode' => '790001000009',
                'desc' => 'Nine fresh kienyenji chicken eggs. For larger families.',
                'img' => 'products/eggs/chicken-9.jpg',
                'gallery' => [],
                'weight' => '540g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 10 Eggs',
                'sku' => 'EGG-CHK-010',
                'price' => 210,
                'discount' => 200,
                'qty' => 220,
                'min' => 22,
                'barcode' => '790001000010',
                'desc' => 'Ten fresh kienyenji chicken eggs. Extended use pack.',
                'img' => 'products/eggs/chicken-10.jpg',
                'gallery' => [],
                'weight' => '600g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 12 Eggs (One Dozen)',
                'sku' => 'EGG-CHK-012',
                'price' => 250,
                'discount' => 240,
                'qty' => 300,
                'min' => 30,
                'barcode' => '790001000012',
                'desc' => 'One dozen fresh kienyenji chicken eggs. Standard family pack.',
                'img' => 'products/eggs/chicken-12.jpg',
                'gallery' => ['products/eggs/chicken-12-1.jpg', 'products/eggs/chicken-12-2.jpg'],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 15 Eggs',
                'sku' => 'EGG-CHK-015',
                'price' => 310,
                'discount' => 300,
                'qty' => 150,
                'min' => 15,
                'barcode' => '790001000015',
                'desc' => 'Fifteen fresh kienyenji chicken eggs. Bulk family pack.',
                'img' => 'products/eggs/chicken-15.jpg',
                'gallery' => [],
                'weight' => '900g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 20 Eggs',
                'sku' => 'EGG-CHK-020',
                'price' => 410,
                'discount' => 400,
                'qty' => 120,
                'min' => 12,
                'barcode' => '790001000020',
                'desc' => 'Twenty fresh kienyenji chicken eggs. Large family or small business pack.',
                'img' => 'products/eggs/chicken-20.jpg',
                'gallery' => [],
                'weight' => '1.2kg',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 25 Eggs',
                'sku' => 'EGG-CHK-025',
                'price' => 500,
                'discount' => 490,
                'qty' => 100,
                'min' => 10,
                'barcode' => '790001000025',
                'desc' => 'Twenty-five fresh kienyenji chicken eggs. Commercial pack.',
                'img' => 'products/eggs/chicken-25.jpg',
                'gallery' => [],
                'weight' => '1.5kg',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Kienyenji Chicken Eggs - 30 Eggs',
                'sku' => 'EGG-CHK-030',
                'price' => 590,
                'discount' => 580,
                'qty' => 80,
                'min' => 8,
                'barcode' => '790001000030',
                'desc' => 'Thirty fresh kienyenji chicken eggs. Bulk commercial pack.',
                'img' => 'products/eggs/chicken-30.jpg',
                'gallery' => [],
                'weight' => '1.8kg',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],

            /* ===================== DUCK EGGS ===================== */
            [
                'name' => 'Fresh Duck Eggs - 6 Eggs',
                'sku' => 'EGG-DUK-006',
                'price' => 250,
                'discount' => 240,
                'qty' => 100,
                'min' => 10,
                'barcode' => '790002000006',
                'desc' => 'Half dozen fresh duck eggs. Larger and richer than chicken eggs.',
                'img' => 'products/eggs/duck-6.jpg',
                'gallery' => [],
                'weight' => '450g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Duck Eggs - 12 Eggs',
                'sku' => 'EGG-DUK-012',
                'price' => 480,
                'discount' => 470,
                'qty' => 70,
                'min' => 7,
                'barcode' => '790002000012',
                'desc' => 'One dozen fresh duck eggs. Nutrient-dense with rich flavor.',
                'img' => 'products/eggs/duck-12.jpg',
                'gallery' => [],
                'weight' => '900g',
                'unit' => 'dozen',
                'featured' => true,
                'active' => true
            ],

            /* ===================== QUAIL EGGS ===================== */
            [
                'name' => 'Fresh Quail Eggs - 12 Eggs',
                'sku' => 'EGG-QUA-012',
                'price' => 180,
                'discount' => 170,
                'qty' => 150,
                'min' => 15,
                'barcode' => '790003000012',
                'desc' => 'One dozen fresh quail eggs. Delicate and nutritious.',
                'img' => 'products/eggs/quail-12.jpg',
                'gallery' => [],
                'weight' => '180g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Fresh Quail Eggs - 30 Eggs',
                'sku' => 'EGG-QUA-030',
                'price' => 420,
                'discount' => 410,
                'qty' => 90,
                'min' => 9,
                'barcode' => '790003000030',
                'desc' => 'Thirty fresh quail eggs. Bulk pack for special dishes.',
                'img' => 'products/eggs/quail-30.jpg',
                'gallery' => [],
                'weight' => '450g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],

            /* ===================== ORGANIC EGGS ===================== */
            [
                'name' => 'Organic Free-Range Eggs - 6 Eggs',
                'sku' => 'EGG-ORG-006',
                'price' => 350,
                'discount' => 340,
                'qty' => 120,
                'min' => 12,
                'barcode' => '790004000006',
                'desc' => 'Half dozen certified organic free-range eggs. No antibiotics or hormones.',
                'img' => 'products/eggs/organic-6.jpg',
                'gallery' => [],
                'weight' => '360g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Organic Free-Range Eggs - 12 Eggs',
                'sku' => 'EGG-ORG-012',
                'price' => 650,
                'discount' => 640,
                'qty' => 100,
                'min' => 10,
                'barcode' => '790004000012',
                'desc' => 'One dozen certified organic free-range eggs. Premium quality.',
                'img' => 'products/eggs/organic-12.jpg',
                'gallery' => ['products/eggs/organic-12-1.jpg'],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => true,
                'active' => true
            ],

            /* ===================== BROWN EGGS ===================== */
            [
                'name' => 'Brown Kienyenji Eggs - 6 Eggs',
                'sku' => 'EGG-BRN-006',
                'price' => 150,
                'discount' => 145,
                'qty' => 180,
                'min' => 18,
                'barcode' => '790005000006',
                'desc' => 'Half dozen brown kienyenji eggs. Naturally brown with rich flavor.',
                'img' => 'products/eggs/brown-6.jpg',
                'gallery' => [],
                'weight' => '360g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],
            [
                'name' => 'Brown Kienyenji Eggs - 12 Eggs',
                'sku' => 'EGG-BRN-012',
                'price' => 280,
                'discount' => 270,
                'qty' => 140,
                'min' => 14,
                'barcode' => '790005000012',
                'desc' => 'One dozen brown kienyenji eggs. Popular for nutritional value.',
                'img' => 'products/eggs/brown-12.jpg',
                'gallery' => [],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],

            /* ===================== JUMBO EGGS ===================== */
            [
                'name' => 'Jumbo Chicken Eggs - 6 Eggs',
                'sku' => 'EGG-JMB-006',
                'price' => 180,
                'discount' => 175,
                'qty' => 160,
                'min' => 16,
                'barcode' => '790006000006',
                'desc' => 'Half dozen jumbo chicken eggs. Extra large, perfect for baking.',
                'img' => 'products/eggs/jumbo-6.jpg',
                'gallery' => [],
                'weight' => '450g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Jumbo Chicken Eggs - 12 Eggs',
                'sku' => 'EGG-JMB-012',
                'price' => 350,
                'discount' => 340,
                'qty' => 110,
                'min' => 11,
                'barcode' => '790006000012',
                'desc' => 'One dozen jumbo chicken eggs. Large size with more content.',
                'img' => 'products/eggs/jumbo-12.jpg',
                'gallery' => [],
                'weight' => '900g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],

            /* ===================== TURKEY EGGS ===================== */
            [
                'name' => 'Turkey Eggs - 3 Eggs',
                'sku' => 'EGG-TUR-003',
                'price' => 400,
                'discount' => 390,
                'qty' => 60,
                'min' => 6,
                'barcode' => '790007000003',
                'desc' => 'Three fresh turkey eggs. Very large and rich in flavor.',
                'img' => 'products/eggs/turkey-3.jpg',
                'gallery' => [],
                'weight' => '300g',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Turkey Eggs - 6 Eggs',
                'sku' => 'EGG-TUR-006',
                'price' => 780,
                'discount' => 770,
                'qty' => 40,
                'min' => 4,
                'barcode' => '790007000006',
                'desc' => 'Half dozen fresh turkey eggs. Rare and premium eggs.',
                'img' => 'products/eggs/turkey-6.jpg',
                'gallery' => [],
                'weight' => '600g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],

            /* ===================== GOOSE EGGS ===================== */
            [
                'name' => 'Goose Egg - Single',
                'sku' => 'EGG-GOO-001',
                'price' => 350,
                'discount' => 340,
                'qty' => 30,
                'min' => 3,
                'barcode' => '790008000001',
                'desc' => 'Single fresh goose egg. Equivalent to 3 chicken eggs.',
                'img' => 'products/eggs/goose-1.jpg',
                'gallery' => [],
                'weight' => '200g',
                'unit' => 'piece',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Goose Eggs - 3 Eggs',
                'sku' => 'EGG-GOO-003',
                'price' => 1000,
                'discount' => 980,
                'qty' => 20,
                'min' => 2,
                'barcode' => '790008000003',
                'desc' => 'Three fresh goose eggs. Large and rich, gourmet quality.',
                'img' => 'products/eggs/goose-3.jpg',
                'gallery' => [],
                'weight' => '600g',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],

            /* ===================== GUINEA FOWL EGGS ===================== */
            [
                'name' => 'Guinea Fowl Eggs - 12 Eggs',
                'sku' => 'EGG-GUI-012',
                'price' => 300,
                'discount' => 290,
                'qty' => 80,
                'min' => 8,
                'barcode' => '790009000012',
                'desc' => 'One dozen guinea fowl eggs. Smaller than chicken eggs, richer flavor.',
                'img' => 'products/eggs/guinea-12.jpg',
                'gallery' => [],
                'weight' => '480g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],

            /* ===================== FERTILIZED EGGS ===================== */
            [
                'name' => 'Fertilized Chicken Eggs - 12 Eggs',
                'sku' => 'EGG-FER-012',
                'price' => 300,
                'discount' => 290,
                'qty' => 90,
                'min' => 9,
                'barcode' => '790010000012',
                'desc' => 'One dozen fertilized chicken eggs. For hatching or consumption.',
                'img' => 'products/eggs/fertilized-12.jpg',
                'gallery' => [],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],

            /* ===================== FARM FRESH EGGS ===================== */
            [
                'name' => 'Farm Fresh Eggs - 12 Eggs',
                'sku' => 'EGG-FRM-012',
                'price' => 280,
                'discount' => 270,
                'qty' => 200,
                'min' => 20,
                'barcode' => '790011000012',
                'desc' => 'One dozen farm fresh eggs. Collected daily from local farms.',
                'img' => 'products/eggs/farm-12.jpg',
                'gallery' => ['products/eggs/farm-12-1.jpg'],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => true,
                'active' => true
            ],
            [
                'name' => 'Farm Fresh Eggs - 30 Eggs',
                'sku' => 'EGG-FRM-030',
                'price' => 650,
                'discount' => 640,
                'qty' => 90,
                'min' => 9,
                'barcode' => '790011000030',
                'desc' => 'Thirty farm fresh eggs. Bulk pack of daily collected eggs.',
                'img' => 'products/eggs/farm-30.jpg',
                'gallery' => [],
                'weight' => '1.8kg',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],

            /* ===================== VEGETARIAN EGGS ===================== */
            [
                'name' => 'Vegetarian Fed Eggs - 12 Eggs',
                'sku' => 'EGG-VEG-012',
                'price' => 320,
                'discount' => 310,
                'qty' => 130,
                'min' => 13,
                'barcode' => '790012000012',
                'desc' => 'One dozen vegetarian fed eggs. Hens fed only plant-based feed.',
                'img' => 'products/eggs/vegetarian-12.jpg',
                'gallery' => [],
                'weight' => '720g',
                'unit' => 'dozen',
                'featured' => false,
                'active' => true
            ],

            /* ===================== OMELETTE SPECIAL PACK ===================== */
            [
                'name' => 'Omelette Special Pack - 18 Eggs',
                'sku' => 'EGG-OME-018',
                'price' => 420,
                'discount' => 410,
                'qty' => 100,
                'min' => 10,
                'barcode' => '790013000018',
                'desc' => 'Eighteen fresh eggs specially packed for omelette lovers.',
                'img' => 'products/eggs/omelette-18.jpg',
                'gallery' => [],
                'weight' => '1.08kg',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],

            /* ===================== BAKING SPECIAL PACK ===================== */
            [
                'name' => 'Baking Special Pack - 24 Eggs',
                'sku' => 'EGG-BAK-024',
                'price' => 550,
                'discount' => 540,
                'qty' => 80,
                'min' => 8,
                'barcode' => '790014000024',
                'desc' => 'Twenty-four fresh eggs perfect for baking cakes and pastries.',
                'img' => 'products/eggs/baking-24.jpg',
                'gallery' => [],
                'weight' => '1.44kg',
                'unit' => 'pack',
                'featured' => false,
                'active' => true
            ],

            /* ===================== RESTAURANT PACK ===================== */
            [
                'name' => 'Restaurant Pack - 60 Eggs',
                'sku' => 'EGG-RES-060',
                'price' => 1300,
                'discount' => 1280,
                'qty' => 50,
                'min' => 5,
                'barcode' => '790015000060',
                'desc' => 'Sixty fresh eggs for restaurants, hotels, and catering services.',
                'img' => 'products/eggs/restaurant-60.jpg',
                'gallery' => [],
                'weight' => '3.6kg',
                'unit' => 'pack',
                'featured' => true,
                'active' => true
            ],

            /* ===================== WHOLESALE PACK ===================== */
            [
                'name' => 'Wholesale Pack - 120 Eggs',
                'sku' => 'EGG-WHO-120',
                'price' => 2500,
                'discount' => 2450,
                'qty' => 30,
                'min' => 3,
                'barcode' => '790016000120',
                'desc' => 'One hundred twenty fresh eggs for wholesalers and bulk buyers.',
                'img' => 'products/eggs/wholesale-120.jpg',
                'gallery' => [],
                'weight' => '7.2kg',
                'unit' => 'crate',
                'featured' => false,
                'active' => true
            ],

        ];

        $added = 0;
        $skipped = 0;

        foreach ($products as $p) {
            if (!Product::where('sku', $p['sku'])->exists()) {
                Product::create([
                    'name' => $p['name'],
                    'slug' => Str::slug($p['name']).'-'.uniqid(),
                    'sku' => $p['sku'],
                    'category_id' => $eggsCategory->id, // Using the Eggs category ID 71
                    'price' => $p['price'],
                    'discounted_price' => $p['discount'],
                    'stock_quantity' => $p['qty'],
                    'min_stock_threshold' => $p['min'],
                    'barcode' => $p['barcode'],
                    'description' => $p['desc'],
                    'main_image' => $p['img'],
                    'gallery_images' => json_encode($p['gallery']),
                    'weight' => $p['weight'],
                    'unit' => $p['unit'],
                    'is_featured' => $p['featured'],
                    'is_active' => $p['active'],
                ]);
                $added++;
                $this->info("✅ Added: {$p['name']}");
            } else {
                $skipped++;
                $this->info("⏭️ Skipped (exists): {$p['name']}");
            }
        }

        $this->info("\n✅ Egg Products Summary:");
        $this->info("Added: {$added} new egg products");
        $this->info("Skipped: {$skipped} existing products");
        $this->info("Total egg products in database: " . ($added + $skipped));
        
        // Update the category product count
        $eggProductCount = Product::where('category_id', $eggsCategory->id)->where('is_active', true)->count();
        $this->info("Total active egg products in '{$eggsCategory->name}' category: {$eggProductCount}");

        return 0;
    }
}