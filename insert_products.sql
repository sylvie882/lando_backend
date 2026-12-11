-- Insert all Lando Ranch products
-- Make sure to run this after categories have been created

-- First, let's disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Truncate products table first (optional - only if you want to start fresh)
-- TRUNCATE TABLE products;

-- Insert all products
INSERT INTO products (name, slug, category_id, sku, price, stock_quantity, description, is_active, is_featured, created_at, updated_at) VALUES
-- Vegetables (ID: 23)
('Red sweet potatoes', 'red-sweet-potatoes', 24, 'LANDO-POT-001', 150.00, 100, 'Fresh red sweet potatoes from Lando Ranch', 1, 0, NOW(), NOW()),
('Brushed potatoes', 'brushed-potatoes', 24, 'LANDO-POT-002', 120.00, 150, 'Cleaned brushed potatoes', 1, 0, NOW(), NOW()),
('Ginger', 'ginger', 35, 'LANDO-GIN-001', 200.00, 80, 'Fresh ginger root', 1, 0, NOW(), NOW()),
('Pumpkin', 'pumpkin', 23, 'LANDO-PMP-001', 300.00, 50, 'Fresh whole pumpkin', 1, 0, NOW(), NOW()),
('Carrots', 'carrots', 23, 'LANDO-CAR-001', 100.00, 200, 'Fresh carrots', 1, 0, NOW(), NOW()),
('White cabbage', 'white-cabbage', 23, 'LANDO-CAB-001', 150.00, 100, 'Fresh white cabbage', 1, 0, NOW(), NOW()),
('Purple cabbage', 'purple-cabbage', 23, 'LANDO-CAB-002', 180.00, 80, 'Fresh purple cabbage', 1, 0, NOW(), NOW()),
('Cucumber', 'cucumber', 23, 'LANDO-CUC-001', 80.00, 150, 'Fresh cucumbers', 1, 0, NOW(), NOW()),
('Broccoli', 'broccoli', 23, 'LANDO-BRC-001', 250.00, 60, 'Fresh broccoli heads', 1, 0, NOW(), NOW()),
('Irish potatoes', 'irish-potatoes', 24, 'LANDO-POT-003', 120.00, 200, 'Fresh Irish potatoes', 1, 0, NOW(), NOW()),
('White onions', 'white-onions', 23, 'LANDO-ONI-001', 130.00, 150, 'Fresh white onions', 1, 0, NOW(), NOW()),
('Red onions', 'red-onions', 23, 'LANDO-ONI-002', 140.00, 120, 'Fresh red onions', 1, 0, NOW(), NOW()),
('Asparagus', 'asparagus', 23, 'LANDO-ASP-001', 400.00, 40, 'Fresh asparagus', 1, 0, NOW(), NOW()),
('Baby corn', 'baby-corn', 23, 'LANDO-CRN-001', 180.00, 60, 'Fresh baby corn', 1, 0, NOW(), NOW()),
('Beetroot', 'beetroot', 23, 'LANDO-BTR-001', 120.00, 80, 'Fresh beetroot', 1, 0, NOW(), NOW()),
('Butternut', 'butternut', 23, 'LANDO-BTN-001', 280.00, 40, 'Fresh butternut squash', 1, 0, NOW(), NOW()),
('Cauliflower', 'cauliflower', 23, 'LANDO-CAU-001', 220.00, 60, 'Fresh cauliflower', 1, 0, NOW(), NOW()),
('Eggplants', 'eggplants', 23, 'LANDO-EGP-001', 120.00, 90, 'Fresh eggplants', 1, 0, NOW(), NOW()),
('Courgette', 'courgette', 23, 'LANDO-CRZ-001', 120.00, 80, 'Fresh courgette', 1, 0, NOW(), NOW()),
('Chinese cabbage', 'chinese-cabbage', 23, 'LANDO-CAB-003', 160.00, 70, 'Fresh Chinese cabbage', 1, 0, NOW(), NOW()),
('Chayote', 'chayote', 23, 'LANDO-CHY-001', 100.00, 90, 'Fresh chayote', 1, 0, NOW(), NOW()),
('Artichoke (karofa)', 'artichoke-karofa', 23, 'LANDO-ART-001', 350.00, 30, 'Fresh artichokes', 1, 0, NOW(), NOW()),
('Celery', 'celery', 23, 'LANDO-CEL-001', 90.00, 100, 'Fresh celery', 1, 0, NOW(), NOW()),
('Okra (bida)', 'okra-bida', 23, 'LANDO-OKR-001', 110.00, 80, 'Fresh okra', 1, 0, NOW(), NOW()),
('Turnip', 'turnip', 24, 'LANDO-TRN-001', 95.00, 100, 'Fresh turnips', 1, 0, NOW(), NOW()),
('Baby carrot', 'baby-carrot', 23, 'LANDO-CAR-002', 130.00, 100, 'Fresh baby carrots', 1, 0, NOW(), NOW()),
('Ridge gourd (turai/turiya)', 'ridge-gourd-turai-turiya', 23, 'LANDO-RDG-001', 110.00, 80, 'Fresh ridge gourd', 1, 0, NOW(), NOW()),
('Natural white radish', 'natural-white-radish', 23, 'LANDO-RAD-001', 85.00, 100, 'Fresh white radish', 1, 0, NOW(), NOW()),
('Natural red radish', 'natural-red-radish', 23, 'LANDO-RAD-002', 90.00, 90, 'Fresh red radish', 1, 0, NOW(), NOW()),
('Bottle gourd', 'bottle-gourd', 23, 'LANDO-BTL-001', 250.00, 40, 'Fresh bottle gourd', 1, 0, NOW(), NOW()),
('Red capsicum', 'red-capsicum', 23, 'LANDO-CAP-001', 150.00, 80, 'Fresh red capsicum', 1, 0, NOW(), NOW()),
('Yellow capsicum', 'yellow-capsicum', 23, 'LANDO-CAP-002', 160.00, 75, 'Fresh yellow capsicum', 1, 0, NOW(), NOW()),
('Val pabdi', 'val-pabdi', 23, 'LANDO-VAL-001', 120.00, 70, 'Fresh val pabdi', 1, 0, NOW(), NOW()),
('Tindola/Ivy gourd', 'tindola-ivy-gourd', 23, 'LANDO-TND-001', 110.00, 80, 'Fresh tindola', 1, 0, NOW(), NOW()),
('Natural pumpkins', 'natural-pumpkins', 23, 'LANDO-PMP-002', 300.00, 50, 'Natural pumpkins', 1, 0, NOW(), NOW()),
('Local cucumber', 'local-cucumber', 23, 'LANDO-CUC-002', 80.00, 150, 'Local fresh cucumber', 1, 0, NOW(), NOW()),
('Limuru broccoli', 'limuru-broccoli', 23, 'LANDO-BRC-002', 260.00, 55, 'Limuru broccoli', 1, 0, NOW(), NOW()),
('Mushrooms', 'mushrooms', 23, 'LANDO-MSH-001', 300.00, 40, 'Fresh mushrooms', 1, 0, NOW(), NOW()),

