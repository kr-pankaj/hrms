<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run seeders in order
        $this->call([
            RolePermissionSeeder::class,
            DepartmentSeeder::class,
            DesignationSeeder::class,
            PlanSeeder::class,
        ]);

        // Create a default admin user
        $admin = \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@hrms.com',
            'employee_id' => 'EMP001',
            'is_active' => true,
            'joining_date' => now(),
        ]);

        // Assign admin role
        $admin->assignRole('admin');

        // Create some sample employees
        \App\Models\User::factory(10)->create();
    }
}
