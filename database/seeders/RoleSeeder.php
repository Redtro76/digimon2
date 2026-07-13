<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's roles.
     */
    public function run(): void
    {
        collect([
            'Super Admin' => 'Full system administrator. Can manage roles/permissions, dealers, users, services, and has the widest access. In the services table, Super Admin can see across dealers and can assign forecast services to MRAS users.',
            'Mras' => 'Calling/appointment handling role. MRAS users only see services assigned to themselves. Their workflow includes Available, 1st Attempt, 2nd Attempt, 3rd Attempt, and Final Result tabs. They handle customer calls/reminders, call results, and their dashboard stats are filtered to their own activity.',
            'Manager' => 'Management/reporting role. Treated as a higher-level viewer in the services table, meaning Manager is not restricted to only their own dealer like regular users. Can view MRAS analytics and reporting widgets when permissions allow it.',
            'Receptionist' => 'Front-desk/arrival handling role. Restricted to their dealer. In the service table, they see services that already have reminders/call activity and are assigned to MRAS users from the same dealer. This role appears intended for tracking customer arrival and appointment attendance rather than doing MRAS calling.',
            'Service Admin' => 'Dealer-level service supervisor. Restricted to their own dealer\'s forecast services, but can manage service workflow for that dealer, including assigning services to MRAS users. Can view MRAS analytics, filtered to their dealer.',
        ])->each(function (string $description, string $role): void {
            Role::findOrCreate($role, 'web')->update([
                'description' => $description,
            ]);
        });
    }
}