-- Fruits (ID: 25)
('Ripe green bananas', 'ripe-green-bananas', 25, 'LANDO-BAN-001', 80.00, 150, 'Ripe green bananas', 1, 0, NOW(), NOW()),
('Ripe yellow bananas', 'ripe-yellow-bananas', 25, 'LANDO-BAN-002', 85.00, 140, 'Ripe yellow bananas', 1, 0, NOW(), NOW()),
('Ripe tomatoes', 'ripe-tomatoes', 25, 'LANDO-TOM-001', 120.00, 200, 'Ripe tomatoes', 1, 0, NOW(), NOW()),
('Raw tomatoes', 'raw-tomatoes', 25, 'LANDO-TOM-002', 110.00, 180, 'Raw tomatoes', 1, 0, NOW(), NOW()),
('Coconut', 'coconut', 25, 'LANDO-COC-001', 150.00, 100, 'Fresh coconuts', 1, 0, NOW(), NOW()),
('Papaya/Pawpaw', 'papaya-pawpaw', 25, 'LANDO-PAP-001', 200.00, 60, 'Fresh papaya', 1, 0, NOW(), NOW()),
('Peach fruit', 'peach-fruit', 25, 'LANDO-PCH-001', 250.00, 50, 'Fresh peaches', 1, 0, NOW(), NOW()),
('Pomegranate', 'pomegranate', 25, 'LANDO-PMG-001', 300.00, 40, 'Fresh pomegranates', 1, 0, NOW(), NOW()),
('Thomson seedless fruit', 'thomson-seedless-fruit', 25, 'LANDO-TMS-001', 280.00, 45, 'Thompson seedless fruits', 1, 0, NOW(), NOW()),
('Green bananas (matoke)', 'green-bananas-matoke', 25, 'LANDO-BAN-003', 75.00, 180, 'Green bananas for cooking', 1, 0, NOW(), NOW()),
('Ripe pineapples', 'ripe-pineapples', 25, 'LANDO-PIN-001', 350.00, 40, 'Ripe pineapples', 1, 0, NOW(), NOW()),
('Raw pineapples', 'raw-pineapples', 25, 'LANDO-PIN-002', 320.00, 45, 'Raw pineapples', 1, 0, NOW(), NOW()),
('Wambugu apple', 'wambugu-apple', 25, 'LANDO-APP-001', 180.00, 80, 'Wambugu apples', 1, 0, NOW(), NOW()),
('Thorn melon', 'thorn-melon', 25, 'LANDO-TML-001', 220.00, 60, 'Fresh thorn melon', 1, 0, NOW(), NOW()),
('Green lime', 'green-lime', 25, 'LANDO-LIM-001', 40.00, 200, 'Fresh green limes', 1, 0, NOW(), NOW()),
('Yellow lime', 'yellow-lime', 25, 'LANDO-LIM-002', 45.00, 180, 'Fresh yellow limes', 1, 0, NOW(), NOW()),
('Sweet bananas', 'sweet-bananas', 25, 'LANDO-BAN-004', 85.00, 150, 'Sweet bananas', 1, 0, NOW(), NOW()),
('Natural cherry tomatoes', 'natural-cherry-tomatoes', 25, 'LANDO-TOM-003', 150.00, 100, 'Natural cherry tomatoes', 1, 0, NOW(), NOW()),
('Sweet corn', 'sweet-corn', 25, 'LANDO-CRN-002', 120.00, 120, 'Fresh sweet corn', 1, 0, NOW(), NOW()),
('Dates', 'dates', 25, 'LANDO-DAT-001', 500.00, 30, 'Fresh dates', 1, 0, NOW(), NOW()),
('Unripe avocado', 'unripe-avocado', 25, 'LANDO-AVO-001', 100.00, 80, 'Unripe avocados', 1, 0, NOW(), NOW()),
('Ripe avocado', 'ripe-avocado', 25, 'LANDO-AVO-002', 120.00, 70, 'Ripe avocados', 1, 0, NOW(), NOW()),

