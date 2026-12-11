<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Category;
use Illuminate\Support\Str;

class AddCleaningCategory extends Command
{
    protected $signature = 'categories:add-cleaning';
    protected $description = 'Add Cleaning Materials & Equipment category';

    public function handle()
    {
        $this->info('Adding Cleaning Materials & Equipment category...');

        // Check if category already exists
        $existingCategory = Category::where('slug', 'cleaning-materials-equipment')->first();
        
        if ($existingCategory) {
            $this->info("Cleaning Materials category already exists with ID: {$existingCategory->id}");
            return 0;
        }

        // Create new category
        $category = Category::create([
            'name' => 'Cleaning Materials & Equipment',
            'slug' => 'cleaning-materials-equipment',
            'description' => 'Professional cleaning supplies, chemicals, equipment, and hygiene products for home and commercial use',
            'image' => 'categories/cleaning-materials.jpg',
            'parent_id' => null,
            'order' => 2,
            'is_active' => true,
        ]);

        $this->info("✅ Cleaning Materials & Equipment category created with ID: {$category->id}");
        
        return 0;
    }
}