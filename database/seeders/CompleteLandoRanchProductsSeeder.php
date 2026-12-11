<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CompleteLandoRanchProductsSeeder extends Seeder
{
    private $productCategories = [
        // Fruits Category (ID: 45)
        'Fruits' => [
            'ripe green bananas', 'ripe yellow bananas', 'coconut', 'papaya/pawpaw',
            'dragon fruit/pitaya', 'peach fruit', 'pomegranate', 'thomsons seedless fruit',
            'green bananas (matoke)', 'ripe pineapples', 'raw pineapples', 'green bananas/matoke',
            'zambarau fruit/java plum/black plum', 'jackfruit/fenesi', 'indian gooseberry',
            'lychee', 'tamarind/ukwaju', 'sapodilla', 'soursop', 'peach', 'star apple',
            'sugar apple', 'thorn melon', 'custard apples', 'passion fruits', 'dates',
            'unripe avocado', 'ripe Ouagadougou', 'sweet bananas', 'plantains',
            'wambugu apple', 'golden pure hass kiwi', 'giant hass kiwi',
            'wine grapes-cabernet sauvignon', 'table grapes-thompson seedless',
            'raisin grapes-sultana Thompson seedless'
        ],
        
        // Mango Varieties (ID: 27)
        'Mango Varieties' => [
            'dodo mangoes', 'boribo mangoes', 'batawi mangoes', 'apple mangoes',
            'ngowe mangoes', 'kent mangoes'
        ],
        
        // Vegetables Category (ID: 46)
        'Vegetables' => [
            'white cabbage', 'purple cabbage', 'cucumber', 'brocolli',
            'ripe tomatoes', 'raw tomatoes', 'sorted French beans', 'unsorted French beans',
            'white onions', 'red onions', 'asparagus', 'baby corn', 'baby kales',
            'beetroot', 'brocolli heads', 'butternut', 'carrots', 'cauliflower',
            'eggplants', 'lettuce', 'red cabbage', 'spinanch', 'green bullet chilled',
            'green serenade chilled', 'hard lettuce', 'chinese cabbage', 'chayote',
            'antichoke/karofa', 'celery', 'ball pepper/honours', 'packed tenderstern broccoli',
            'turnip', 'val pabdi', 'packed white button mushrooms', 'white onions',
            'natural pumpkins', 'natural cherry tomatoes', 'broccolli',
            'baby carrot', 'baby lettuce', 'local cucumber', 'limuru broccoli',
            'sliced and packed sukuma wiki', 'packed sugar shape', 'soft lettuce',
            'salad/spring onion(thin)', 'sald /spring onions(thick)', 'ridge gourd(turai/turiya)',
            'red serenade chilled', 'red capsicum', 'yellow capsicum', 'okra(bida)',
            'natural white raddish', 'natural white cabbage', 'natural red raddish',
            'green beans', 'courgette', 'packed sorted sweet corn'
        ],
        
        // Root Vegetables (ID: 53)
        'Root Vegetables' => [
            'Red sweet potatoes', 'brushed potatoes', 'Ginger', 'pumpkin',
            'carrots', 'raw yams', 'tumeric', 'sweet potatoes', 'local ginger',
            'raw maize', 'raw cassava', 'irish potatoes', 'potatoes/waru',
            'potatoes big bucket(for chips)', 'potatoes small bucket (for chips)'
        ],
        
        // Leafy Greens (ID: 54)
        'Leafy Greens' => [
            'cowpeas leaves(kunde)', 'lemon grass', 'mint', 'pumpkin leaves(seveve)',
            'rosemary', 'jute mallow/mrere/mendacious', 'slender leaves/miroo/mito',
            'vine spinach/malabar spinanch/nderema', 'wild.spider flower/sagek/chinsaga/tsisaka/mgagani',
            'African night shade/lisutsa/managu', 'pig weed/amaranthus/mchcha/terere',
            'stinging nettles/upupu/thafai', 'parsley(curly)', 'parsley(flat)',
            'basil', 'banana leaves', 'banana flowers', 'soursop leaves',
            'kanzira/sorel/soro/Ethiopian kale', 'Unsliced sukuma wiki/kales',
            'terere', 'tindola/ivy gourd'
        ],
        
        // Legumes & Beans (ID: 47)
        'Legumes & Beans' => [
            'red beans', 'ndengu/green grams', 'njahi/Black beans', 'nyayo beans',
            'yellow beans', 'rosecoco beans', 'bambara groundnuts/tsimbande',
            'garden/green peas(minji)', 'fenugreek leaves/methi', 'garden peas/mini'
        ],
        
        // Animal Products (ID: 48)
        'Animal Products' => [
            'free range eggs', 'cheese', 'butter', 'Fresh milk-lando milk'
        ],
        
        // Poultry (ID: 57)
        'Poultry' => [
            'free range chicken', 'turkey', 'free range turkey', 'free range chicken',
            'free range duck', 'shimbambala', 'free range rabbit'
        ],
        
        // Livestock (ID: 31)
        'Livestock' => [
            'Goat', 'ram', 'sheep'
        ],
        
        // Fish & Seafood (ID: 52)
        'Fish & Seafood' => [
            'assorted omena/silver cyprinid', 'nile perch/mbuta',
            'tilapia/ngege/singing tilapia graham\'s tilapia'
        ],
        
        // Nuts & Seeds (ID: 49)
        'Nuts & Seeds' => [
            'Raw groundnuts', 'cashew nuts', 'almonds', 'roasted groundnuts',
            'roasted simsim', 'roasted soybeans', 'pumpkin seeds', 'chia seeds'
        ],
        
        // Grains & Flour (ID: 50)
        'Grains & Flour' => [
            'raw soya beans', 'cassava flour', 'unpeeleed sugarcane', 'peeled sugarcane',
            'wheat', 'sorghum flour', 'sorghum porridge', 'green maize with a cob/bhuta',
            'green maize', 'sweet corn'
        ],
        
        // Herbs & Spices (ID: 51)
        'Herbs & Spices' => [
            'green chilli', 'red chilli', 'dhania/dania/coriander', 'white garlic',
            'purple garlic', 'lemon grass', 'imported Chinese garlic', 'tumeric',
            'green lime', 'yellow lime', 'local garlic'
        ],
        
        // Dairy Products (ID: 56)
        'Dairy Products' => [
            'Fresh milk-lando milk', 'cheese', 'butter', 'fresh honey'
        ],
        
        // Processed Foods (ID: 38)
        'Processed Foods' => [
            'roasted groundnuts', 'roasted simsim', 'roasted soybeans',
            'baobab candy/baobab sweets/mabuyu'
        ],
        
        // Beverages (ID: 39)
        'Beverages' => [
            'fresh fruit juice', 'fresh smoothie', 'fresh sugarcane juice'
        ],
        
        // Pre-cut Vegetables (ID: 40)
        'Pre-cut Vegetables' => [
            'chopped sukuma wiki', 'chopped cabbage', 'chopped vegetables'
        ],
        
        // Handicrafts (ID: 42)
        'Handicrafts' => [
            'winnowing tray(uteo)', 'clay pot for storing water', 'clay pot for cooking',
            'horns', 'handwoven bag or basket/kindly', 'kiondo basket/shimuero/kitchen craft woven',
            'wooden cutlery', 'wooden utensils', 'calabash', 'bottle gourd'
        ],
        
        // Flowers (ID: 43)
        'Flowers' => [
            'assorted fresh flowers'
        ]
    ];

    public function run()
    {
        $this->command->info('Starting to seed Lando Ranch products...');
        
        // Get all categories
        $categoryMap = [];
        foreach ($this->productCategories as $categoryName => $products) {
            $category = Category::where('name', $categoryName)->first();
            if ($category) {
                $categoryMap[$categoryName] = $category->id;
                $this->command->info("Found category: {$categoryName} (ID: {$category->id})");
            } else {
                $this->command->error("Category not found: {$categoryName}");
            }
        }

        $productsToInsert = [];
        $productCount = 0;

        foreach ($this->productCategories as $categoryName => $productNames) {
            if (!isset($categoryMap[$categoryName])) {
                $this->command->warn("Skipping {$categoryName} - category ID not found");
                continue;
            }

            $categoryId = $categoryMap[$categoryName];

            foreach ($productNames as $productName) {
                $productCount++;
                
                // Generate unique SKU
                $sku = 'LR' . strtoupper(substr($categoryName, 0, 3)) . 
                       str_pad($productCount, 4, '0', STR_PAD_LEFT);
                
                $slug = Str::slug($productName) . '-' . Str::random(4);
                
                // Price based on category
                $priceMap = [
                    'Fruits' => rand(50, 500),
                    'Vegetables' => rand(30, 300),
                    'Root Vegetables' => rand(40, 400),
                    'Leafy Greens' => rand(20, 200),
                    'Legumes & Beans' => rand(100, 800),
                    'Animal Products' => rand(150, 1200),
                    'Poultry' => rand(500, 3500),
                    'Livestock' => rand(3000, 25000),
                    'Fish & Seafood' => rand(300, 2000),
                    'Nuts & Seeds' => rand(200, 1500),
                    'Grains & Flour' => rand(80, 600),
                    'Herbs & Spices' => rand(40, 400),
                    'Dairy Products' => rand(100, 800),
                    'Processed Foods' => rand(150, 1000),
                    'Beverages' => rand(150, 700),
                    'Pre-cut Vegetables' => rand(80, 500),
                    'Handicrafts' => rand(200, 5000),
                    'Flowers' => rand(150, 1500),
                    'Mango Varieties' => rand(80, 600)
                ];

                $basePrice = $priceMap[$categoryName] ?? rand(100, 800);
                
                // 30% chance of discount
                $discountedPrice = (rand(1, 100) > 70) ? round($basePrice * 0.85, 2) : null;

                // Get description
                $description = $this->getDescription($productName, $categoryName);

                $productsToInsert[] = [
                    'name' => $this->formatProductName($productName),
                    'slug' => $slug,
                    'sku' => $sku,
                    'barcode' => '880' . rand(1000000000, 9999999999),
                    'category_id' => $categoryId,
                    'vendor_id' => 1, // CHANGE THIS TO YOUR VENDOR ID
                    'description' => $description,
                    'price' => $basePrice,
                    'discounted_price' => $discountedPrice,
                    'stock_quantity' => rand(20, 500),
                    'min_stock_threshold' => rand(5, 20),
                    'weight' => rand(0.1, 5.0),
                    'unit' => $this->getUnit($categoryName),
                    'thumbnail' => null,
                    'gallery' => json_encode([]),
                    'attributes' => json_encode([
                        'origin' => 'Lando Ranch',
                        'organic' => true,
                        'certification' => 'Farm Fresh',
                        'harvest_date' => Carbon::now()->subDays(rand(0, 3))->format('Y-m-d'),
                        'storage' => $this->getStorageInstructions($categoryName)
                    ]),
                    'is_featured' => (rand(1, 100) > 85),
                    'is_active' => true,
                    'rating' => rand(35, 50) / 10,
                    'review_count' => rand(0, 150),
                    'sold_count' => rand(0, 1000),
                    'views' => rand(0, 2000),
                    'created_at' => Carbon::now()->subDays(rand(0, 30)),
                    'updated_at' => Carbon::now()
                ];

                // Insert in chunks to manage memory
                if (count($productsToInsert) >= 50) {
                    Product::insert($productsToInsert);
                    $this->command->info("Inserted 50 products...");
                    $productsToInsert = [];
                }
            }
        }

        // Insert remaining products
        if (!empty($productsToInsert)) {
            Product::insert($productsToInsert);
        }

        $this->command->info("✓ Successfully added {$productCount} Lando Ranch products!");
        $this->command->info("Categories used: " . count($categoryMap));
        
        // Show summary
        $this->showProductSummary();
    }

    private function getDescription($productName, $category)
    {
        // Generic descriptions
        $genericDescriptions = [
            'Fruits' => "Fresh, sun-ripened {$productName} from Lando Ranch. Grown organically without pesticides, harvested at peak ripeness for maximum flavor and nutrition. Perfect for fresh eating, juices, or desserts.",
            'Vegetables' => "Crisp, farm-fresh {$productName} harvested daily from Lando Ranch. Grown in rich organic soil, packed with vitamins and minerals. Ideal for salads, cooking, or juicing.",
            'Root Vegetables' => "Nutrient-rich {$productName} grown in the fertile soils of Lando Ranch. Excellent source of complex carbohydrates and fiber. Stores well for extended use.",
            'Leafy Greens' => "Tender, vibrant {$productName} packed with iron, vitamins, and antioxidants. Harvested young for optimal tenderness and flavor.",
            'Legumes & Beans' => "Protein-packed {$productName}, a staple in healthy diets. Slow-dried to preserve nutrients and flavor. Perfect for traditional dishes and soups.",
            'Animal Products' => "Premium quality {$productName} from free-range animals at Lando Ranch. Raised without antibiotics or hormones, fed natural diets.",
            'Poultry' => "Free-range {$productName} raised on natural feed. Humanely treated with access to outdoor spaces for natural behaviors.",
            'Livestock' => "Healthy, pasture-raised {$productName} from Lando Ranch. Grass-fed with supplemental organic feed as needed.",
            'Fish & Seafood' => "Fresh {$productName} from sustainable sources. Carefully handled to maintain freshness and quality.",
            'Nuts & Seeds' => "Crunchy, nutritious {$productName} packed with healthy fats, protein, and minerals. Perfect for snacking or adding to dishes.",
            'Grains & Flour' => "Whole grain {$productName} stone-ground to preserve nutrients. Excellent source of fiber and complex carbohydrates.",
            'Herbs & Spices' => "Aromatic {$productName} with intense flavor and medicinal properties. Grown in our herb garden under optimal conditions.",
            'Dairy Products' => "Creamy, fresh {$productName} from pasture-raised animals. Minimally processed to preserve natural goodness.",
            'Processed Foods' => "Carefully processed {$productName} using traditional methods to enhance flavor while preserving nutrients.",
            'Beverages' => "Freshly prepared {$productName} using ripe fruits and clean water. No added sugars or preservatives.",
            'Handicrafts' => "Handcrafted {$productName} made by local artisans using traditional techniques and natural materials.",
            'Flowers' => "Freshly cut {$productName} from our flower gardens. Brighten any space with natural beauty.",
            'Mango Varieties' => "Juicy, sweet {$productName} grown in Lando Ranch's mango orchards. Each variety selected for exceptional flavor and texture."
        ];

        return $genericDescriptions[$category] ?? "Premium quality {$productName} from Lando Ranch. Grown with care using sustainable farming practices.";
    }

    private function formatProductName($name)
    {
        // Capitalize first letter of each word
        $name = str_replace('/', ' / ', $name);
        $name = ucwords(strtolower($name));
        $name = str_replace(' / ', '/', $name);
        
        // Handle special cases
        $name = str_replace('Sukuma Wiki', 'Sukuma wiki', $name);
        $name = str_replace('Dhania', 'Dhania', $name);
        
        return $name;
    }

    private function getUnit($category)
    {
        $units = [
            'Fruits' => 'kg',
            'Vegetables' => 'kg',
            'Root Vegetables' => 'kg',
            'Leafy Greens' => 'bunch',
            'Legumes & Beans' => 'kg',
            'Animal Products' => 'piece',
            'Poultry' => 'bird',
            'Livestock' => 'animal',
            'Fish & Seafood' => 'kg',
            'Nuts & Seeds' => '100g pack',
            'Grains & Flour' => 'kg',
            'Herbs & Spices' => 'bunch',
            'Dairy Products' => 'liter',
            'Processed Foods' => 'pack',
            'Beverages' => 'bottle',
            'Pre-cut Vegetables' => 'pack',
            'Handicrafts' => 'piece',
            'Flowers' => 'bunch',
            'Mango Varieties' => 'kg'
        ];

        return $units[$category] ?? 'piece';
    }

    private function getStorageInstructions($category)
    {
        $instructions = [
            'Fruits' => 'Store at room temperature until ripe, then refrigerate',
            'Vegetables' => 'Refrigerate in crisper drawer',
            'Leafy Greens' => 'Refrigerate in airtight container with paper towel',
            'Herbs & Spices' => 'Refrigerate in plastic bag or stand in water',
            'Dairy Products' => 'Keep refrigerated at all times',
            'Fish & Seafood' => 'Keep chilled, use within 1-2 days',
            'Poultry' => 'Keep refrigerated or frozen',
            'Grains & Flour' => 'Store in cool, dry place in airtight container'
        ];

        return $instructions[$category] ?? 'Store in cool, dry place';
    }

    private function showProductSummary()
    {
        $this->command->info("\n📊 PRODUCT SUMMARY:");
        $this->command->info("==================");
        
        foreach ($this->productCategories as $categoryName => $products) {
            $count = count($products);
            $this->command->info("{$categoryName}: {$count} products");
        }
        
        $total = array_sum(array_map('count', $this->productCategories));
        $this->command->info("\n📦 TOTAL PRODUCTS: {$total}");
        
        // Verify counts
        $dbCount = Product::where('sku', 'LIKE', 'LR%')->count();
        $this->command->info("📋 Database count (LR products): {$dbCount}");
        
        if ($total === $dbCount) {
            $this->command->info("✅ All products successfully added!");
        } else {
            $this->command->warn("⚠️  Count mismatch: Expected {$total}, Found {$dbCount}");
        }
    }
}