-- Tropical Fruits (ID: 26)
('Dragon fruit/Pitaya', 'dragon-fruit-pitaya', 26, 'LANDO-DRG-001', 400.00, 30, 'Fresh dragon fruit', 1, 0, NOW(), NOW()),
('Soursop', 'soursop', 26, 'LANDO-SOP-001', 400.00, 30, 'Fresh soursop', 1, 0, NOW(), NOW()),
('Peach', 'peach', 26, 'LANDO-PCH-002', 250.00, 50, 'Fresh peach', 1, 0, NOW(), NOW()),
('Star apple', 'star-apple', 26, 'LANDO-STA-001', 280.00, 40, 'Fresh star apple', 1, 0, NOW(), NOW()),
('Sugar apple', 'sugar-apple', 26, 'LANDO-SGA-001', 300.00, 35, 'Fresh sugar apple', 1, 0, NOW(), NOW()),
('Custard apples', 'custard-apples', 26, 'LANDO-CUS-001', 250.00, 50, 'Fresh custard apples', 1, 0, NOW(), NOW()),
('Passion fruits', 'passion-fruits', 26, 'LANDO-PSF-001', 150.00, 100, 'Fresh passion fruits', 1, 0, NOW(), NOW()),
('Wine grapes (Cabernet Sauvignon)', 'wine-grapes-cabernet-sauvignon', 26, 'LANDO-GRP-001', 600.00, 25, 'Wine grapes', 1, 0, NOW(), NOW()),
('Table grapes (Thompson Seedless)', 'table-grapes-thompson-seedless', 26, 'LANDO-GRP-002', 450.00, 35, 'Table grapes', 1, 0, NOW(), NOW()),
('Raisin grapes (Sultana)', 'raisin-grapes-sultana', 26, 'LANDO-GRP-003', 500.00, 30, 'Raisin grapes', 1, 0, NOW(), NOW()),
('Golden pure hass kiwi', 'golden-pure-hass-kiwi', 26, 'LANDO-KIW-001', 350.00, 40, 'Golden kiwi', 1, 0, NOW(), NOW()),
('Giant hass kiwi', 'giant-hass-kiwi', 26, 'LANDO-KIW-002', 400.00, 35, 'Giant kiwi', 1, 0, NOW(), NOW()),
('Zambarau fruit/Java plum', 'zambarau-fruit-java-plum', 26, 'LANDO-ZMB-001', 180.00, 60, 'Java plum fruit', 1, 0, NOW(), NOW()),
('Jackfruit (Fenesi)', 'jackfruit-fenesi', 26, 'LANDO-JKF-001', 500.00, 20, 'Fresh jackfruit', 1, 0, NOW(), NOW()),
('Indian gooseberry', 'indian-gooseberry', 26, 'LANDO-GSB-001', 220.00, 50, 'Fresh Indian gooseberry', 1, 0, NOW(), NOW()),
('Lychee', 'lychee', 26, 'LANDO-LYC-001', 350.00, 40, 'Fresh lychee', 1, 0, NOW(), NOW()),
('Tamarind (Ukwaju)', 'tamarind-ukwaju', 26, 'LANDO-TMR-001', 280.00, 45, 'Fresh tamarind', 1, 0, NOW(), NOW()),
('Sapodilla', 'sapodilla', 26, 'LANDO-SPD-001', 320.00, 35, 'Fresh sapodilla', 1, 0, NOW(), NOW()),

