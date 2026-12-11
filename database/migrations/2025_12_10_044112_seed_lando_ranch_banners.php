<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Banner;

return new class extends Migration
{
    public function up()
    {
        $banners = [
            [
                "title" => "Fresh Farm Vegetables",
                "subtitle" => "Naturally grown. Harvested with care.",
                "description" => "Explore our wide selection of fresh, organic vegetables — from kales, cabbages, broccoli, sugarcane, garlic, onions, French beans, courgettes, asparagus, eggplants, pumpkins, baby veggies, herbs, leafy greens, and many more.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Vegetables",
                "button_link" => "/category/vegetables",
                "order" => 1,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "vegetables",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Fresh Seasonal Fruits",
                "subtitle" => "Sweet, ripe, and handpicked from trusted farms.",
                "description" => "Enjoy mangoes, bananas, apples, grapes, kiwi, pawpaw, jackfruit, soursop, peaches, pomegranate, tamarind, berries, star apple, sugar apple, plum, dragon fruit, and more.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Fruits",
                "button_link" => "/category/fruits",
                "order" => 2,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "fruits",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Premium Grains & Legumes",
                "subtitle" => "Wholesome, nutritious staples for every kitchen.",
                "description" => "Includes beans, green grams, black beans, nyayo beans, yellow beans, rosecoco, bambara nuts, maize, soya beans, sorghum, ndengu, yams, cassava, flour varieties, and more.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Grains",
                "button_link" => "/category/grains",
                "order" => 3,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "grains",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Healthy Nuts & Seeds",
                "subtitle" => "Freshly harvested. Protein-rich. Naturally pure.",
                "description" => "Choose from groundnuts (raw & roasted), simsim, cashew nuts, almonds, chia seeds, pumpkin seeds, and more protein-packed varieties.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Nuts & Seeds",
                "button_link" => "/category/nuts",
                "order" => 4,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "nuts-seeds",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Herbs & Spices",
                "subtitle" => "Fresh aroma. Pure taste.",
                "description" => "Includes ginger, turmeric, coriander, mint, parsley, lemongrass, rosemary, basil, garlic (white, purple, Chinese), and African indigenous greens like managu, saget, nderema, kunde, mrere, and many more.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Herbs",
                "button_link" => "/category/herbs",
                "order" => 5,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "herbs",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Fresh Livestock & Poultry",
                "subtitle" => "Free-range, healthy & naturally raised.",
                "description" => "Kienyeji chicken, free-range eggs, rabbit, turkey, duck, goats, sheep, rams, and more premium farm livestock.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Livestock",
                "button_link" => "/category/livestock",
                "order" => 6,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "livestock",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Natural Tubers & Roots",
                "subtitle" => "Traditional, nutritious, and filling.",
                "description" => "Sweet potatoes, Irish potatoes, cassava, yams, arrowroot, turnips, beetroots, radish, ginger, turmeric, and more farm-fresh roots.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Tubers",
                "button_link" => "/category/tubers",
                "order" => 7,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "tubers",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Fresh Juices & Smoothies",
                "subtitle" => "100% natural. No additives.",
                "description" => "Enjoy freshly squeezed sugarcane juice, pure fruit juices, blended smoothies, and nutrient-rich hydrating drinks.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Fresh Juices",
                "button_link" => "/category/juices",
                "order" => 8,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "juices",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Fresh Mushrooms",
                "subtitle" => "Farm-grown and nutrient-dense.",
                "description" => "Includes white button mushrooms, packed mushrooms, and broccoli heads varieties.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Mushrooms",
                "button_link" => "/category/mushrooms",
                "order" => 9,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "mushrooms",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Lando Dairy & Essentials",
                "subtitle" => "Pure, fresh, and from trusted farms.",
                "description" => "Fresh milk, cheese, butter, honey, omena, tilapia, mbuta, assorted fish, and more natural animal products.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Dairy",
                "button_link" => "/category/dairy",
                "order" => 10,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "dairy",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "African Indigenous Greens",
                "subtitle" => "Nutritious • Heritage • Organic",
                "description" => "Includes managu, terere, kunde, mrere, miroo, nderema, saget, tsisaka, nettles, Ethiopian kale, and more nutrient-rich Kenyan greens.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Indigenous Greens",
                "button_link" => "/category/indigenous-greens",
                "order" => 11,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "indigenous-greens",
                "clicks" => 0,
                "impressions" => 0
            ],
            [
                "title" => "Handmade Household Essentials",
                "subtitle" => "Traditional, durable, and authentic.",
                "description" => "Kiondo baskets, calabash, woven bags, wooden utensils, clay pots, winnowing trays (uteo), and other unique artisan items.",
                "image" => "banners/placeholder.jpg",
                "mobile_image" => "banners/placeholder.jpg",
                "button_text" => "Shop Handcrafted Items",
                "button_link" => "/category/household",
                "order" => 12,
                "is_active" => true,
                "type" => "homepage",
                "category_slug" => "household",
                "clicks" => 0,
                "impressions" => 0
            ]
        ];

        foreach ($banners as $banner) {
            Banner::create($banner);
        }
    }

    public function down()
    {
        Banner::whereIn('category_slug', [
            'vegetables', 'fruits', 'grains', 'nuts-seeds', 'herbs', 
            'livestock', 'tubers', 'juices', 'mushrooms', 'dairy',
            'indigenous-greens', 'household'
        ])->delete();
    }
};