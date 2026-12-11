<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\Category;

class AddSpicesProducts extends Command
{
    protected $signature = 'products:add-spices';
    protected $description = 'Add all spices, herbs, and related products at once';

    public function handle()
    {
        $this->info('Starting to add spice products...');

        $products = [
            // MASALA SPICES (Category ID: 58)
            [
                'name' => 'BEEF MASALA',
                'category_id' => 58,
                'sku' => 'MASA-001',
                'price' => 350,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Special blend of spices for beef dishes. Perfect for marinating and cooking beef stews, roasts, and curries. Enhances flavor and tenderizes meat.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'GITHERI MASALA',
                'category_id' => 58,
                'sku' => 'MASA-002',
                'price' => 300,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Traditional Kenyan spice blend for githeri (mixed beans and corn). Adds authentic flavor to this staple dish.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'CHICKEN MASALA',
                'category_id' => 58,
                'sku' => 'MASA-003',
                'price' => 320,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Aromatic spice blend specially formulated for chicken dishes. Perfect for curries, grilled chicken, and stews.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'PILAU MASALA',
                'category_id' => 58,
                'sku' => 'MASA-004',
                'price' => 350,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Traditional East African pilau spice blend. Creates aromatic, flavorful rice dishes with meat or vegetables.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'TEA MASALA',
                'category_id' => 58,
                'sku' => 'MASA-005',
                'price' => 280,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Chai masala blend for making spiced tea. Contains cardamom, cinnamon, ginger, cloves, and black pepper.',
                'weight' => '50g',
                'unit' => 'packet'
            ],
            [
                'name' => 'DHANA JEERA',
                'category_id' => 58,
                'sku' => 'MASA-006',
                'price' => 300,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Ground coriander and cumin blend. Essential base for many Indian and Kenyan curries and sauces.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'GARAM MASALA',
                'category_id' => 58,
                'sku' => 'MASA-007',
                'price' => 380,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Warm spice blend typically containing cinnamon, cardamom, cloves, cumin, coriander, and black pepper. Used to finish dishes.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'FISH MASALA',
                'category_id' => 58,
                'sku' => 'MASA-008',
                'price' => 320,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Special blend for fish and seafood. Enhances natural flavors without overpowering delicate fish.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'CURRY POWDER',
                'category_id' => 58,
                'sku' => 'MASA-009',
                'price' => 300,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Versatile curry powder blend for general use in curries, soups, and stews.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'TANDOORI MASALA',
                'category_id' => 58,
                'sku' => 'MASA-010',
                'price' => 400,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Bright red spice blend for tandoori-style dishes. Contains paprika, turmeric, cumin, coriander, and other spices.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'CHAAT MASALA',
                'category_id' => 58,
                'sku' => 'MASA-011',
                'price' => 350,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Tangy spice blend for chaat, fruits, salads, and snacks. Contains dried mango powder, black salt, and other spices.',
                'weight' => '100g',
                'unit' => 'packet'
            ],
            [
                'name' => 'BIRYANI MASALA',
                'category_id' => 58,
                'sku' => 'MASA-012',
                'price' => 380,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Special blend for biryani rice dishes. Complex flavor profile perfect for layered rice and meat dishes.',
                'weight' => '100g',
                'unit' => 'packet'
            ],

            // HERBS (Category ID: 51)
            [
                'name' => 'FRESH ROSEMARY SPRIGS',
                'category_id' => 51,
                'sku' => 'HERB-101',
                'price' => 150,
                'stock_quantity' => 50,
                'min_stock_threshold' => 10,
                'description' => 'Fresh rosemary sprigs with aromatic pine-like fragrance. Perfect for roasting meats, potatoes, and breads.',
                'weight' => '20g',
                'unit' => 'bunch'
            ],
            [
                'name' => 'DRIED OREGANO LEAVES',
                'category_id' => 51,
                'sku' => 'HERB-102',
                'price' => 250,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Dried oregano leaves. Essential for Italian, Greek, and Mexican cuisines. Great for pizzas, pasta sauces, and grilled meats.',
                'weight' => '30g',
                'unit' => 'jar'
            ],
            [
                'name' => 'DRY BAY LEAVES',
                'category_id' => 51,
                'sku' => 'HERB-103',
                'price' => 200,
                'stock_quantity' => 80,
                'min_stock_threshold' => 10,
                'description' => 'Whole dried bay leaves. Used to flavor soups, stews, sauces, and rice dishes. Remove before serving.',
                'weight' => '15g',
                'unit' => 'packet'
            ],
            [
                'name' => 'UNTOUCHED MINT',
                'category_id' => 51,
                'sku' => 'HERB-104',
                'price' => 180,
                'stock_quantity' => 60,
                'min_stock_threshold' => 10,
                'description' => 'Fresh mint leaves. Perfect for teas, cocktails, salads, chutneys, and garnishes.',
                'weight' => '25g',
                'unit' => 'bunch'
            ],
            [
                'name' => 'DRIED THYME',
                'category_id' => 51,
                'sku' => 'HERB-105',
                'price' => 280,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Dried thyme leaves. Earthy flavor perfect for stews, soups, roasted meats, and vegetable dishes.',
                'weight' => '25g',
                'unit' => 'jar'
            ],
            [
                'name' => 'DRIED ROSEMARY LEAVES',
                'category_id' => 51,
                'sku' => 'HERB-106',
                'price' => 300,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Dried rosemary leaves. Concentrated flavor for meats, breads, and roasted vegetables when fresh is not available.',
                'weight' => '25g',
                'unit' => 'jar'
            ],
            [
                'name' => 'FRESH BASIL LEAVES',
                'category_id' => 51,
                'sku' => 'HERB-107',
                'price' => 200,
                'stock_quantity' => 70,
                'min_stock_threshold' => 10,
                'description' => 'Fresh sweet basil leaves. Essential for Italian dishes, pesto, salads, and garnishes.',
                'weight' => '30g',
                'unit' => 'bunch'
            ],
            [
                'name' => 'DRIED BASIL LEAVES',
                'category_id' => 51,
                'sku' => 'HERB-108',
                'price' => 250,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Dried basil leaves. Convenient alternative to fresh basil for sauces, soups, and Italian dishes.',
                'weight' => '25g',
                'unit' => 'jar'
            ],

            // MIXED SPICES (Category ID: 59)
            [
                'name' => 'MIXED SPICES (MCHANGANYIKO WA VIUNGO)',
                'category_id' => 59,
                'sku' => 'MIX-001',
                'price' => 450,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Traditional Kenyan mixed spice blend containing cinnamon, coriander, nutmeg, cardamom, cloves, and ginger. Versatile all-purpose spice mix.',
                'weight' => '100g',
                'unit' => 'packet'
            ],

            // SEASONINGS (Category ID: 60)
            [
                'name' => 'SALAD SEASONING',
                'category_id' => 60,
                'sku' => 'SEAS-001',
                'price' => 320,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Perfect blend of paprika, black pepper, oregano, parsley, garlic, onion, and salt. Specifically formulated to enhance salads.',
                'weight' => '80g',
                'unit' => 'shaker'
            ],

            // MSG (Create new category or use Category ID: 51)
            [
                'name' => 'UMAMI SEASONING',
                'category_id' => 51, // or create new MSG category
                'sku' => 'MSG-001',
                'price' => 280,
                'stock_quantity' => 100,
                'min_stock_threshold' => 10,
                'description' => 'Flavor enhancer that adds umami (savory) taste to dishes. Use sparingly to boost flavors in soups, stews, and sauces.',
                'weight' => '100g',
                'unit' => 'packet'
            ],

            // ROYCO/STOCK CUBES (Category ID: 38 - Processed Foods)
            [
                'name' => 'KNORR AROMAT',
                'category_id' => 38,
                'sku' => 'STCK-001',
                'price' => 150,
                'stock_quantity' => 200,
                'min_stock_threshold' => 20,
                'description' => 'Universal seasoning for all dishes. Enhances natural flavors of meat, vegetables, soups, and sauces.',
                'weight' => '125g',
                'unit' => 'jar'
            ],
            [
                'name' => 'KNORR CUBES (GREEN PACKET) - BEEF FLAVOURED',
                'category_id' => 38,
                'sku' => 'STCK-002',
                'price' => 50,
                'stock_quantity' => 300,
                'min_stock_threshold' => 30,
                'description' => 'Beef flavored stock cubes. Convenient way to add rich beef flavor to soups, stews, sauces, and rice dishes.',
                'weight' => '10g',
                'unit' => 'packet (6 cubes)'
            ],
            [
                'name' => 'KNORR CUBES (YELLOW PACKET) - BEEF, BEEF CHILLI, CHICKEN FLAVOURS',
                'category_id' => 38,
                'sku' => 'STCK-003',
                'price' => 50,
                'stock_quantity' => 300,
                'min_stock_threshold' => 30,
                'description' => 'Assorted stock cubes in beef, beef chilli, and chicken flavors. Versatile for various dishes.',
                'weight' => '10g',
                'unit' => 'packet (6 cubes)'
            ],
            [
                'name' => 'MAGGI STAR CUBES',
                'category_id' => 38,
                'sku' => 'STCK-004',
                'price' => 50,
                'stock_quantity' => 300,
                'min_stock_threshold' => 30,
                'description' => 'Original Maggi seasoning cubes. Classic flavor enhancer for African and international dishes.',
                'weight' => '10g',
                'unit' => 'packet (6 cubes)'
            ],
        ];

        $createdCount = 0;
        foreach ($products as $productData) {
            // Check if product already exists
            if (!Product::where('sku', $productData['sku'])->exists()) {
                $product = new Product();
                $product->name = $productData['name'];
                $product->category_id = $productData['category_id'];
                $product->sku = $productData['sku'];
                $product->price = $productData['price'];
                $product->stock_quantity = $productData['stock_quantity'];
                $product->min_stock_threshold = $productData['min_stock_threshold'];
                $product->description = $productData['description'];
                $product->weight = $productData['weight'];
                $product->unit = $productData['unit'];
                $product->is_active = true;
                $product->is_featured = false;
                $product->barcode = 'SPICE' . rand(100000, 999999);
                $product->slug = \Str::slug($productData['name'] . '-' . uniqid());
                
                $product->save();
                $createdCount++;
                $this->info('Added: ' . $productData['name']);
            } else {
                $this->warn('Skipped (already exists): ' . $productData['name']);
            }
        }

        $this->info("Successfully added {$createdCount} new products!");
        $this->info('Total products attempted: ' . count($products));
        
        return 0;
    }
}