-- Mango Varieties (ID: 27)
('Dodo mangoes', 'dodo-mangoes', 27, 'LANDO-MAN-001', 120.00, 100, 'Dodo mango variety', 1, 0, NOW(), NOW()),
('Boribo mangoes', 'boribo-mangoes', 27, 'LANDO-MAN-002', 130.00, 90, 'Boribo mango variety', 1, 0, NOW(), NOW()),
('Batawi mangoes', 'batawi-mangoes', 27, 'LANDO-MAN-003', 140.00, 85, 'Batawi mango variety', 1, 0, NOW(), NOW()),
('Apple mangoes', 'apple-mangoes', 27, 'LANDO-MAN-004', 150.00, 80, 'Apple mango variety', 1, 0, NOW(), NOW()),
('Ngowe mangoes', 'ngowe-mangoes', 27, 'LANDO-MAN-005', 160.00, 75, 'Ngowe mango variety', 1, 0, NOW(), NOW()),
('Kent mangoes', 'kent-mangoes', 27, 'LANDO-MAN-006', 170.00, 70, 'Kent mango variety', 1, 0, NOW(), NOW()),

-- Legumes & Beans (ID: 28)
('Raw soya beans', 'raw-soya-beans', 28, 'LANDO-SOY-001', 180.00, 100, 'Raw soybeans', 1, 0, NOW(), NOW()),
('Red beans', 'red-beans', 28, 'LANDO-BEA-001', 220.00, 90, 'Red beans', 1, 0, NOW(), NOW()),
('Ndengu/Green grams', 'ndengu-green-grams', 28, 'LANDO-BEA-002', 240.00, 85, 'Green grams', 1, 0, NOW(), NOW()),
('Njahi/Black beans', 'njahi-black-beans', 28, 'LANDO-BEA-003', 260.00, 80, 'Black beans', 1, 0, NOW(), NOW()),
('Nyayo beans', 'nyayo-beans', 28, 'LANDO-BEA-004', 230.00, 85, 'Nyayo beans', 1, 0, NOW(), NOW()),
('Yellow beans', 'yellow-beans', 28, 'LANDO-BEA-005', 210.00, 90, 'Yellow beans', 1, 0, NOW(), NOW()),
('Rosecoco beans', 'rosecoco-beans', 28, 'LANDO-BEA-006', 250.00, 80, 'Rosecoco beans', 1, 0, NOW(), NOW()),
('Bambara groundnuts/Tsimbande', 'bambara-groundnuts-tsimbande', 28, 'LANDO-BEA-007', 280.00, 70, 'Bambara groundnuts', 1, 0, NOW(), NOW()),
('Sorted French beans', 'sorted-french-beans', 28, 'LANDO-BEA-008', 190.00, 100, 'Sorted French beans', 1, 0, NOW(), NOW()),
('Unsorted French beans', 'unsorted-french-beans', 28, 'LANDO-BEA-009', 170.00, 110, 'Unsorted French beans', 1, 0, NOW(), NOW()),
('Green beans', 'green-beans', 28, 'LANDO-BEA-010', 160.00, 120, 'Fresh green beans', 1, 0, NOW(), NOW()),
('Garden peas/Green peas (minji)', 'garden-peas-green-peas-minji', 28, 'LANDO-PEA-001', 200.00, 90, 'Fresh garden peas', 1, 0, NOW(), NOW()),
('Drumstick', 'drumstick', 28, 'LANDO-DRM-001', 120.00, 80, 'Fresh drumstick', 1, 0, NOW(), NOW()),
('Garden peas (mini)', 'garden-peas-mini', 28, 'LANDO-PEA-002', 210.00, 85, 'Small garden peas', 1, 0, NOW(), NOW()),

-- Animal Products (ID: 29)
('Free range eggs', 'free-range-eggs', 29, 'LANDO-EGG-001', 450.00, 50, 'Free range chicken eggs', 1, 0, NOW(), NOW()),
('Fresh honey', 'fresh-honey', 29, 'LANDO-HNY-001', 800.00, 30, 'Fresh honey from Lando Ranch', 1, 0, NOW(), NOW()),

-- Poultry (ID: 30)
('Free range chicken', 'free-range-chicken', 30, 'LANDO-CHK-001', 1200.00, 20, 'Whole free range chicken', 1, 0, NOW(), NOW()),
('Turkey', 'turkey', 30, 'LANDO-TUR-001', 2500.00, 10, 'Whole turkey', 1, 0, NOW(), NOW()),
('Free range turkey', 'free-range-turkey', 30, 'LANDO-TUR-002', 2800.00, 8, 'Free range turkey', 1, 0, NOW(), NOW()),
('Free range duck', 'free-range-duck', 30, 'LANDO-DCK-001', 1800.00, 10, 'Free range duck', 1, 0, NOW(), NOW()),

