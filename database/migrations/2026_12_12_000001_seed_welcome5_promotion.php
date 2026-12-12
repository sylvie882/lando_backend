<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('promotions')->updateOrInsert(
            ['code' => 'WELCOME5'],
            [
                'name' => '5% Off Your First Order',
                'description' => 'Automatically applied to a customer’s first order, whether checking out as a guest or with an account.',
                'type' => 'percentage',
                'discount_value' => 5,
                'minimum_order_amount' => 0,
                'max_discount_amount' => null,
                'usage_limit' => null,
                'valid_from' => now()->subMinute(),
                'valid_until' => now()->addYears(10),
                'is_active' => true,
                'used_count' => 0,
                'applicable_categories' => null,
                'applicable_products' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('promotions')->where('code', 'WELCOME5')->delete();
    }
};
