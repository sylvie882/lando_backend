<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryStaff;
use Illuminate\Support\Facades\Hash;

class UpdateDeliveryStaffPasswordSeeder extends Seeder
{
    public function run()
    {
        // Update password for jane@gmail.com
        $staff = DeliveryStaff::where('email', 'jane@gmail.com')->first();
        if ($staff) {
            $staff->password = Hash::make('Test@123');
            $staff->save();
            $this->command->info("Password updated for: " . $staff->name);
        }

        // Update password for kamau@gmail.com
        $staff = DeliveryStaff::where('email', 'kamau@gmail.com')->first();
        if ($staff) {
            $staff->password = Hash::make('Test@123');
            $staff->save();
            $this->command->info("Password updated for: " . $staff->name);
        }

        // Update password for omondijeff88@gmail.com
        $staff = DeliveryStaff::where('email', 'omondijeff88@gmail.com')->first();
        if ($staff) {
            $staff->password = Hash::make('Test@123');
            $staff->save();
            $this->command->info("Password updated for: " . $staff->name);
        }
    }
}