-- Livestock (ID: 31)
('Goat', 'goat', 31, 'LANDO-GOT-001', 8000.00, 5, 'Whole goat meat', 1, 0, NOW(), NOW()),
('Ram', 'ram', 31, 'LANDO-RAM-001', 9000.00, 4, 'Whole ram meat', 1, 0, NOW(), NOW()),
('Sheep', 'sheep', 31, 'LANDO-SHP-001', 8500.00, 4, 'Whole sheep meat', 1, 0, NOW(), NOW()),
('Free range rabbit', 'free-range-rabbit', 31, 'LANDO-RBT-001', 1500.00, 12, 'Free range rabbit', 1, 0, NOW(), NOW()),

-- Fish & Seafood (ID: 32)
('Assorted omena/Silver cyprinid', 'assorted-omena-silver-cyprinid', 32, 'LANDO-OMN-001', 300.00, 40, 'Dried omena', 1, 0, NOW(), NOW()),
('Nile perch (Mbuta)', 'nile-perch-mbuta', 32, 'LANDO-PCH-002', 800.00, 25, 'Fresh Nile perch', 1, 0, NOW(), NOW()),
('Tilapia (Ngege)', 'tilapia-ngege', 32, 'LANDO-TIL-001', 600.00, 30, 'Fresh tilapia', 1, 0, NOW(), NOW()),

-- Nuts & Seeds (ID: 33)
('Raw groundnuts', 'raw-groundnuts', 33, 'LANDO-GNT-001', 250.00, 80, 'Raw groundnuts', 1, 0, NOW(), NOW()),
('Cashew nuts', 'cashew-nuts', 33, 'LANDO-CSW-001', 1200.00, 30, 'Raw cashew nuts', 1, 0, NOW(), NOW()),
('Almonds', 'almonds', 33, 'LANDO-ALM-001', 1500.00, 25, 'Raw almonds', 1, 0, NOW(), NOW()),
('Chia seeds', 'chia-seeds', 33, 'LANDO-CHI-001', 800.00, 40, 'Chia seeds', 1, 0, NOW(), NOW()),
('Pumpkin seeds', 'pumpkin-seeds', 33, 'LANDO-PMP-003', 450.00, 50, 'Pumpkin seeds', 1, 0, NOW(), NOW()),

-- Grains & Flour (ID: 34)
('Raw maize', 'raw-maize', 34, 'LANDO-MAZ-001', 130.00, 150, 'Raw maize grains', 1, 0, NOW(), NOW()),
('Cassava flour', 'cassava-flour', 34, 'LANDO-FLR-001', 180.00, 90, 'Cassava flour', 1, 0, NOW(), NOW()),
('Sorghum flour', 'sorghum-flour', 34, 'LANDO-FLR-002', 160.00, 100, 'Sorghum flour', 1, 0, NOW(), NOW()),
('Wheat', 'wheat', 34, 'LANDO-WHT-001', 140.00, 120, 'Whole wheat grains', 1, 0, NOW(), NOW()),
('Green maize', 'green-maize', 34, 'LANDO-MAZ-002', 120.00, 120, 'Fresh green maize', 1, 0, NOW(), NOW()),
('Green maize with a cob (bhuta)', 'green-maize-with-a-cob-bhuta', 34, 'LANDO-MAZ-003', 100.00, 100, 'Green maize with cob', 1, 0, NOW(), NOW()),
('Shimbambala', 'shimbambala', 34, 'LANDO-SHB-001', 140.00, 110, 'Shimbambala grains', 1, 0, NOW(), NOW()),

