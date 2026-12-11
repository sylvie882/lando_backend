<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Illuminate\Support\Str;

class AddBabyProducts extends Command
{
    protected $signature = 'products:add-baby';
    protected $description = 'Add ALL baby products with full product form fields';

    public function handle()
    {
        $this->info('Adding ALL baby products (full fields)...');

        /* -------------------------------------------------------
         | CATEGORY IDS (MATCH YOUR DATABASE)
         ------------------------------------------------------- */
        // From your database output, "Baby Products" has ID 70
        // This is the parent category for all baby products
        $babyCategoryId = 70;

        $products = [

            /* ===================== DIAPERS & WIPES ===================== */
            [
                'name'=>'Pampers Baby Dry Size 1','sku'=>'BB-DIA-001',
                'price'=>1800,'discount'=>1650,'qty'=>200,'min'=>20,'barcode'=>'8901030789001',
                'desc'=>'Pampers Baby Dry diapers provide up to 12 hours of dryness.',
                'img'=>'products/baby/diapers/pampers-s1.jpg',
                'gallery'=>['products/baby/diapers/pampers-s1-1.jpg'],
                'weight'=>'2kg','unit'=>'pack','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Pampers Baby Dry Size 2','sku'=>'BB-DIA-002',
                'price'=>1850,'discount'=>1700,'qty'=>200,'min'=>20,'barcode'=>'8901030789002',
                'desc'=>'Soft and absorbent diapers for growing babies.',
                'img'=>'products/baby/diapers/pampers-s2.jpg',
                'gallery'=>[],'weight'=>'2.3kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Pampers Baby Dry Size 3','sku'=>'BB-DIA-003',
                'price'=>1900,'discount'=>1750,'qty'=>200,'min'=>20,'barcode'=>'8901030789003',
                'desc'=>'Extra absorbent diapers for day and night protection.',
                'img'=>'products/baby/diapers/pampers-s3.jpg',
                'gallery'=>[],'weight'=>'2.5kg','unit'=>'pack','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Pampers Baby Dry Size 4','sku'=>'BB-DIA-004',
                'price'=>1950,'discount'=>1800,'qty'=>180,'min'=>20,'barcode'=>'8901030789004',
                'desc'=>'Larger size diapers for active babies.',
                'img'=>'products/baby/diapers/pampers-s4.jpg',
                'gallery'=>[],'weight'=>'2.8kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Pampers Baby Dry Size 5','sku'=>'BB-DIA-005',
                'price'=>2000,'discount'=>1850,'qty'=>150,'min'=>15,'barcode'=>'8901030789005',
                'desc'=>'Maximum protection for bigger babies.',
                'img'=>'products/baby/diapers/pampers-s5.jpg',
                'gallery'=>[],'weight'=>'3kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Huggies Dry Comfort Size 1','sku'=>'BB-DIA-006',
                'price'=>1750,'discount'=>1600,'qty'=>180,'min'=>20,'barcode'=>'8901030789006',
                'desc'=>'Gentle diapers with wetness indicator.',
                'img'=>'products/baby/diapers/huggies-s1.jpg',
                'gallery'=>[],'weight'=>'2kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Huggies Dry Comfort Size 2','sku'=>'BB-DIA-007',
                'price'=>1800,'discount'=>1650,'qty'=>180,'min'=>20,'barcode'=>'8901030789007',
                'desc'=>'Breathable diapers for sensitive skin.',
                'img'=>'products/baby/diapers/huggies-s2.jpg',
                'gallery'=>[],'weight'=>'2.2kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Huggies Dry Comfort Size 3','sku'=>'BB-DIA-008',
                'price'=>1850,'discount'=>1700,'qty'=>180,'min'=>20,'barcode'=>'8901030789008',
                'desc'=>'Flexible fit for active babies.',
                'img'=>'products/baby/diapers/huggies-s3.jpg',
                'gallery'=>[],'weight'=>'2.4kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Huggies Dry Comfort Size 4','sku'=>'BB-DIA-009',
                'price'=>1900,'discount'=>1750,'qty'=>160,'min'=>15,'barcode'=>'8901030789009',
                'desc'=>'Enhanced leakage protection.',
                'img'=>'products/baby/diapers/huggies-s4.jpg',
                'gallery'=>[],'weight'=>'2.7kg','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Pampers Baby Wipes Fresh','sku'=>'BB-WIP-001',
                'price'=>350,'discount'=>300,'qty'=>300,'min'=>30,'barcode'=>'8901030789010',
                'desc'=>'Gentle baby wipes for daily use.',
                'img'=>'products/baby/wipes/pampers-wipes.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Huggies Baby Wipes Fragrance Free','sku'=>'BB-WIP-002',
                'price'=>380,'discount'=>330,'qty'=>250,'min'=>25,'barcode'=>'8901030789011',
                'desc'=>'Hypoallergenic wipes for sensitive skin.',
                'img'=>'products/baby/wipes/huggies-wipes.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Diaper Pants Size M','sku'=>'BB-DIA-010',
                'price'=>2200,'discount'=>2000,'qty'=>120,'min'=>12,'barcode'=>'8901030789012',
                'desc'=>'Easy-to-wear diaper pants for active toddlers.',
                'img'=>'products/baby/diapers/pants-m.jpg',
                'gallery'=>[],'weight'=>'3.2kg','unit'=>'pack','featured'=>true,'active'=>true
            ],

            /* ===================== FOOD & FORMULA ===================== */
            [
                'name'=>'Nestle NAN 1 Infant Formula','sku'=>'BB-FOD-001',
                'price'=>1650,'discount'=>1550,'qty'=>120,'min'=>15,'barcode'=>'7613034215001',
                'desc'=>'Infant formula suitable from birth to 6 months.',
                'img'=>'products/baby/food/nan1.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'tin','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Nestle NAN 2 Follow-On Formula','sku'=>'BB-FOD-002',
                'price'=>1700,'discount'=>1600,'qty'=>120,'min'=>15,'barcode'=>'7613034215002',
                'desc'=>'Follow-on formula for babies over 6 months.',
                'img'=>'products/baby/food/nan2.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'tin','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Nestle NAN 3 Growing Up Milk','sku'=>'BB-FOD-003',
                'price'=>1750,'discount'=>1650,'qty'=>100,'min'=>10,'barcode'=>'7613034215003',
                'desc'=>'Growing up milk for toddlers 1-2 years.',
                'img'=>'products/baby/food/nan3.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'tin','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Cerelac Wheat with Milk','sku'=>'BB-FOD-004',
                'price'=>420,'discount'=>390,'qty'=>200,'min'=>20,'barcode'=>'7613034215004',
                'desc'=>'Nutritious cereal for babies from 6 months.',
                'img'=>'products/baby/food/cerelac-wheat.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'box','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Cerelac Banana with Milk','sku'=>'BB-FOD-005',
                'price'=>420,'discount'=>390,'qty'=>200,'min'=>20,'barcode'=>'7613034215005',
                'desc'=>'Delicious banana cereal enriched with milk.',
                'img'=>'products/baby/food/cerelac-banana.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'box','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Cerelac Rice with Milk','sku'=>'BB-FOD-006',
                'price'=>410,'discount'=>380,'qty'=>200,'min'=>20,'barcode'=>'7613034215006',
                'desc'=>'Gentle rice cereal for first foods.',
                'img'=>'products/baby/food/cerelac-rice.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'box','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Cerelac Multigrain','sku'=>'BB-FOD-007',
                'price'=>450,'discount'=>420,'qty'=>150,'min'=>15,'barcode'=>'7613034215007',
                'desc'=>'Multigrain cereal for varied nutrition.',
                'img'=>'products/baby/food/cerelac-multigrain.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'box','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Farex Baby Rice','sku'=>'BB-FOD-008',
                'price'=>400,'discount'=>370,'qty'=>150,'min'=>15,'barcode'=>'7613034215008',
                'desc'=>'Single grain rice cereal for weaning.',
                'img'=>'products/baby/food/farex-rice.jpg',
                'gallery'=>[],'weight'=>'500g','unit'=>'box','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Lactogen 1 Infant Formula','sku'=>'BB-FOD-009',
                'price'=>1550,'discount'=>1450,'qty'=>100,'min'=>10,'barcode'=>'7613034215009',
                'desc'=>'Infant milk powder 0-6 months.',
                'img'=>'products/baby/food/lactogen1.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'tin','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Food Puree - Apple','sku'=>'BB-FOD-010',
                'price'=>120,'discount'=>100,'qty'=>300,'min'=>30,'barcode'=>'7613034215010',
                'desc'=>'Organic apple puree for babies.',
                'img'=>'products/baby/food/apple-puree.jpg',
                'gallery'=>[],'weight'=>'120g','unit'=>'jar','featured'=>false,'active'=>true
            ],

            /* ===================== CARE & TOILETRIES ===================== */
            [
                'name'=>'Johnsons Baby Lotion','sku'=>'BB-CAR-001',
                'price'=>480,'discount'=>null,'qty'=>150,'min'=>10,'barcode'=>'3574669908001',
                'desc'=>'Gentle baby lotion for soft skin.',
                'img'=>'products/baby/care/lotion.jpg',
                'gallery'=>[],'weight'=>'200ml','unit'=>'bottle','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Johnsons Baby Shampoo','sku'=>'BB-CAR-002',
                'price'=>460,'discount'=>430,'qty'=>150,'min'=>10,'barcode'=>'3574669908002',
                'desc'=>'No-tears baby shampoo.',
                'img'=>'products/baby/care/shampoo.jpg',
                'gallery'=>[],'weight'=>'200ml','unit'=>'bottle','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Johnsons Baby Oil','sku'=>'BB-CAR-003',
                'price'=>420,'discount'=>null,'qty'=>120,'min'=>10,'barcode'=>'3574669908003',
                'desc'=>'Gentle baby oil for massage.',
                'img'=>'products/baby/care/oil.jpg',
                'gallery'=>[],'weight'=>'200ml','unit'=>'bottle','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Diaper Rash Cream','sku'=>'BB-CAR-004',
                'price'=>380,'discount'=>350,'qty'=>120,'min'=>10,'barcode'=>'3574669908004',
                'desc'=>'Protects baby skin from rashes.',
                'img'=>'products/baby/care/rash-cream.jpg',
                'gallery'=>[],'weight'=>'100g','unit'=>'tube','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Powder','sku'=>'BB-CAR-005',
                'price'=>350,'discount'=>320,'qty'=>200,'min'=>20,'barcode'=>'3574669908005',
                'desc'=>'Talc-free baby powder.',
                'img'=>'products/baby/care/powder.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'bottle','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Bath Soap','sku'=>'BB-CAR-006',
                'price'=>120,'discount'=>null,'qty'=>300,'min'=>30,'barcode'=>'3574669908006',
                'desc'=>'Mild baby bath soap.',
                'img'=>'products/baby/care/bath-soap.jpg',
                'gallery'=>[],'weight'=>'75g','unit'=>'bar','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Moisturizing Cream','sku'=>'BB-CAR-007',
                'price'=>520,'discount'=>480,'qty'=>100,'min'=>10,'barcode'=>'3574669908007',
                'desc'=>'Rich cream for dry baby skin.',
                'img'=>'products/baby/care/moisturizer.jpg',
                'gallery'=>[],'weight'=>'150g','unit'=>'jar','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Sunscreen SPF 50+','sku'=>'BB-CAR-008',
                'price'=>680,'discount'=>650,'qty'=>80,'min'=>8,'barcode'=>'3574669908008',
                'desc'=>'Water-resistant baby sunscreen.',
                'img'=>'products/baby/care/sunscreen.jpg',
                'gallery'=>[],'weight'=>'100ml','unit'=>'tube','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Liquid Cleanser','sku'=>'BB-CAR-009',
                'price'=>450,'discount'=>420,'qty'=>120,'min'=>12,'barcode'=>'3574669908009',
                'desc'=>'Gentle liquid cleanser for baby clothes.',
                'img'=>'products/baby/care/cleanser.jpg',
                'gallery'=>[],'weight'=>'500ml','unit'=>'bottle','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Nail Clipper Set','sku'=>'BB-CAR-010',
                'price'=>250,'discount'=>null,'qty'=>150,'min'=>15,'barcode'=>'3574669908010',
                'desc'=>'Safe baby nail clippers with file.',
                'img'=>'products/baby/care/nail-clipper.jpg',
                'gallery'=>[],'weight'=>'50g','unit'=>'set','featured'=>false,'active'=>true
            ],

            /* ===================== FEEDING ===================== */
            [
                'name'=>'Baby Feeding Bottle 250ml','sku'=>'BB-FED-001',
                'price'=>650,'discount'=>null,'qty'=>100,'min'=>10,'barcode'=>'8901030789101',
                'desc'=>'BPA-free baby feeding bottle.',
                'img'=>'products/baby/feeding/bottle-250.jpg',
                'gallery'=>[],'weight'=>'250ml','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Feeding Bottle 150ml','sku'=>'BB-FED-002',
                'price'=>550,'discount'=>500,'qty'=>120,'min'=>12,'barcode'=>'8901030789102',
                'desc'=>'Small feeding bottle for newborns.',
                'img'=>'products/baby/feeding/bottle-150.jpg',
                'gallery'=>[],'weight'=>'150ml','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Bottle Sterilizer','sku'=>'BB-FED-003',
                'price'=>3500,'discount'=>3200,'qty'=>30,'min'=>5,'barcode'=>'8901030789103',
                'desc'=>'Electric bottle sterilizer.',
                'img'=>'products/baby/feeding/sterilizer.jpg',
                'gallery'=>[],'weight'=>'2.5kg','unit'=>'piece','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Baby Bottle Brush','sku'=>'BB-FED-004',
                'price'=>180,'discount'=>null,'qty'=>200,'min'=>20,'barcode'=>'8901030789104',
                'desc'=>'Long-handled bottle cleaning brush.',
                'img'=>'products/baby/feeding/bottle-brush.jpg',
                'gallery'=>[],'weight'=>'100g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Food Warmer','sku'=>'BB-FED-005',
                'price'=>2800,'discount'=>2500,'qty'=>40,'min'=>5,'barcode'=>'8901030789105',
                'desc'=>'Electric food warmer for bottles and jars.',
                'img'=>'products/baby/feeding/food-warmer.jpg',
                'gallery'=>[],'weight'=>'1.8kg','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Bib Pack','sku'=>'BB-FED-006',
                'price'=>350,'discount'=>300,'qty'=>150,'min'=>15,'barcode'=>'8901030789106',
                'desc'=>'Set of 3 waterproof baby bibs.',
                'img'=>'products/baby/feeding/bib-pack.jpg',
                'gallery'=>[],'weight'=>'200g','unit'=>'pack','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Silicone Feeder','sku'=>'BB-FED-007',
                'price'=>420,'discount'=>380,'qty'=>100,'min'=>10,'barcode'=>'8901030789107',
                'desc'=>'Silicone feeder for introducing solids.',
                'img'=>'products/baby/feeding/silicone-feeder.jpg',
                'gallery'=>[],'weight'=>'150g','unit'=>'piece','featured'=>false,'active'=>true
            ],

            /* ===================== CLOTHING ===================== */
            [
                'name'=>'Baby Romper','sku'=>'BB-CLT-001',
                'price'=>650,'discount'=>600,'qty'=>80,'min'=>10,'barcode'=>'8901030789201',
                'desc'=>'Soft cotton baby romper.',
                'img'=>'products/baby/clothing/romper.jpg',
                'gallery'=>[],'weight'=>'300g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Bodysuit 3-Pack','sku'=>'BB-CLT-002',
                'price'=>1200,'discount'=>1100,'qty'=>60,'min'=>8,'barcode'=>'8901030789202',
                'desc'=>'Pack of 3 cotton bodysuits.',
                'img'=>'products/baby/clothing/bodysuit-pack.jpg',
                'gallery'=>[],'weight'=>'600g','unit'=>'pack','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Baby Sleepsuit','sku'=>'BB-CLT-003',
                'price'=>850,'discount'=>780,'qty'=>70,'min'=>10,'barcode'=>'8901030789203',
                'desc'=>'Warm fleece sleepsuit.',
                'img'=>'products/baby/clothing/sleepsuit.jpg',
                'gallery'=>[],'weight'=>'400g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Hat and Mittens Set','sku'=>'BB-CLT-004',
                'price'=>320,'discount'=>280,'qty'=>120,'min'=>15,'barcode'=>'8901030789204',
                'desc'=>'Newborn hat and mittens set.',
                'img'=>'products/baby/clothing/hat-mittens.jpg',
                'gallery'=>[],'weight'=>'150g','unit'=>'set','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Socks 6-Pair Pack','sku'=>'BB-CLT-005',
                'price'=>280,'discount'=>250,'qty'=>150,'min'=>20,'barcode'=>'8901030789205',
                'desc'=>'Assorted baby socks pack.',
                'img'=>'products/baby/clothing/socks-pack.jpg',
                'gallery'=>[],'weight'=>'200g','unit'=>'pack','featured'=>false,'active'=>true
            ],

            /* ===================== GEAR ===================== */
            [
                'name'=>'Baby Stroller','sku'=>'BB-GER-001',
                'price'=>8500,'discount'=>8000,'qty'=>20,'min'=>3,'barcode'=>'8901030789301',
                'desc'=>'Lightweight baby stroller.',
                'img'=>'products/baby/gear/stroller.jpg',
                'gallery'=>[],'weight'=>'8kg','unit'=>'piece','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Baby Car Seat','sku'=>'BB-GER-002',
                'price'=>12500,'discount'=>11500,'qty'=>15,'min'=>2,'barcode'=>'8901030789302',
                'desc'=>'Safety-approved car seat 0-4 years.',
                'img'=>'products/baby/gear/car-seat.jpg',
                'gallery'=>[],'weight'=>'9kg','unit'=>'piece','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Baby High Chair','sku'=>'BB-GER-003',
                'price'=>6500,'discount'=>6000,'qty'=>25,'min'=>4,'barcode'=>'8901030789303',
                'desc'=>'Adjustable height baby high chair.',
                'img'=>'products/baby/gear/high-chair.jpg',
                'gallery'=>[],'weight'=>'6.5kg','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Playpen','sku'=>'BB-GER-004',
                'price'=>7500,'discount'=>7000,'qty'=>18,'min'=>3,'barcode'=>'8901030789304',
                'desc'=>'Foldable baby playpen with mattress.',
                'img'=>'products/baby/gear/playpen.jpg',
                'gallery'=>[],'weight'=>'7kg','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Carrier','sku'=>'BB-GER-005',
                'price'=>4500,'discount'=>4200,'qty'=>35,'min'=>5,'barcode'=>'8901030789305',
                'desc'=>'Ergonomic baby carrier.',
                'img'=>'products/baby/gear/baby-carrier.jpg',
                'gallery'=>[],'weight'=>'1.2kg','unit'=>'piece','featured'=>false,'active'=>true
            ],

            /* ===================== TOYS ===================== */
            [
                'name'=>'Baby Rattle Toy','sku'=>'BB-TOY-001',
                'price'=>300,'discount'=>null,'qty'=>200,'min'=>20,'barcode'=>'8901030789401',
                'desc'=>'Colorful rattle toy for babies.',
                'img'=>'products/baby/toys/rattle.jpg',
                'gallery'=>[],'weight'=>'100g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Teething Ring','sku'=>'BB-TOY-002',
                'price'=>280,'discount'=>250,'qty'=>180,'min'=>20,'barcode'=>'8901030789402',
                'desc'=>'Silicone teething ring for soothing gums.',
                'img'=>'products/baby/toys/teething-ring.jpg',
                'gallery'=>[],'weight'=>'80g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Soft Book','sku'=>'BB-TOY-003',
                'price'=>450,'discount'=>400,'qty'=>120,'min'=>15,'barcode'=>'8901030789403',
                'desc'=>'Crinkle soft book for sensory play.',
                'img'=>'products/baby/toys/soft-book.jpg',
                'gallery'=>[],'weight'=>'200g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Activity Gym','sku'=>'BB-TOY-004',
                'price'=>2800,'discount'=>2500,'qty'=>40,'min'=>5,'barcode'=>'8901030789404',
                'desc'=>'Play gym with hanging toys.',
                'img'=>'products/baby/toys/activity-gym.jpg',
                'gallery'=>[],'weight'=>'2kg','unit'=>'piece','featured'=>true,'active'=>true
            ],
            [
                'name'=>'Baby Bath Toys Set','sku'=>'BB-TOY-005',
                'price'=>380,'discount'=>350,'qty'=>150,'min'=>20,'barcode'=>'8901030789405',
                'desc'=>'Set of floating bath toys.',
                'img'=>'products/baby/toys/bath-toys.jpg',
                'gallery'=>[],'weight'=>'300g','unit'=>'set','featured'=>false,'active'=>true
            ],

            /* ===================== HEALTH ===================== */
            [
                'name'=>'Baby Digital Thermometer','sku'=>'BB-HEA-001',
                'price'=>750,'discount'=>700,'qty'=>80,'min'=>10,'barcode'=>'8901030789501',
                'desc'=>'Accurate digital thermometer for babies.',
                'img'=>'products/baby/health/thermometer.jpg',
                'gallery'=>[],'weight'=>'50g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Nasal Aspirator','sku'=>'BB-HEA-002',
                'price'=>450,'discount'=>400,'qty'=>100,'min'=>12,'barcode'=>'8901030789502',
                'desc'=>'Gentle nasal aspirator for congestion relief.',
                'img'=>'products/baby/health/nasal-aspirator.jpg',
                'gallery'=>[],'weight'=>'100g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Medicine Dropper','sku'=>'BB-HEA-003',
                'price'=>120,'discount'=>null,'qty'=>200,'min'=>25,'barcode'=>'8901030789503',
                'desc'=>'Calibrated medicine dropper.',
                'img'=>'products/baby/health/medicine-dropper.jpg',
                'gallery'=>[],'weight'=>'30g','unit'=>'piece','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby First Aid Kit','sku'=>'BB-HEA-004',
                'price'=>1500,'discount'=>1350,'qty'=>50,'min'=>8,'barcode'=>'8901030789504',
                'desc'=>'Essential first aid supplies for babies.',
                'img'=>'products/baby/health/first-aid-kit.jpg',
                'gallery'=>[],'weight'=>'800g','unit'=>'kit','featured'=>false,'active'=>true
            ],
            [
                'name'=>'Baby Humidifier','sku'=>'BB-HEA-005',
                'price'=>3200,'discount'=>2900,'qty'=>35,'min'=>5,'barcode'=>'8901030789505',
                'desc'=>'Ultrasonic cool mist humidifier.',
                'img'=>'products/baby/health/humidifier.jpg',
                'gallery'=>[],'weight'=>'1.5kg','unit'=>'piece','featured'=>true,'active'=>true
            ],
        ];

        $added = 0;

        foreach ($products as $p) {
            if (!Product::where('sku', $p['sku'])->exists()) {
                Product::create([
                    'name' => $p['name'],
                    'slug' => Str::slug($p['name']).'-'.uniqid(),
                    'sku' => $p['sku'],
                    'category_id' => $babyCategoryId, // Using the correct category ID 70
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
                $this->info("Added: {$p['name']}");
            }
        }

        $this->info("✅ {$added} baby products added successfully.");
        return 0;
    }
}