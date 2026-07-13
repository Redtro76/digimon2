<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the application's categories.
     */
    public function run(): void
    {
        collect([
            ['name' => 'Booked for Appointment', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Too Early', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Too Late', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Conflict of Schedule / Customer Not Available', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to visit other Dealer', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Unit Sold', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Fleet: with Own Garage', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Fleet: with Management Approval', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Health related Issues', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Vehicle declared as Total Loss', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Far from Location', 'status' => 'successful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Customer Rejects Appointment', 'status' => 'unsuccessful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to visit 3-Star Garage', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Too Early', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Conflict of Schedule / Customer Not Available', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Expensive / Financial Concern', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Needs Consultation', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Fleet: with Management Approval', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - Health Related Issue', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Prefer to Call - No Reason Provided', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Call No Answer (Ringing Only)', 'status' => 'unsuccessful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Customer Not Around', 'status' => 'unsuccessful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Phone Busy', 'status' => 'unsuccessful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Wrong Contact Number', 'status' => 'unsuccessful', 'auto_complete' => true, 'what_field' => 'reminder_category'],
            ['name' => 'Customer Blocked the dealer number', 'status' => 'unsuccessful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Expensive / Financial Concern', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Needs Consultation', 'status' => 'successful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
            ['name' => 'Not in Service', 'status' => 'unsuccessful', 'auto_complete' => false, 'what_field' => 'reminder_category'],
        ])->each(fn (array $category): Category => Category::query()->updateOrCreate(
            ['name' => $category['name']],
            $category,
        ));
    }
}