-- Herbs & Spices (ID: 35)
('Green chilli', 'green-chilli', 35, 'LANDO-CHL-001', 100.00, 120, 'Fresh green chillies', 1, 0, NOW(), NOW()),
('Red chilli', 'red-chilli', 35, 'LANDO-CHL-002', 110.00, 110, 'Fresh red chillies', 1, 0, NOW(), NOW()),
('Dhania/Dania/Coriander', 'dhania-dania-coriander', 35, 'LANDO-COR-001', 50.00, 200, 'Fresh coriander', 1, 0, NOW(), NOW()),
('White garlic', 'white-garlic', 35, 'LANDO-GAR-001', 220.00, 80, 'Fresh white garlic', 1, 0, NOW(), NOW()),
('Purple garlic', 'purple-garlic', 35, 'LANDO-GAR-002', 240.00, 70, 'Fresh purple garlic', 1, 0, NOW(), NOW()),
('Lemon grass', 'lemon-grass', 35, 'LANDO-LMG-001', 60.00, 150, 'Fresh lemon grass', 1, 0, NOW(), NOW()),
('Mint', 'mint', 35, 'LANDO-MNT-001', 70.00, 140, 'Fresh mint leaves', 1, 0, NOW(), NOW()),
('Rosemary', 'rosemary', 35, 'LANDO-ROS-001', 80.00, 130, 'Fresh rosemary', 1, 0, NOW(), NOW()),
('Basil', 'basil', 35, 'LANDO-BAS-001', 90.00, 120, 'Fresh basil', 1, 0, NOW(), NOW()),
('Parsley (curly)', 'parsley-curly', 35, 'LANDO-PAR-001', 65.00, 160, 'Curly parsley', 1, 0, NOW(), NOW()),
('Parsley (flat)', 'parsley-flat', 35, 'LANDO-PAR-002', 70.00, 150, 'Flat leaf parsley', 1, 0, NOW(), NOW()),
('Turmeric', 'turmeric', 35, 'LANDO-TUR-002', 180.00, 90, 'Fresh turmeric root', 1, 0, NOW(), NOW()),
('Fenugreek leaves (Methi)', 'fenugreek-leaves-methi', 35, 'LANDO-FEN-001', 85.00, 110, 'Fresh fenugreek leaves', 1, 0, NOW(), NOW()),
('Local ginger', 'local-ginger', 35, 'LANDO-GIN-002', 190.00, 85, 'Local fresh ginger', 1, 0, NOW(), NOW()),
('Local garlic', 'local-garlic', 35, 'LANDO-GAR-003', 210.00, 75, 'Local fresh garlic', 1, 0, NOW(), NOW()),
('Imported Chinese garlic', 'imported-chinese-garlic', 35, 'LANDO-GAR-004', 200.00, 80, 'Imported Chinese garlic', 1, 0, NOW(), NOW()),
('Green bullet chilli', 'green-bullet-chilli', 35, 'LANDO-CHL-003', 100.00, 120, 'Fresh green bullet chillies', 1, 0, NOW(), NOW()),
('Green serenade chilli', 'green-serenade-chilli', 35, 'LANDO-CHL-004', 110.00, 110, 'Fresh green serenade chillies', 1, 0, NOW(), NOW()),
('Ball pepper/Honours', 'ball-pepper-honours', 35, 'LANDO-PEP-001', 150.00, 80, 'Ball peppers', 1, 0, NOW(), NOW()),
('Red serenade chilli', 'red-serenade-chilli', 35, 'LANDO-CHL-005', 120.00, 100, 'Red serenade chillies', 1, 0, NOW(), NOW()),
('Salad/Spring onion (thin)', 'salad-spring-onion-thin', 35, 'LANDO-ONI-003', 60.00, 180, 'Thin spring onions', 1, 0, NOW(), NOW()),
('Salad/Spring onions (thick)', 'salad-spring-onions-thick', 35, 'LANDO-ONI-004', 70.00, 160, 'Thick spring onions', 1, 0, NOW(), NOW()),
('Leek/Gourmets onion', 'leek-gourmets-onion', 35, 'LANDO-LEK-001', 120.00, 100, 'Fresh leek', 1, 0, NOW(), NOW()),

-- Leafy Greens (ID: 36) - Continue with more products...
('Cowpeas leaves (kunde)', 'cowpeas-leaves-kunde', 36, 'LANDO-LEF-001', 60.00, 150, 'Fresh cowpea leaves', 1, 0, NOW(), NOW()),
('Baby kales', 'baby-kales', 36, 'LANDO-KAL-001', 70.00, 150, 'Fresh baby kales', 1, 0, NOW(), NOW()),
('Lettuce', 'lettuce', 36, 'LANDO-LET-001', 120.00, 120, 'Fresh lettuce', 1, 0, NOW(), NOW()),
('Pumpkin leaves (seveve)', 'pumpkin-leaves-seveve', 36, 'LANDO-LEF-002', 50.00, 100, 'Fresh pumpkin leaves', 1, 0, NOW(), NOW()),
('Spinach', 'spinach', 36, 'LANDO-SPN-001', 70.00, 180, 'Fresh spinach', 1, 0, NOW(), NOW()),
('Hard lettuce', 'hard-lettuce', 36, 'LANDO-LET-002', 130.00, 100, 'Hard lettuce', 1, 0, NOW(), NOW()),
('Jute mallow (Mrere/Mendacious)', 'jute-mallow-mrere-mendacious', 36, 'LANDO-JMT-001', 65.00, 190, 'Fresh jute mallow', 1, 0, NOW(), NOW()),
('Slender leaves (Miroo/Mito)', 'slender-leaves-miroo-mito', 36, 'LANDO-SLN-001', 60.00, 200, 'Fresh slender leaves', 1, 0, NOW(), NOW()),
('Vine spinach (Malabar spinach/Nderema)', 'vine-spinach-malabar-spinach-nderema', 36, 'LANDO-VSP-001', 70.00, 180, 'Fresh vine spinach', 1, 0, NOW(), NOW()),
('Wild spider flower (Sagek/Chinsaga)', 'wild-spider-flower-sagek-chinsaga', 36, 'LANDO-WSP-001', 75.00, 170, 'Wild spider flower leaves', 1, 0, NOW(), NOW()),
('African night shade (Lisutsa/Managu)', 'african-night-shade-lisutsa-managu', 36, 'LANDO-ANS-001', 65.00, 190, 'African night shade leaves', 1, 0, NOW(), NOW()),
('Pig weed (Amaranthus/Terere)', 'pig-weed-amaranthus-terere', 36, 'LANDO-PGW-001', 60.00, 200, 'Fresh pig weed leaves', 1, 0, NOW(), NOW()),
('Stinging nettles (Upupu/Thafai)', 'stinging-nettles-upupu-thafai', 36, 'LANDO-STN-001', 85.00, 150, 'Fresh stinging nettles', 1, 0, NOW(), NOW()),
('Kale/Sukuma wiki', 'kale-sukuma-wiki', 36, 'LANDO-KAL-002', 50.00, 250, 'Fresh kale leaves', 1, 0, NOW(), NOW()),
('Kanzira/Sorel/Ethiopian kale', 'kanzira-sorel-ethiopian-kale', 36, 'LANDO-KAN-001', 70.00, 180, 'Fresh Ethiopian kale', 1, 0, NOW(), NOW()),
('Soursop leaves', 'soursop-leaves', 36, 'LANDO-SRL-001', 90.00, 120, 'Fresh soursop leaves', 1, 0, NOW(), NOW()),
('Baby lettuce', 'baby-lettuce', 36, 'LANDO-LET-003', 100.00, 120, 'Fresh baby lettuce', 1, 0, NOW(), NOW()),
('Soft lettuce', 'soft-lettuce', 36, 'LANDO-LET-004', 110.00, 130, 'Soft lettuce', 1, 0, NOW(), NOW()),
('Terere', 'terere', 36, 'LANDO-TER-001', 60.00, 200, 'Fresh terere leaves', 1, 0, NOW(), NOW()),

-- Traditional Foods (ID: 37)
('Raw cassava', 'raw-cassava', 37, 'LANDO-CAS-001', 90.00, 120, 'Raw cassava', 1, 0, NOW(), NOW()),
('Raw yams', 'raw-yams', 37, 'LANDO-YAM-001', 200.00, 60, 'Fresh yams', 1, 0, NOW(), NOW()),
('Green bananas/Matoke', 'green-bananas-matoke', 37, 'LANDO-BAN-005', 75.00, 180, 'Green cooking bananas', 1, 0, NOW(), NOW()),
('Unpeeled sugarcane', 'unpeeled-sugarcane', 37, 'LANDO-SGC-001', 80.00, 120, 'Unpeeled sugarcane', 1, 0, NOW(), NOW()),
('Peeled sugarcane', 'peeled-sugarcane', 37, 'LANDO-SGC-002', 100.00, 100, 'Peeled sugarcane', 1, 0, NOW(), NOW()),
('Sweet potatoes', 'sweet-potatoes', 37, 'LANDO-SPT-001', 140.00, 100, 'Fresh sweet potatoes', 1, 0, NOW(), NOW()),
('Plantains', 'plantains', 37, 'LANDO-PLN-001', 85.00, 150, 'Fresh plantains', 1, 0, NOW(), NOW()),
('Banana leaves', 'banana-leaves', 37, 'LANDO-BNL-001', 30.00, 300, 'Fresh banana leaves', 1, 0, NOW(), NOW()),
('Banana flowers', 'banana-flowers', 37, 'LANDO-BNF-001', 150.00, 80, 'Fresh banana flowers', 1, 0, NOW(), NOW()),
('Baobab candy/Baobab sweets/Mabuyu', 'baobab-candy-baobab-sweets-mabuyu', 37, 'LANDO-BAB-001', 150.00, 100, 'Traditional baobab sweets', 1, 0, NOW(), NOW()),

-- Processed Foods (ID: 38)
('Roasted groundnuts', 'roasted-groundnuts', 38, 'LANDO-GNT-002', 280.00, 70, 'Roasted groundnuts', 1, 0, NOW(), NOW()),
('Roasted simsim', 'roasted-simsim', 38, 'LANDO-SSM-001', 320.00, 60, 'Roasted sesame seeds', 1, 0, NOW(), NOW()),
('Roasted soybeans', 'roasted-soybeans', 38, 'LANDO-SOY-002', 200.00, 80, 'Roasted soybeans', 1, 0, NOW(), NOW()),

-- Beverages (ID: 39)
('Fresh fruit juice', 'fresh-fruit-juice', 39, 'LANDO-JUC-001', 200.00, 60, 'Freshly made fruit juice', 1, 0, NOW(), NOW()),
('Fresh smoothie', 'fresh-smoothie', 39, 'LANDO-SMT-001', 250.00, 50, 'Fresh fruit smoothie', 1, 0, NOW(), NOW()),
('Sorghum porridge', 'sorghum-porridge', 39, 'LANDO-POR-001', 100.00, 120, 'Traditional sorghum porridge', 1, 0, NOW(), NOW()),
('Fresh sugarcane juice', 'fresh-sugarcane-juice', 39, 'LANDO-SGJ-001', 150.00, 80, 'Fresh sugarcane juice', 1, 0, NOW(), NOW()),

-- Pre-cut Vegetables (ID: 40)
('Packed tenderstem broccoli', 'packed-tenderstem-broccoli', 40, 'LANDO-BRC-003', 300.00, 40, 'Packed tenderstem broccoli', 1, 0, NOW(), NOW()),
('Packed white button mushrooms', 'packed-white-button-mushrooms', 40, 'LANDO-MSH-002', 250.00, 50, 'Packed white button mushrooms', 1, 0, NOW(), NOW()),
('Sliced and packed sukuma wiki', 'sliced-and-packed-sukuma-wiki', 40, 'LANDO-CHP-001', 85.00, 140, 'Sliced and packed kale', 1, 0, NOW(), NOW()),
('Packed sugar snap peas', 'packed-sugar-snap-peas', 40, 'LANDO-CHP-002', 180.00, 80, 'Packed sugar snap peas', 1, 0, NOW(), NOW()),
('Packed sorted sweet corn', 'packed-sorted-sweet-corn', 40, 'LANDO-CHP-003', 140.00, 100, 'Packed sweet corn', 1, 0, NOW(), NOW()),
('Chopped sukuma wiki', 'chopped-sukuma-wiki', 40, 'LANDO-CHP-004', 80.00, 150, 'Pre-chopped kale', 1, 0, NOW(), NOW()),
('Chopped cabbage', 'chopped-cabbage', 40, 'LANDO-CHP-005', 100.00, 120, 'Pre-chopped cabbage', 1, 0, NOW(), NOW()),
('Chopped vegetables', 'chopped-vegetables', 40, 'LANDO-CHP-006', 150.00, 100, 'Assorted chopped vegetables', 1, 0, NOW(), NOW()),

-- Dairy Products (ID: 41)
('Cheese', 'cheese', 41, 'LANDO-CHS-001', 450.00, 40, 'Fresh cheese', 1, 0, NOW(), NOW()),
('Butter', 'butter', 41, 'LANDO-BTR-002', 380.00, 50, 'Fresh butter', 1, 0, NOW(), NOW()),
('Fresh milk (Lando milk)', 'fresh-milk-lando-milk', 41, 'LANDO-MLK-001', 120.00, 200, 'Fresh milk from Lando Ranch', 1, 0, NOW(), NOW()),

-- Handicrafts (ID: 42)
('Winnowing tray (Uteo)', 'winnowing-tray-uteo', 42, 'LANDO-WNT-001', 800.00, 20, 'Traditional winnowing tray', 1, 0, NOW(), NOW()),
('Clay pot for storing water', 'clay-pot-for-storing-water', 42, 'LANDO-CLP-001', 1200.00, 15, 'Traditional clay water pot', 1, 0, NOW(), NOW()),
('Clay pot for cooking', 'clay-pot-for-cooking', 42, 'LANDO-CLP-002', 1500.00, 12, 'Traditional cooking clay pot', 1, 0, NOW(), NOW()),
('Horns', 'horns', 42, 'LANDO-HRN-001', 600.00, 25, 'Animal horns', 1, 0, NOW(), NOW()),
('Handwoven bag or basket (Kikapu)', 'handwoven-bag-or-basket-kikapu', 42, 'LANDO-BSK-001', 450.00, 30, 'Handwoven traditional basket', 1, 0, NOW(), NOW()),
('Kiondo basket', 'kiondo-basket', 42, 'LANDO-KND-001', 700.00, 20, 'Traditional Kiondo basket', 1, 0, NOW(), NOW()),
('Wooden cutlery', 'wooden-cutlery', 42, 'LANDO-WDC-001', 300.00, 40, 'Handcrafted wooden cutlery', 1, 0, NOW(), NOW()),
('Wooden utensils', 'wooden-utensils', 42, 'LANDO-WDU-001', 400.00, 35, 'Handcrafted wooden utensils', 1, 0, NOW(), NOW()),
('Calabash', 'calabash', 42, 'LANDO-CLB-001', 500.00, 30, 'Traditional calabash', 1, 0, NOW(), NOW()),

-- Flowers (ID: 43)
('Assorted fresh flowers', 'assorted-fresh-flowers', 43, 'LANDO-FLW-001', 300.00, 50, 'Assorted fresh flowers', 1, 0, NOW(), NOW());

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

SELECT 'Products inserted successfully!' AS message;
SELECT COUNT(*) AS total_products FROM products;
